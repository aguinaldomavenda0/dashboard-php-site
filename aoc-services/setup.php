<?php
require "config.php";

$tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);

foreach ($tables as $table) {
    $className = ucfirst(rtrim($table, "s"));
    $modelFile = __DIR__ . "/models/$className.php";
    $controllerFile = __DIR__ . "/controllers/{$className}Controller.php";

    // === PEGAR FOREIGN KEYS ===
    $fkQuery = $pdo->prepare("
        SELECT COLUMN_NAME, REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME
        FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
        WHERE TABLE_SCHEMA = DATABASE()
        AND TABLE_NAME = ?
        AND REFERENCED_TABLE_NAME IS NOT NULL
    ");
    $fkQuery->execute([$table]);
    $foreignKeys = $fkQuery->fetchAll(PDO::FETCH_ASSOC);

    // ==== RELACIONAMENTOS ====
    $relMethods = "";
    $relCalls = "";

    foreach ($foreignKeys as $fk) {
        $col = $fk["COLUMN_NAME"];
        $refTable = $fk["REFERENCED_TABLE_NAME"];
        $refClass = ucfirst(rtrim($refTable, "s"));

        // Se for N:1 → retorna objeto único
        $relMethods .= "
    private function get{$refClass}(\$id) {
        \$stmt = \$this->pdo->prepare(\"SELECT * FROM {$refTable} WHERE id = ?\");
        \$stmt->execute([\$id]);
        return \$stmt->fetch(PDO::FETCH_ASSOC);
    }";

        $relCalls .= "
            \$row['{$refTable}'] = \$this->get{$refClass}(\$row['$col']);";
    }

    // Se for caso especial: produtos → imagens
    if ($table === "products") {
        $relMethods .= "
    private function getImages(\$productId) {
        \$sql = \"SELECT f.* 
                FROM product_images pi 
                JOIN files f ON f.id = pi.file_id 
                WHERE pi.product_id = ?\";
        \$stmt = \$this->pdo->prepare(\$sql);
        \$stmt->execute([\$productId]);
        return \$stmt->fetchAll(PDO::FETCH_ASSOC);
    }";
        $relCalls .= "
            \$row['images'] = \$this->getImages(\$row['id']);";
    }

    // Se for caso especial: categorias → contar produtos
    if ($table === "categories") {
        $relMethods .= "
    private function getProductCount(\$categoryId) {
        \$stmt = \$this->pdo->prepare(\"SELECT COUNT(*) FROM products WHERE category_id = ?\");
        \$stmt->execute([\$categoryId]);
        return (int)\$stmt->fetchColumn();
    }";
        $relCalls .= "
            \$row['product_count'] = \$this->getProductCount(\$row['id']);";
    }

    // ==== MODEL ====
    $modelCode = "<?php
class $className {
    private \$pdo;
    private \$table = \"$table\";

    public function __construct(\$pdo) { \$this->pdo = \$pdo; }

    public function getAll(\$page = 1, \$limit = 20, \$filters = []) {
        \$offset = (\$page - 1) * \$limit;

        \$where = '1=1';
        \$params = [];

        // filtro genérico category_id
        if (!empty(\$filters['category_id'])) {
            \$where .= ' AND category_id = ?';
            \$params[] = \$filters['category_id'];
        }

        \$sql = \"SELECT * FROM {\$this->table} WHERE \$where LIMIT \" . (int)\$limit . \" OFFSET \" . (int)\$offset;
        \$stmt = \$this->pdo->prepare(\$sql);
        \$stmt->execute(\$params);
        \$rows = \$stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach (\$rows as &\$row) {
            $relCalls
        }

        \$countStmt = \$this->pdo->prepare(\"SELECT COUNT(*) FROM {\$this->table} WHERE \$where\");
        \$countStmt->execute(\$params);
        \$total = \$countStmt->fetchColumn();

        return [
            'page' => (int)\$page,
            'limit' => (int)\$limit,
            'total' => (int)\$total,
            'data' => \$rows
        ];
    }

    public function getById(\$id) {
        \$stmt = \$this->pdo->prepare(\"SELECT * FROM {\$this->table} WHERE id = ?\");
        \$stmt->execute([\$id]);
        \$row = \$stmt->fetch(PDO::FETCH_ASSOC);
        if (\$row) { $relCalls }
        return \$row;
    }

    public function create(\$data) {
        \$keys = array_keys(\$data);
        \$fields = implode(',', \$keys);
        \$placeholders = implode(',', array_fill(0, count(\$keys), '?'));
        \$stmt = \$this->pdo->prepare(\"INSERT INTO {\$this->table} (\$fields) VALUES (\$placeholders)\");
        \$stmt->execute(array_values(\$data));
        return \$this->pdo->lastInsertId();
    }

    public function update(\$id, \$data) {
        \$set = implode(',', array_map(fn(\$k) => \"\$k=?\", array_keys(\$data)));
        \$stmt = \$this->pdo->prepare(\"UPDATE {\$this->table} SET \$set WHERE id=?\");
        \$data['id'] = \$id;
        return \$stmt->execute(array_values(\$data));
    }

    public function delete(\$id) {
        \$stmt = \$this->pdo->prepare(\"DELETE FROM {\$this->table} WHERE id=?\");
        return \$stmt->execute([\$id]);
    }
$relMethods
}
?>";
    file_put_contents($modelFile, $modelCode);

    // ==== CONTROLLER ====
    $controllerCode = "<?php
require_once __DIR__ . '/../models/$className.php';

class {$className}Controller {
    private \$model;

    public function __construct(\$pdo) {
        \$this->model = new $className(\$pdo);
    }

    public function get(\$id = null) {
        \$page = \$_GET['page'] ?? 1;
        \$limit = \$_GET['limit'] ?? 20;
        \$filters = \$_GET;
        return json_encode(\$id ? \$this->model->getById(\$id) : \$this->model->getAll(\$page, \$limit, \$filters), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }

    public function create() {
        \$data = json_decode(file_get_contents(\"php://input\"), true);
        \$id = \$this->model->create(\$data);
        return json_encode([\"message\" => \"$className criado\", \"id\" => \$id]);
    }

    public function update(\$id) {
        \$data = json_decode(file_get_contents(\"php://input\"), true);
        \$this->model->update(\$id, \$data);
        return json_encode([\"message\" => \"$className atualizado\"]);
    }

    public function delete(\$id) {
        \$this->model->delete(\$id);
        return json_encode([\"message\" => \"$className removido\"]);
    }
}
?>";
    file_put_contents($controllerFile, $controllerCode);
}

echo "✅ Models e Controllers criados com relacionamentos e paginação";
