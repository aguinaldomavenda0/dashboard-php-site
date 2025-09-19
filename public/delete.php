<?php
require_once __DIR__ . '/../auth.php';
require_login();
$table = $_GET['tabela'] ?? null;
$id = $_GET['id'] ?? null;
if (!$table || !$id) { echo 'missing'; exit; }
header('Location: /crud.php?tabela=' . urlencode($table) . '&acao=delete&id=' . urlencode($id));
exit;
