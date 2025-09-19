<?php
require "config.php";

$uri = explode('/', trim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/'));
$resource = $uri[1] ?? null;
$id = $uri[2] ?? null;

if (!$resource) {
    echo json_encode(["error" => "Resource not specified"]);
    exit;
}

$controllerFile = __DIR__ . "/controllers/" . ucfirst($resource) . "Controller.php";
if (!file_exists($controllerFile)) {
    echo json_encode(["error" => "Controller not found"]);
    exit;
}
require_once $controllerFile;

$controllerName = ucfirst($resource) . "Controller";
$controller = new $controllerName($pdo);

switch ($_SERVER['REQUEST_METHOD']) {
    case 'GET':
        echo $controller->get($id);
        break;
    case 'POST':
        echo $controller->create();
        break;
    case 'PUT':
        echo $controller->update($id);
        break;
    case 'DELETE':
        echo $controller->delete($id);
        break;
    default:
        echo json_encode(["error" => "Method not allowed"]);
}
?>