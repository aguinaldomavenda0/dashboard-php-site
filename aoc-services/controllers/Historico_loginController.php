<?php
require_once __DIR__ . '/../models/Historico_login.php';

class Historico_loginController {
    private $model;

    public function __construct($pdo) {
        $this->model = new Historico_login($pdo);
    }

    public function get($id = null) {
        $page = $_GET['page'] ?? 1;
        $limit = $_GET['limit'] ?? 20;
        $filters = $_GET;
        return json_encode($id ? $this->model->getById($id) : $this->model->getAll($page, $limit, $filters), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }

    public function create() {
        $data = json_decode(file_get_contents("php://input"), true);
        $id = $this->model->create($data);
        return json_encode(["message" => "Historico_login criado", "id" => $id]);
    }

    public function update($id) {
        $data = json_decode(file_get_contents("php://input"), true);
        $this->model->update($id, $data);
        return json_encode(["message" => "Historico_login atualizado"]);
    }

    public function delete($id) {
        $this->model->delete($id);
        return json_encode(["message" => "Historico_login removido"]);
    }
}
?>