<?php
require_once __DIR__ . '/auth.php'; 

if (!empty($_SESSION['user'])) {
    header('Location: /index.php');
    exit;
}

$pdo = db();
$err = null;
$blocked = false;

$email = $_POST['email'] ?? '';

// Proteção contra força bruta (por IP + email)
$ip = $_SERVER['REMOTE_ADDR'];
$key = "login_failures_{$ip}_{$email}";
$failures = $_SESSION[$key]['count'] ?? 0;
$lastAttempt = $_SESSION[$key]['last'] ?? 0;
$cooldownSeconds = 600; // 10 minutos

if ($failures >= 3 && (time() - $lastAttempt) < $cooldownSeconds) {
    $err = 'Muitas tentativas. Tente novamente em alguns minutos.';
    $blocked = true;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$blocked) {
    $senha = $_POST['senha'] ?? '';
    if (!$email || !$senha) {
        $err = 'Email e senha obrigatórios';
    } else {
        $st = $pdo->prepare('SELECT * FROM usuarios WHERE email = ? LIMIT 1');
        $st->execute([$email]);
        $u = $st->fetch();
        if (!$u || !password_verify($senha, $u['senha'])) {
            $_SESSION[$key]['count'] = $failures + 1;
            $_SESSION[$key]['last'] = time();
            $err = 'Credenciais inválidas';
        } else {
            // Resetar contador em caso de sucesso
            unset($_SESSION[$key]);
            login_user_by_row($u);
            header('Location: /index.php');
            exit;
        }
    }
}

$title = 'Login';
ob_start();
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Login</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body>
<div class="min-h-screen flex items-center justify-center bg-gray-50">
  <div class="bg-white shadow-xl p-8 rounded-lg w-full max-w-md border border-gray-200">
    <div class="text-center mb-8">
      <div class="w-12 h-12 bg-slate-800 rounded-lg mx-auto mb-4 flex items-center justify-center">
        <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
        </svg>
      </div>
      <h1 class="text-2xl font-bold text-slate-800 mb-2">Bem-vindo de volta</h1>
      <p class="text-gray-600 text-sm">Entre na sua conta para continuar</p>
    </div>

    <?php if ($err): ?>
      <div class="mb-6 bg-red-50 text-red-700 px-4 py-3 rounded-lg border border-red-200 text-sm">
        <?= htmlspecialchars($err) ?>
      </div>
    <?php endif; ?>

    <form method="post" class="space-y-6">
      <div>
        <label class="block text-slate-700 text-sm font-medium mb-2">Email</label>
        <input 
          name="email" 
          type="email" 
          class="w-full p-3 rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors" 
          placeholder="seu@email.com"
          required 
          value="<?= htmlspecialchars($email) ?>" 
        />
      </div>
      
      <div>
        <label class="block text-slate-700 text-sm font-medium mb-2">Senha</label>
        <input 
          name="senha" 
          type="password" 
          class="w-full p-3 rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors" 
          placeholder="••••••••"
          required 
        />
      </div>

      <button 
        class="w-full py-3 bg-slate-800 hover:bg-slate-900 text-white font-medium rounded-lg transition-colors duration-200 focus:outline-none focus:ring-2 focus:ring-slate-500 focus:ring-offset-2" 
        type="submit"
      >
        Entrar
      </button>
    </form>

    <div class="mt-6 text-center">
      <p class="text-gray-600 text-sm">
        Esqueceu a senha? 
        <a href="#" class="text-blue-600 hover:text-blue-700 font-medium transition-colors">
          Recuperar conta
        </a>
      </p>
    </div>
  </div>
</div>
</body>
</html>