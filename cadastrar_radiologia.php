<?php
// POST /radflow/cadastrar_radiologia.php
// Corpo: { "cnpj", "nome", "responsavel_nome", "responsavel_cro", "email", "telefone", "senha" }
require_once __DIR__ . '/conexao.php';
exigirPost();

$d     = lerJson();
$cnpj  = trim($d['cnpj'] ?? '');
$nome  = trim($d['nome'] ?? '');
$rtNome = trim($d['responsavel_nome'] ?? '');
$rtCro  = strtoupper(trim($d['responsavel_cro'] ?? ''));
$email = strtolower(trim($d['email'] ?? ''));
$tel   = trim($d['telefone'] ?? '');
$senha = $d['senha'] ?? '';

if ($cnpj === '' || $nome === '' || $rtNome === '' || $rtCro === '' || $email === '' || $senha === '') {
    responder(400, ['ok' => false, 'erro' => 'Preencha todos os campos']);
}
if (!preg_match('/^\d{2}\.\d{3}\.\d{3}\/\d{4}-\d{2}$/', $cnpj)) {
    responder(400, ['ok' => false, 'erro' => 'CNPJ inválido']);
}
if (!preg_match('/^[A-Z]{2}-\d{6}$/', $rtCro)) {
    responder(400, ['ok' => false, 'erro' => 'CRO do responsável inválido']);
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    responder(400, ['ok' => false, 'erro' => 'E-mail inválido']);
}
if (strlen($senha) < 6) {
    responder(400, ['ok' => false, 'erro' => 'A senha precisa ter ao menos 6 caracteres']);
}

try {
    $pdo = conectar();

    $st = $pdo->prepare('SELECT 1 FROM usuarios WHERE email = ?');
    $st->execute([$email]);
    if ($st->fetch()) responder(409, ['ok' => false, 'erro' => 'E-mail já cadastrado']);

    $st = $pdo->prepare('SELECT 1 FROM radiologias WHERE cnpj = ?');
    $st->execute([$cnpj]);
    if ($st->fetch()) responder(409, ['ok' => false, 'erro' => 'CNPJ já cadastrado']);

    $pdo->beginTransaction();

    $st = $pdo->prepare("INSERT INTO usuarios (nome, email, senha_hash, tipo_perfil, status_conta)
                         VALUES (?, ?, ?, 'radiologia', 'ativo')");
    $st->execute([$nome, $email, password_hash($senha, PASSWORD_DEFAULT)]);
    $usuarioId = (int)$pdo->lastInsertId();

    $st = $pdo->prepare('INSERT INTO radiologias
        (usuario_id, cnpj, telefone, responsavel_tecnico_nome, responsavel_tecnico_cro)
        VALUES (?, ?, ?, ?, ?)');
    $st->execute([$usuarioId, $cnpj, $tel ?: null, $rtNome, $rtCro]);

    $pdo->commit();
    responder(201, ['ok' => true, 'id' => $usuarioId, 'mensagem' => 'Cadastro realizado']);

} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    error_log($e->getMessage());
    responder(500, ['ok' => false, 'erro' => 'Erro interno no servidor']);
}
