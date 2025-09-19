<?php
require_once __DIR__ . '/../models/Produtos_impressoras_torner_tinteiro.php';

class Produtos_impressoras_torner_tinteiroController {
    private $model;

    public function __construct($pdo) {
        $this->model = new Produtos_impressoras_torner_tinteiro($pdo);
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
        return json_encode(["message" => "Produtos_impressoras_torner_tinteiro criado", "id" => $id]);
    }

    public function update($id) {
        $data = json_decode(file_get_contents("php://input"), true);
        $this->model->update($id, $data);
        return json_encode(["message" => "Produtos_impressoras_torner_tinteiro atualizado"]);
    }

    public function delete($id) {
        $this->model->delete($id);
        return json_encode(["message" => "Produtos_impressoras_torner_tinteiro removido"]);
    }
}
?>