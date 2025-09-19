<?php
header('Content-Type: application/json');

// --- 🔹 Configuração da base de dados ---
$config = [
    'dsn' => 'mysql:host=localhost;dbname=dash_aoc_services;charset=utf8mb4',
    'user' => 'dash_aoc_services',
    'pass' => 'XwednFtaMDWX73jR',
];

// --- 🔹 Função de conexão ---
function db(): PDO {
    static $pdo;
    global $config;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    try {
        $pdo = new PDO(
            $config['dsn'],
            $config['user'],
            $config['pass'],
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode([
            'error' => 'Erro na ligação à base de dados',
            'details' => $e->getMessage()
        ]);
        exit;
    }
    return $pdo;
}

// --- 🔹 Descobre relacionamentos (FKs) ---
function getRelations(PDO $pdo, string $tabela): array {
    $sql = "
        SELECT 
            k.COLUMN_NAME AS coluna,
            k.REFERENCED_TABLE_NAME AS ref_table,
            k.REFERENCED_COLUMN_NAME AS ref_column
        FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE k
        WHERE 
            k.TABLE_SCHEMA = DATABASE()
            AND k.TABLE_NAME = :tabela
            AND k.REFERENCED_TABLE_NAME IS NOT NULL
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['tabela' => $tabela]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// --- 🔹 Descobre qual coluna usar como label ---
function guessLabelColumn(PDO $pdo, string $tabela): string {
    $stmt = $pdo->prepare("
        SELECT COLUMN_NAME, DATA_TYPE 
        FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :tabela
    ");
    $stmt->execute(['tabela' => $tabela]);
    $cols = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($cols as $c) {
        if (preg_match('/(nome|name|title|email|descricao|description)/i', $c['COLUMN_NAME'])) {
            return $c['COLUMN_NAME'];
        }
    }

    foreach ($cols as $c) {
        if (!preg_match('/int|decimal|double|float/', $c['DATA_TYPE'])) {
            return $c['COLUMN_NAME'];
        }
    }

    return $cols[0]['COLUMN_NAME'] ?? 'id';
}

// --- 🔹 API ---
try {
    $pdo = db();

    $tabela = $_GET['tabela'] ?? null;
    $search = $_GET['search'] ?? null;
    $category = $_GET['category'] ?? null;
    $limit = intval($_GET['limit'] ?? 50);
    $offset = intval($_GET['offset'] ?? 0);
    $where = "";

    if (!$tabela) {
        http_response_code(400);
        echo json_encode(['error' => 'Parâmetro ?tabela é obrigatório']);
        exit;
    }
    if ($search) {  $where = $where . " name LIKE :name ";    }
    if ($category) {  $where = $where . (($where != "")?" AND ":"") ." category_id LIKE :category_id ";    }
    if ($where != "") {  $where = "WHERE " . $where;    }
     

    // Valida se a tabela existe
    $check = $pdo->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?");
    $check->execute([$tabela]);
    if (!$check->fetchColumn()) {
        http_response_code(404);
        echo json_encode(['error' => 'Tabela não encontrada']);
        exit;
    }
    
    // Busca dados 
    $stmt = $pdo->prepare("SELECT * FROM `$tabela` $where LIMIT :offset, :limit");
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    if ($search) {  $stmt->bindValue(':name', "%".$search."%"); }
    if ($category) {  $stmt->bindValue(':category_id', $category, PDO::PARAM_INT); }
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Descobre relacionamentos
    $relations = getRelations($pdo, $tabela);

    if ($rows && $relations) {
        foreach ($relations as $rel) {
            $coluna = $rel['coluna'];
            $ref_table = $rel['ref_table'];
            $ref_column = $rel['ref_column'];
            $label_column = guessLabelColumn($pdo, $ref_table);

            $ids = array_values(array_unique(array_filter(array_column($rows, $coluna))));
            if (!$ids) continue;

            $in = implode(',', array_fill(0, count($ids), '?'));
            $sql = "SELECT `$ref_column`, `$label_column` FROM `$ref_table` WHERE `$ref_column` IN ($in)";
            $stmt2 = $pdo->prepare($sql);
            $stmt2->execute($ids);
            $map = $stmt2->fetchAll(PDO::FETCH_KEY_PAIR);

            foreach ($rows as &$r) {
                if (isset($r[$coluna]) && isset($map[$r[$coluna]])) {
                    $r[$coluna . "_label"] = $map[$r[$coluna]];
                }
            }
        }
    }

    echo json_encode([
        'tabela' => $tabela,
        'limit' => $limit,
        'offset' => $offset,
        'total' => count($rows),
        'dados' => $rows
    ], JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'error' => 'Erro no servidor',
        'details' => $e->getMessage()
    ]);
}
