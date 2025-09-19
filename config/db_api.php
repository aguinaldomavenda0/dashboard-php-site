<?php
// config/db.php - edit to match your environment
/*return [
  'dsn' => 'mysql:host=localhost;dbname=dash_aoc_services;charset=utf8mb4',
  'user' => 'root',
  'pass' => '',
];*/

function db(): PDO {
    static $pdo;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $config = [
        'dsn' => 'mysql:host=localhost;dbname=dash_aoc_services;charset=utf8mb4',
        'user' => 'root',
        'pass' => '',
    ];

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