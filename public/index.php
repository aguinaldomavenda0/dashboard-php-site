<?php
require_once __DIR__ . '/../auth.php';
require_login();
$pdo = db();
$tables = $pdo->query("SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() ORDER BY TABLE_NAME")->fetchAll(PDO::FETCH_COLUMN);
$menu = $tables;
$title = 'Painel - Tabelas';
ob_start();
?>
<h1 class="text-2xl font-bold mb-4">Tabelas na base</h1>
<div class="grid grid-cols-2 gap-4">
  <?php foreach($tables as $t): ?>
    <div class="bg-white p-4 rounded shadow">
      <div class="flex justify-between items-center">
        <div class="font-medium"><?=htmlspecialchars($t)?></div>
        <div class="space-x-2">
          <a class="text-sm text-blue-600" href="table.php?tabela=<?=urlencode($t)?>">Abrir</a>
          <a class="text-sm text-green-600" href="form.php?tabela=<?=urlencode($t)?>">Novo</a>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>
<?php
$content = ob_get_clean();
include __DIR__ . '/../templates/layout.php';
