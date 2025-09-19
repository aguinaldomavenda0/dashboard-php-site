<?php
// templates/layout.php - layout principal com Tailwind (estilo moderno e responsivo)
if (!function_exists('current_user')) {
    require_once __DIR__ . '/../auth.php';
}
$user = current_user();
$menu = $menu ?? [];
?>
<!doctype html>
<html lang="pt">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= htmlspecialchars($title ?? 'Dashboard') ?></title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          fontFamily: {
            sans: ['Inter', 'sans-serif'],
          }
        }
      }
    }
  </script>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
</head>
<body class="bg-gray-50 text-gray-800 font-sans">

  <!-- Mobile nav toggle -->
  <div class="md:hidden flex items-center justify-between bg-white px-4 py-3 border-b border-gray-200">
    <a href="/index.php" class="text-xl font-bold text-gray-900">Meu Dashboard</a>
    <button id="mobile-menu-btn" class="text-gray-600 focus:outline-none">
      <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
      </svg>
    </button>
  </div>

  <div class="flex min-h-screen">
    <!-- Sidebar -->
    <aside id="sidebar" class="fixed md:static inset-y-0 left-0 z-40 w-72 transform -translate-x-full md:translate-x-0 transition-transform duration-200 bg-white border-r border-gray-200 px-6 py-8 md:block hidden">
      <div class="mb-6">
        <a href="/index.php" class="text-2xl font-bold text-gray-900 hidden md:block">Meu Dashboard</a>
      </div>

      <?php if ($user): ?>
        <div class="mb-6 text-sm text-gray-600">
          Olá, <strong class="text-gray-900"><?= htmlspecialchars($user['nome'] ?? $user['email']) ?></strong><br>
          <a href="/logout.php" class="text-sm text-red-600 hover:underline">Sair</a>
        </div>
      <?php endif; ?>

      <nav class="space-y-1">
        <?php foreach ($menu as $m): ?>
          <a href="/table.php?tabela=<?= urlencode($m['nome']) ?>"
             class="block px-3 py-2 text-sm font-medium text-gray-700 rounded-md hover:bg-gray-100 transition-colors duration-150">
            <?= htmlspecialchars($m['script']['label']) ?>
          </a>
        <?php endforeach; ?>
      </nav>
    </aside>

    <!-- Conteúdo principal -->
    <main class="flex-1 px-4 py-6 md:px-8 md:py-10 bg-gray-50 ml-0 md:ml-0">
      <?php if ($flash = flash_get()): ?>
        <div class="mb-6 p-4 bg-green-50 border border-green-200 text-green-800 rounded-md shadow-sm">
          <?= htmlspecialchars($flash) ?>
        </div>
      <?php endif; ?>

      <?= $content ?>
    </main>
  </div>

  <!-- Script para abrir/fechar o menu mobile -->
  <script>
    const btn = document.getElementById('mobile-menu-btn');
    const sidebar = document.getElementById('sidebar');

    btn.addEventListener('click', () => {
      sidebar.classList.toggle('-translate-x-full');
      sidebar.classList.toggle('hidden');
    });
  </script>

  <script src="/assets/app.js"></script>
</body>
</html>
