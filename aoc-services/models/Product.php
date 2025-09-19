<?php
class Product {
    private $pdo;
    private $table = "products";

    public function __construct($pdo) { $this->pdo = $pdo; }

    public function getAll($page = 1, $limit = 20, $filters = []) {
        $offset = ($page - 1) * $limit;

        $where = '1=1';
        $params = [];

        // filtro genérico category_id
        if (!empty($filters['category_id'])) {
            $where .= ' AND category_id = ?';
            $params[] = $filters['category_id'];
        }

        $sql = "SELECT * FROM {$this->table} WHERE $where LIMIT " . (int)$limit . " OFFSET " . (int)$offset;
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as &$row) {
            
            $row['images'] = $this->getImages($row['id']);
        }

        $countStmt = $this->pdo->prepare("SELECT COUNT(*) FROM {$this->table} WHERE $where");
        $countStmt->execute($params);
        $total = $countStmt->fetchColumn();

        return [
            'page' => (int)$page,
            'limit' => (int)$limit,
            'total' => (int)$total,
            'data' => $rows
        ];
    }

    public function getById($id) {
        $stmt = $this->pdo->prepare("SELECT * FROM {$this->table} WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) { 
            $row['images'] = $this->getImages($row['id']); }
        return $row;
    }

    public function create($data) {
        $keys = array_keys($data);
        $fields = implode(',', $keys);
        $placeholders = implode(',', array_fill(0, count($keys), '?'));
        $stmt = $this->pdo->prepare("INSERT INTO {$this->table} ($fields) VALUES ($placeholders)");
        $stmt->execute(array_values($data));
        return $this->pdo->lastInsertId();
    }

    public function update($id, $data) {
        $set = implode(',', array_map(fn($k) => "$k=?", array_keys($data)));
        $stmt = $this->pdo->prepare("UPDATE {$this->table} SET $set WHERE id=?");
        $data['id'] = $id;
        return $stmt->execute(array_values($data));
    }

    public function delete($id) {
        $stmt = $this->pdo->prepare("DELETE FROM {$this->table} WHERE id=?");
        return $stmt->execute([$id]);
    }

    private function getImages($productId) {
        $sql = "SELECT f.* 
                FROM product_images pi 
                JOIN files f ON f.id = pi.file_id 
                WHERE pi.product_id = ?";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$productId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>