<?php
require_once __DIR__ . '/auth.php';
require_login();
$pdo = db();

// tabela e id
$table = $_GET['tabela'] ?? null;
$id = $_GET['id'] ?? null;

if (!$table) {
    echo 'tabela obrigatória';
    exit;
}

require __DIR__ . '/tables_config.php';
if (!isset($tabelas_permitidas[$table])) {
    echo 'tabela não permitida';
    exit;
}

$tableLabel = $tabelas_permitidas[$table]['label'] ?? $table;
$tableConf = $tabelas_permitidas[$table];
$tableLabels = $tableConf['columns'];

// verificar se tabela existe
$exists = $pdo->prepare("SELECT 1 FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?");
$exists->execute([$table]);
if (!$exists->fetch()) {
    echo 'tabela não encontrada';
    exit;
}

// colunas da tabela
$cols = $pdo->prepare("SELECT COLUMN_NAME, DATA_TYPE, COLUMN_KEY, EXTRA, COLUMN_TYPE 
    FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? 
    ORDER BY ORDINAL_POSITION");
$cols->execute([$table]);
$columns = $cols->fetchAll();

// detectar FKs
$fksq = $pdo->prepare("SELECT COLUMN_NAME, REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME 
    FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE 
    WHERE TABLE_SCHEMA=DATABASE() 
      AND TABLE_NAME=? 
      AND REFERENCED_TABLE_NAME IS NOT NULL");
$fksq->execute([$table]);
$fks = $fksq->fetchAll(PDO::FETCH_GROUP | PDO::FETCH_UNIQUE);

// buscar dados para edição
$values = [];
if ($id) {
    $st = $pdo->prepare('SELECT * FROM `' . $table . '` WHERE id = ? LIMIT 1');
    $st->execute([$id]);
    $values = $st->fetch() ?: [];
}

// gerar menu de tabelas
$menuTables = $pdo->query("SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() ORDER BY TABLE_NAME")
    ->fetchAll(PDO::FETCH_COLUMN);
$tables = array_filter($menuTables, fn($t) => isset($tabelas_permitidas[$t]));
$menu = array_map(fn($t) => ['nome' => $t, 'script' => $tabelas_permitidas[$t]], $tables);

$title = ($id ? 'Editar' : 'Novo') . ' - ' . $tableLabel;

// Campos especiais para usuários que devem ser ignorados
$isUserTable = ($table === 'usuarios');
$ignoredFields = ['criado_em', 'atualizado_em', 'nivel_admin'];

ob_start();
?>

<!-- Título e navegação -->
<div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6 gap-4">
    <form method="get" class="flex items-center gap-2">
        <input type="hidden" name="id" value="<?= htmlspecialchars($id) ?>">
        <label class="text-sm font-medium">Tabela:</label>
        <select name="tabela" class="border rounded p-2" onchange="this.form.submit()">
            <option value="">-- selecione --</option>
            <?php foreach ($tables as $t): ?>
                <option value="<?= htmlspecialchars($t) ?>" <?= $t === $table ? 'selected' : '' ?>>
                    <?= htmlspecialchars($tabelas_permitidas[$t]['label'] ?? $t) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </form>
    <a href="table.php?tabela=<?= urlencode($table) ?>" class="px-4 py-2 bg-gray-100 rounded hover:bg-gray-200">Voltar</a>
</div>

<h2 class="text-xl font-semibold mb-6"><?= htmlspecialchars($title) ?></h2>

<!-- Formulário -->
<form 
    action="crud.php?tabela=<?= urlencode($table) ?>&acao=<?= $id ? 'update' : 'insert' ?><?= $id ? '&id=' . urlencode($id) : '' ?>" 
    method="post" 
    enctype="multipart/form-data" 
    class="bg-white p-6 rounded-lg shadow space-y-6">

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
        <?php foreach ($columns as $c):
            $col = $c['COLUMN_NAME'];

            // Pular auto_increment em inserções
            if ($id === null && strpos($c['EXTRA'], 'auto_increment') !== false) continue;

            // Ignorar campos especiais da tabela usuários
            if ($isUserTable && in_array($col, $ignoredFields)) continue;

            if ($id) {
                $value = $values[$col] ?? '';
                str_replace(' 00:00:00', '', $value);
                
                // Para senha em edição, deixar vazio para indicar que não será alterada
                if ($isUserTable && $col === 'senha') {
                    $value = '';
                }
            } else {
                $defaultQuery = $pdo->prepare("SELECT COLUMN_DEFAULT FROM INFORMATION_SCHEMA.COLUMNS 
                    WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?");
                $defaultQuery->execute([$table, $col]);
                $default = $defaultQuery->fetchColumn();

                if (in_array($c['DATA_TYPE'], ['datetime', 'timestamp']) && $default === null) {
                    $value = date('Y-m-d H:i:s');
                } elseif ($c['DATA_TYPE'] === 'date' && $default === null) {
                    $value = date('Y-m-d');
                } else {
                    $value = $default;
                }
            }

            if (isset($fks[$col])):
                $ref = $fks[$col]['REFERENCED_TABLE_NAME'];
                $refCol = $fks[$col]['REFERENCED_COLUMN_NAME'];
                $opts = $pdo->query("SELECT * FROM `{$ref}` ORDER BY 1 DESC LIMIT 500")->fetchAll();
                ?>
                <div>
                    <label class="block text-sm font-medium mb-1"><?= htmlspecialchars($tableLabels[$col] ?? $col) ?></label>
                    <select name="<?= htmlspecialchars($col) ?>" class="w-full border rounded px-3 py-2">
                        <option value="">-- selecione --</option>
                        <?php foreach ($opts as $o): ?>
                            <option value="<?= htmlspecialchars($o[$refCol]) ?>" <?= ($o[$refCol] == $value) ? 'selected' : '' ?>>
                                <?= htmlspecialchars(implode(' - ', array_slice($o, 0, 3))) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php else:
                $isEnum = $c['DATA_TYPE'] === 'enum';
                $isFile = stripos($col, 'file') !== false || stripos($col, 'image') !== false || stripos($col, 'photo') !== false || in_array($c['DATA_TYPE'], ['blob', 'longblob', 'mediumblob']);
                $isPassword = ($isUserTable && $col === 'senha');
                ?>
                <div>
                    <label class="block text-sm font-medium mb-1">
                        <?= htmlspecialchars($tableLabels[$col] ?? $col) ?>
                        <?php if ($isPassword && $id): ?>
                            <span class="text-sm text-gray-500">(deixe vazio para manter a senha atual)</span>
                        <?php endif; ?>
                    </label>

                    <?php if ($isFile): ?>
                        <?php if ($value): ?>
                            <div class="mb-2">
                                <img src="<?= htmlspecialchars($value) ?>" class="max-h-40 rounded border cursor-pointer" onclick="expandImage('<?= htmlspecialchars($value) ?>')" />
                            </div>
                        <?php endif; ?>
                        <input type="file" name="<?= htmlspecialchars($col) ?>" class="w-full" />

                    <?php elseif ($isEnum): ?>
                        <?php
                        preg_match_all("/'([^']+)'/", $c['COLUMN_TYPE'], $matches);
                        $enumValues = $matches[1];
                        ?>
                        <select name="<?= htmlspecialchars($col) ?>" class="w-full border rounded px-3 py-2">
                            <option value="">-- selecione --</option>
                            <?php foreach ($enumValues as $enum): ?>
                                <option value="<?= htmlspecialchars($enum) ?>" <?= ($enum == $value) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($enum) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                    <?php elseif (in_array($c['DATA_TYPE'], ['text', 'longtext', 'mediumtext'])): ?>
                        <textarea name="<?= htmlspecialchars($col) ?>" class="w-full border rounded px-3 py-2" rows="4"><?= htmlspecialchars(str_replace("'", "", $value)) ?></textarea>

                    <?php elseif ($isPassword): ?>
                        <input 
                            type="password" 
                            name="<?= htmlspecialchars($col) ?>" 
                            value="" 
                            class="w-full border rounded px-3 py-2" 
                            placeholder="<?= $id ? 'Nova senha (deixe vazio para manter atual)' : 'Digite a senha' ?>" 
                            <?= !$id ? 'required' : '' ?> />

                    <?php else:
                        $typeMap = [
                            'int' => 'number',
                            'tinyint' => 'number',
                            'smallint' => 'number',
                            'mediumint' => 'number',
                            'bigint' => 'number',
                            'decimal' => 'number',
                            'float' => 'number',
                            'double' => 'number',
                            'date' => 'date',
                            'datetime' => 'datetime-local',
                            'timestamp' => 'datetime-local',
                            'time' => 'time',
                            'year' => 'number'
                        ];
                        $htmlType = $typeMap[$c['DATA_TYPE']] ?? 'text';
                        ?>
                        <input 
                            type="<?= $htmlType ?>" 
                            name="<?= htmlspecialchars($col) ?>" 
                            value="<?= htmlspecialchars(($htmlType === 'datetime-local' && $value) ? str_replace(' ', 'T', $value) : str_replace("'", "", $value)) ?>" 
                            class="w-full border rounded px-3 py-2" />
                    <?php endif; ?>
                </div>
            <?php endif;
        endforeach; ?>
    </div>

        <!-- Ações -->
    <div class="flex flex-wrap gap-3 mt-6">
        <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 transition">
            <?= $id ? 'Atualizar' : 'Criar' ?>
        </button>
        <a href="table.php?tabela=<?= urlencode($table) ?>" class="px-6 py-2 bg-gray-200 rounded hover:bg-gray-300 transition">
            Cancelar
        </a>
    </div>
</form>

<!-- Modais de visualização -->
<div id="imageModal" class="fixed inset-0 bg-black bg-opacity-70 hidden items-center justify-center z-50">
    <div class="relative max-w-4xl max-h-[90vh]">
        <button onclick="closeModal()" class="absolute top-2 right-2 text-white text-3xl font-bold">&times;</button>
        <img id="modalImg" src="" alt="Imagem ampliada" class="max-h-[90vh] max-w-full rounded shadow-lg" />
    </div>
</div>

<div id="pdfModal" class="fixed inset-0 bg-black bg-opacity-70 hidden items-center justify-center z-50">
    <div class="relative w-full max-w-5xl h-[90vh]">
        <button onclick="closePdfModal()" class="absolute top-2 right-2 text-white text-3xl font-bold">&times;</button>
        <embed id="modalPdf" src="" type="application/pdf" class="w-full h-full rounded shadow-lg" />
    </div>
</div>

<script>
function expandImage(src) {
    const modal = document.getElementById('imageModal');
    document.getElementById('modalImg').src = src;
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}
function closeModal() {
    const modal = document.getElementById('imageModal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
    document.getElementById('modalImg').src = '';
}
function expandPDF(src) {
    const modal = document.getElementById('pdfModal');
    document.getElementById('modalPdf').src = src;
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}
function closePdfModal() {
    const modal = document.getElementById('pdfModal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
    document.getElementById('modalPdf').src = '';
}
</script>

<?php
$content = ob_get_clean();
include __DIR__ . '/templates/layout.php';