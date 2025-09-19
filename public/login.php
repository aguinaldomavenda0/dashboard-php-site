<?php
require_once __DIR__ . '/../auth.php';
// if already logged in, redirect to index
if (!empty($_SESSION['user'])) { header('Location: /index.php'); exit; }

$pdo = db();
$err = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $senha = $_POST['senha'] ?? '';
    if (!$email || !$senha) {
        $err = 'Email e senha obrigatórios';
    } else {
        $st = $pdo->prepare('SELECT * FROM usuarios WHERE email = ? LIMIT 1');
        $st->execute([$email]);
        $u = $st->fetch();
        if (!$u || !password_verify($senha, $u['senha'])) {
            $err = 'Credenciais inválidas';
        } else {
            login_user_by_row($u);
            header('Location: /index.php');
            exit;
        }
    }
}

$title = 'Login';
ob_start();
?>
<div class="max-w-md mx-auto mt-20">
  <div class="bg-white p-6 rounded shadow">
    <h1 class="text-xl font-semibold mb-4">Entrar</h1>
    <?php if ($err): ?><div class="mb-3 text-red-600"><?=htmlspecialchars($err)?></div><?php endif; ?>
    <form method="post" class="space-y-4">
      <div>
        <label class="block text-sm font-medium">Email</label>
        <input name="email" type="email" class="w-full border rounded p-2" required />
      </div>
      <div>
        <label class="block text-sm font-medium">Senha</label>
        <input name="senha" type="password" class="w-full border rounded p-2" required />
      </div>
      <div class="flex items-center justify-between">
        <button class="px-4 py-2 bg-blue-600 text-white rounded" type="submit">Entrar</button>
      </div>
    </form>
  </div>
</div>
<?php
$content = ob_get_clean();
$menu = []; // hide menu on login
include __DIR__ . '/../templates/layout.php';
