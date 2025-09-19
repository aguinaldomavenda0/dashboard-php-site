<?php
require_once __DIR__ . '/auth.php';
$pdo = db();
try {
    $r = $pdo->query("SHOW TABLES LIKE 'usuarios'")->fetch();
    if (!$r) { echo 'Tabela usuarios não encontrada. Cria a tabela primeiro.'; exit; }
    $check = $pdo->prepare('SELECT id FROM usuarios WHERE email = ? LIMIT 1');
    $check->execute(['admin@localhost']);
    if ($check->fetch()) { echo 'Admin já existe.'; exit; }
    \$pwd = password_hash('admin123', PASSWORD_BCRYPT);
    \$stmt = \$pdo->prepare('INSERT INTO usuarios (site,nome,email,telefone,senha,nivel_admin) VALUES (?,?,?,?,?,?)');
    \$stmt->execute(['default','Admin','admin@localhost','','' . \$pwd,1]);
    echo 'Admin criado: email=admin@localhost password=admin123';
} catch (Exception \$e) {
    echo 'Erro: ' . \$e->getMessage();
}
