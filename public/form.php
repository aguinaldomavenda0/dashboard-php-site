<?php
require_once __DIR__ . '/../auth.php';
require_login();
$pdo = db();
$table = $_GET['tabela'] ?? null;
$id = $_GET['id'] ?? null;
if (!$table) { echo 'tabela obrigatória'; exit; }
$exists = $pdo->prepare("SELECT 1 FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?");
$exists->execute([$table]); if (!$exists->fetch()) { echo 'tabela não encontrada'; exit; }

$cols = $pdo->prepare("SELECT COLUMN_NAME, DATA_TYPE, COLUMN_KEY, EXTRA FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? ORDER BY ORDINAL_POSITION");
$cols->execute([$table]); $columns = $cols->fetchAll();

$fksq = $pdo->prepare("SELECT COLUMN_NAME, REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND REFERENCED_TABLE_NAME IS NOT NULL");
$fksq->execute([$table]); $fks = $fksq->fetchAll(PDO::FETCH_GROUP|PDO::FETCH_UNIQUE);

$values = [];
if ($id) {
  $st = $pdo->prepare('SELECT * FROM `' . $table . '` WHERE id = ? LIMIT 1'); $st->execute([$id]); $values = $st->fetch() ?: [];
}

$menu = $pdo->query("SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() ORDER BY TABLE_NAME")->fetchAll(PDO::FETCH_COLUMN);
$title = 'Form: ' . $table;
ob_start();
?>
<h2 class="text-lg font-semibold mb-4"><?=htmlspecialchars($title)?></h2>
<form action="crud.php?tabela=<?=urlencode($table)?>&acao=<?= $id ? 'update' : 'insert' ?><?= $id ? '&id=' . urlencode($id) : '' ?>" method="post" enctype="multipart/form-data" class="space-y-4 bg-white p-4 rounded shadow">
  <?php foreach($columns as $c): 
    $col = $c['COLUMN_NAME'];
    // skip auto_increment id on insert
    if ($id === null && strpos($c['EXTRA'],'auto_increment')!==false) continue;
    // render input based on data_type & FK
    $value = $values[$col] ?? '';
    if (isset($fks[$col])):
      $ref = $fks[$col]['REFERENCED_TABLE_NAME'];
      $refCol = $fks[$col]['REFERENCED_COLUMN_NAME'];
      $opts = $pdo->query("SELECT * FROM `".$ref."` ORDER BY 1 DESC LIMIT 500")->fetchAll();
  ?>
    <div>
      <label class="block text-sm font-medium mb-1"><?=htmlspecialchars($col)?></label>
      <select name="<?=htmlspecialchars($col)?>" class="w-full border rounded p-2">
        <option value="">-- selecione --</option>
        <?php foreach($opts as $o): ?>
          <option value="<?=htmlspecialchars($o[$refCol])?>" <?=($o[$refCol]==$value)?'selected':''?>><?=htmlspecialchars(implode(' - ', array_slice($o,0,3)))?></option>
        <?php endforeach; ?>
      </select>
    </div>
  <?php else: 
      // file field if column name contains 'image' or 'file' or data_type like blob
      $isFile = stripos($col,'image')!==false || stripos($col,'file')!==false || in_array($c['DATA_TYPE'], ['blob','longblob','mediumblob']);
      if ($isFile): ?>
        <div>
          <label class="block text-sm font-medium mb-1"><?=htmlspecialchars($col)?> (arquivo)</label>
          <?php if ($value): ?><div class="mb-2"><img src="<?=htmlspecialchars($value)?>" class="max-h-40" alt="file"></div><?php endif; ?>
          <input type="file" name="<?=htmlspecialchars($col)?>" class="w-full" />
        </div>
      <?php else: ?>
        <div>
          <label class="block text-sm font-medium mb-1"><?=htmlspecialchars($col)?></label>
          <?php if (in_array($c['DATA_TYPE'], ['text','longtext','mediumtext'])): ?>
            <textarea name="<?=htmlspecialchars($col)?>" class="w-full border rounded p-2" rows="4"><?=htmlspecialchars($value)?></textarea>
          <?php else: ?>
            <input type="text" name="<?=htmlspecialchars($col)?>" value="<?=htmlspecialchars($value)?>" class="w-full border rounded p-2" />
          <?php endif; ?>
        </div>
      <?php endif; 
    endif; 
  endforeach; ?>
  <div class="flex space-x-2">
    <button class="px-4 py-2 bg-blue-600 text-white rounded" type="submit"><?= $id ? 'Atualizar' : 'Criar' ?></button>
    <a class="px-4 py-2 bg-gray-200 rounded" href="table.php?tabela=<?=urlencode($table)?>">Cancelar</a>
  </div>
</form>
<?php
$content = ob_get_clean();
include __DIR__ . '/../templates/layout.php';
