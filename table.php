<?php
require_once __DIR__ . '/auth.php';
require_login();
$pdo = db();

// carregar config das tabelas permitidas
require __DIR__ . '/tables_config.php';

// pegar a tabela da URL
$table = $_GET['tabela'] ?? null;
if (!$table) {
    echo 'Tabela obrigatória.';
    exit;
}

// validar se está nas permitidas
if (!isset($tabelas_permitidas[$table])) {
    echo 'Tabela não permitida.';
    exit;
}

// pegar config da tabela
$tableConf = $tabelas_permitidas[$table];
$tableLabel = $tableConf['label'];
$visibleCols = $tableConf['visible'];
$colLabels = $tableConf['columns'];
$relations = $tableConf['relations'] ?? [];

// verificar se tabela existe no banco
$exists = $pdo->prepare("SELECT 1 FROM INFORMATION_SCHEMA.TABLES
    WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?");
$exists->execute([$table]);
if (!$exists->fetch()) {
    echo 'Tabela não encontrada no banco.';
    exit;
}

// pegar todas as colunas reais do banco
$cols = $pdo->prepare("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? ORDER BY ORDINAL_POSITION");
$cols->execute([$table]);
$allColumns = $cols->fetchAll(PDO::FETCH_COLUMN);

// validar colunas visíveis
$finalCols = array_values(array_filter($visibleCols, fn($c) => in_array($c, $allColumns) || isset($relations[$c])));

// montar SELECT com possíveis JOINs
$selectParts = [];
$joins = [];
$baseAlias = 't';

foreach ($finalCols as $col) {
    if (isset($relations[$col])) {
        $rel = $relations[$col];
        $alias = 'r_' . $col;

        $joins[] = "LEFT JOIN `{$rel['tabela']}` AS `$alias` ON `$alias`.`id` = `$baseAlias`.`$col`";
        $selectParts[] = "`$alias`.`{$rel['coluna']}` AS `$col`";
    } else {
        $selectParts[] = "`$baseAlias`.`$col`";
    }
}

// construir SQL final
$sql = "SELECT " . implode(", ", $selectParts) .
       " FROM `$table` AS `$baseAlias` " . implode(" ", $joins) .
       " ORDER BY `$baseAlias`.`id` DESC LIMIT 500";

$stmt = $pdo->query($sql);
$data = $stmt->fetchAll(PDO::FETCH_ASSOC);

// gerar menu de tabelas permitidas
$tables = $pdo->query("SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES
    WHERE TABLE_SCHEMA = DATABASE() ORDER BY TABLE_NAME")->fetchAll(PDO::FETCH_COLUMN);

$tables = array_filter($tables, fn($t) => isset($tabelas_permitidas[$t]));

$menu = array_map(function ($t) use ($tabelas_permitidas) {
    return [
        'nome' => $t,
        'script' => $tabelas_permitidas[$t]
    ];
}, $tables);

$title = "Gestão de " . $tableLabel;

// conteúdo principal (início)
ob_start();
?>

<div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 mb-6">
    <h2 class="text-xl font-semibold text-gray-800"><?= htmlspecialchars($title) ?></h2>
    <div class="flex flex-wrap gap-2">
        <a href="form.php?tabela=<?= urlencode($table) ?>" class="px-4 py-2 bg-green-600 text-white text-sm rounded-md hover:bg-green-700 transition">
            Novo registro
        </a>
        <a href="/index.php" class="px-4 py-2 bg-gray-200 text-gray-800 text-sm rounded-md hover:bg-gray-300 transition">
            Voltar
        </a>
    </div>
</div>

<div class="bg-white shadow rounded-lg overflow-x-auto">
    <table class="min-w-full divide-y divide-gray-200 text-sm">
        <thead class="bg-gray-50 text-gray-700">
            <tr>
                <?php foreach ($finalCols as $c): ?>
                    <th class="px-4 py-3 text-left font-medium whitespace-nowrap">
                        <?= htmlspecialchars($colLabels[$c] ?? $c) ?>
                    </th>
                <?php endforeach; ?>
                <th class="px-4 py-3 text-left font-medium">Ações</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100 bg-white">
            <?php foreach ($data as $r): ?>
                <tr class="hover:bg-gray-50">
                    <?php foreach ($finalCols as $c): ?>
                        <?php
                            $valor = $r[$c] ?? '';
                            $isImage = preg_match('/\b(photo|photo1|photo2|photo3|image|image1|image2|image3|img)\b/i', $c) && !empty($valor);
                        ?>
                        <td class="px-4 py-3 align-top whitespace-nowrap">
                            <?php if ($isImage): ?>
                                <img src="<?= htmlspecialchars($valor) ?>" alt="Imagem" class="h-16 max-w-[150px] object-contain rounded border" />
                            <?php else: ?>
                                <?= nl2br(htmlspecialchars((string)$valor)) ?>
                            <?php endif; ?>
                        </td>
                    <?php endforeach; ?>
                    <td class="px-4 py-3 whitespace-nowrap">
                        <a href="form.php?tabela=<?= urlencode($table) ?>&id=<?= urlencode($r['id'] ?? '') ?>"
                           class="text-blue-600 hover:underline mr-3">Editar</a>
                        <a href="crud.php?tabela=<?= urlencode($table) ?>&acao=delete&id=<?= urlencode($r['id'] ?? '') ?>"
                           onclick="return confirm('Apagar?')"
                           class="text-red-600 hover:underline">Apagar</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php
// conteúdo principal (fim)
$content = ob_get_clean();
include __DIR__ . '/templates/layout.php';
