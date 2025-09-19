<?php
// auth.php - simple session/auth helpers
// Sessions stored in ./sessions (created automatically)
if (!is_dir(__DIR__ . '/sessions')) mkdir(__DIR__ . '/sessions', 0777, true);
session_save_path(__DIR__ . '/sessions');
if (session_status() === PHP_SESSION_NONE) session_start();

function db() {
    static $pdo = null;
    if ($pdo) return $pdo;
    $cfg = include __DIR__ . '/config/db.php';
    $pdo = new PDO($cfg['dsn'], $cfg['user'], $cfg['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    return $pdo;
}

function require_login() {
    if (empty($_SESSION['user'])) {
        // redirect to login page (public/login.php)
        header('Location: /login.php');
        exit;
    }
}

function current_user() {
    return $_SESSION['user'] ?? null;
}

function login_user_by_row(array $row) {
    // remove sensitive fields before storing in session
    if (isset($row['senha'])) unset($row['senha']);
    $_SESSION['user'] = $row;
}

function flash_set($msg) {
    $_SESSION['flash'] = $msg;
}

function flash_get() {
    $m = $_SESSION['flash'] ?? null;
    if (isset($_SESSION['flash'])) unset($_SESSION['flash']);
    return $m;
}
 
// tables_config.php
// Configuração de tabelas permitidas, labels e colunas visíveis

