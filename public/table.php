<?php
require_once __DIR__ . '/../auth.php';
require_login();
$pdo = db();
$table = $_GET['tabela'] ?? null;
if (!$table) { echo 'tabela obrigatória'; exit; }
// Validate
$exists = $pdo->prepare("SELECT 1 FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?");
$exists->execute([$table]); if (!$exists->fetch()) { echo 'tabela não encontrada'; exit; }

// Columns and foreign keys
$cols = $pdo->prepare("SELECT COLUMN_NAME, DATA_TYPE, COLUMN_KEY FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? ORDER BY ORDINAL_POSITION");
$cols->execute([$table]); $columns = $cols->fetchAll();
$fksq = $pdo->prepare("SELECT COLUMN_NAME, REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND REFERENCED_TABLE_NAME IS NOT NULL");
$fksq->execute([$table]); $fks = $fksq->fetchAll(PDO::FETCH_GROUP|PDO::FETCH_UNIQUE);

// Fetch rows (limit 500)
$rows = $pdo->prepare('SELECT * FROM `' . $table . '` ORDER BY id DESC LIMIT 500'); $rows->execute(); $data = $rows->fetchAll();

$menu = $pdo->query("SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() ORDER BY TABLE_NAME")->fetchAll(PDO::FETCH_COLUMN);
$title = 'Tabela: '.$table;
ob_start();
?>
<div class="flex items-center justify-between mb-4">
  <h2 class="text-xl font-semibold"><?=htmlspecialchars($title)?></h2>
  <div class="space-x-2">
    <a class="px-3 py-2 bg-green-600 text-white rounded" href="form.php?tabela=<?=urlencode($table)?>">Novo registro</a>
    <a class="px-3 py-2 bg-gray-200 rounded" href="/index.php">Voltar</a>
  </div>
</div>

<div class="bg-white shadow rounded overflow-x-auto">
  <table class="min-w-full divide-y">
    <thead class="bg-gray-50">
      <tr>
        <?php foreach($columns as $c): ?><th class="px-4 py-2 text-left text-sm font-medium"><?=htmlspecialchars($c['COLUMN_NAME'])?></th><?php endforeach; ?>
        <th class="px-4 py-2">Ações</th>
      </tr>
    </thead>
    <tbody class="bg-white divide-y">
      <?php foreach($data as $r): ?>
        <tr>
          <?php foreach($columns as $c): $col = $c['COLUMN_NAME']; ?>
            <td class="px-4 py-2 text-sm"><?= nl2br(htmlspecialchars((string)($r[$col] ?? '')))?></td>
          <?php endforeach; ?>
          <td class="px-4 py-2 text-sm">
            <a class="text-blue-600 mr-2" href="form.php?tabela=<?=urlencode($table)?>&id=<?=urlencode($r['id'] ?? '')?>">Editar</a>
            <a class="text-red-600" href="crud.php?tabela=<?=urlencode($table)?>&acao=delete&id=<?=urlencode($r['id'] ?? '')?>" onclick="return confirm('Apagar?')">Apagar</a>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php
$content = ob_get_clean();
include __DIR__ . '/../templates/layout.php';
