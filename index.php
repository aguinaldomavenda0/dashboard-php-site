<?php
require_once __DIR__ . '/auth.php';
require __DIR__ . '/tables_config.php';
require_login();
$pdo = db();

$tables = $pdo->query("SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() ORDER BY TABLE_NAME")->fetchAll(PDO::FETCH_COLUMN);

// 🔹 Filtrar e renomear
$tables = array_filter($tables, function($t) use ($tabelas_permitidas) {
  return isset($tabelas_permitidas[$t]);
});

$menu = array_map(function($t) use ($tabelas_permitidas) {
  return [
    'nome' => $t,
    'script' => $tabelas_permitidas[$t]
  ];
}, $tables);

$title = 'Painel - Tabelas';
ob_start();
?>

<h1 class="text-2xl font-bold text-gray-800 mb-6">Gestão do Website</h1>

<div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-5">
  <?php foreach($menu as $m): ?>
    <div class="bg-white border border-gray-200 p-5 rounded-lg shadow-sm hover:shadow-md transition">
      <div class="flex flex-col gap-3 justify-between h-full">
        <div class="text-lg font-semibold text-gray-900">
          <?= htmlspecialchars($m['script']['label']) ?>
        </div>
        <div class="flex gap-3 mt-auto">
          <a href="table.php?tabela=<?= urlencode($m['nome']) ?>" class="text-sm text-blue-600 hover:underline">
            Abrir
          </a>
          <a href="form.php?tabela=<?= urlencode($m['nome']) ?>" class="text-sm text-green-600 hover:underline">
            Novo
          </a>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<?php
$content = ob_get_clean();
include __DIR__ . '/templates/layout.php';
