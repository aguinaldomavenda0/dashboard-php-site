<?php
require_once __DIR__ . '/auth.php';
require_login();

$pdo = db();

$table = $_REQUEST['tabela'] ?? null;
$acao  = $_REQUEST['acao'] ?? null;
$id    = $_REQUEST['id'] ?? null;

if (!$table) {
    flash_set('Parâmetro tabela obrigatório');
    //header('Location: /index.php'); exit;
}

file_put_contents(__DIR__ . '/debug.log', print_r([
    'TIMESTAMP' => date('Y-m-d H:i:s'),
    'REQUEST_METHOD' => $_SERVER['REQUEST_METHOD'],
    'acao' => $_REQUEST['acao'] ?? null,
    'tabela' => $_REQUEST['tabela'] ?? null,
    'id' => $_REQUEST['id'] ?? null,
    'POST' => $_POST,
    'FILES' => $_FILES,
], true), FILE_APPEND);

// Validate table exists
$st = $pdo->prepare("SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?");
$st->execute([$table]);
if (!$st->fetch()) {
    flash_set('Tabela não existe: ' . htmlspecialchars($table));
    header('Location: /index.php'); exit;
}

// Get columns metadata
$colsStmt = $pdo->prepare("SELECT COLUMN_NAME, COLUMN_KEY, DATA_TYPE, EXTRA FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? ORDER BY ORDINAL_POSITION");
$colsStmt->execute([$table]);
$columns = $colsStmt->fetchAll();
$colNames = array_map(fn($c)=>$c['COLUMN_NAME'],$columns);

// Verificar se é tabela de usuários
$isUserTable = ($table === 'usuarios');
$ignoredFields = ['criado_em', 'atualizado_em', 'nivel_admin'];

// Collect fields from POST
$fields = [];
foreach($colNames as $c) {
    // Ignorar campos especiais da tabela usuários
    if ($isUserTable && in_array($c, $ignoredFields)) {
        continue;
    }
    
    if (isset($_POST[$c])) {
        $value = $_POST[$c];
        
        // Tratamento especial para senha de usuários
        if ($isUserTable && $c === 'senha') {
            // Se for edição e senha estiver vazia, não atualizar
            if ($acao === 'update' && empty($value)) {
                continue;
            }
            // Se senha não estiver vazia, criptografar
            if (!empty($value)) {
                $value = password_hash($value, PASSWORD_DEFAULT);
            }
        }
        
        $fields[$c] = $value;
    }
}

// Handle uploads
$uploadBase = __DIR__ . '/uploads/' . $table;
if (!is_dir($uploadBase)) mkdir($uploadBase, 0777, true);
foreach($_FILES as $name => $file) {
    // Ignorar uploads para campos especiais de usuários
    if ($isUserTable && in_array($name, $ignoredFields)) {
        continue;
    }
    
    if ($file['error'] === UPLOAD_ERR_OK) {
        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $fname = time() . '-' . bin2hex(random_bytes(6)) . '.' . $ext;
        $dest = $uploadBase . '/' . $fname;
        if (move_uploaded_file($file['tmp_name'], $dest)) {
            $fields[$name] = '/uploads/' . $table . '/' . $fname;
        }
    }
}

try {
    if ($acao === 'insert' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        // remove auto_increment columns if empty
        foreach($columns as $col){
            if (strpos($col['EXTRA'],'auto_increment')!==false && (!isset($fields[$col['COLUMN_NAME']]) || $fields[$col['COLUMN_NAME']]==='')){
                unset($fields[$col['COLUMN_NAME']]);
            }
        }
        
        // Para usuários, validar se senha foi fornecida
        if ($isUserTable && !isset($fields['senha'])) {
            flash_set('Senha é obrigatória para criar usuário');
            header('Location: /form.php?tabela=' . urlencode($table)); exit;
        }
        
        if (empty($fields)) {
            flash_set('Nenhum campo para inserir');
            header('Location: /form.php?tabela=' . urlencode($table)); exit;
        }
        
        $cols = array_keys($fields);
        $place = implode(',', array_fill(0,count($cols),'?'));
        $sql = 'INSERT INTO `' . $table . '` (' . implode(',',array_map(fn($c) => '`'.$c.'`',$cols)) . ') VALUES (' . $place . ')';
        $stmt = $pdo->prepare($sql);
        $stmt->execute(array_values($fields));
        $insertId = $pdo->lastInsertId();
        flash_set('Registro criado (id=' . $insertId . ')');
        header('Location: /table.php?tabela=' . urlencode($table)); exit;
    }

    if ($acao === 'update' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!$id) { flash_set('id obrigatório para update'); header('Location: /table.php?tabela=' . urlencode($table)); exit; }
        if (empty($fields)) { flash_set('Nenhum campo para atualizar'); header('Location: /form.php?tabela=' . urlencode($table) . '&id=' . urlencode($id)); exit; }
        
        $sets = implode(',', array_map(fn($c)=>"`$c`=?", array_keys($fields)));
        $sql = 'UPDATE `' . $table . '` SET ' . $sets . ' WHERE id = ?';
        $stmt = $pdo->prepare($sql);
        $stmt->execute(array_merge(array_values($fields), [$id]));
        flash_set('Registro atualizado');
        header('Location: /table.php?tabela=' . urlencode($table)); exit;
    }

    if ($acao === 'delete') {
        if (!$id) { flash_set('id obrigatório para delete'); header('Location: /table.php?tabela=' . urlencode($table)); exit; }
        $stmt = $pdo->prepare('DELETE FROM `' . $table . '` WHERE id = ?');
        $stmt->execute([$id]);
        flash_set('Registro apagado');
        header('Location: /table.php?tabela=' . urlencode($table)); exit;
    }

} catch (Exception $e) {
    flash_set('Erro: ' . $e->getMessage());
    header('Location: /table.php?tabela=' . urlencode($table)); exit;
}

// default: go to table
header('Location: /table.php?tabela=' . urlencode($table));
exit;