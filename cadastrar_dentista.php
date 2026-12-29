<?php
// POST /radflow/cadastrar_dentista.php
// Corpo: { "nome", "cro", "email", "senha" }
require_once __DIR__ . '/conexao.php';
exigirPost();

$d     = lerJson();
$nome  = trim($d['nome']  ?? '');
$cro   = strtoupper(trim($d['cro'] ?? ''));
$email = strtolower(trim($d['email'] ?? ''));
$senha = $d['senha'] ?? '';

// confiro se veio tudo preenchido
if ($nome === '' || $cro === '' || $email === '' || $senha === '') {
    responder(400, ['ok' => false, 'erro' => 'Preencha todos os campos']);
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    responder(400, ['ok' => false, 'erro' => 'E-mail inválido']);
}
if (!preg_match('/^[A-Z]{2}-\d{6}$/', $cro)) {
    responder(400, ['ok' => false, 'erro' => 'CRO inválido (use o formato SP-123456)']);
}
if (strlen($senha) < 6) {
    responder(400, ['ok' => false, 'erro' => 'A senha precisa ter ao menos 6 caracteres']);
}

try {
    $pdo = conectar();
    $pdo->beginTransaction();

    $hash = password_hash($senha, PASSWORD_DEFAULT);

    // Já existe usuário com esse e-mail?
    $st = $pdo->prepare('SELECT id, status_conta, tipo_perfil FROM usuarios WHERE email = ? FOR UPDATE');
    $st->execute([$email]);
    $existente = $st->fetch();

    if ($existente) {
        // se a radiologia já tinha cadastrado esse dentista, só ativo a conta dele
        if ($existente['tipo_perfil'] === 'dentista' && $existente['status_conta'] === 'pendente_convite') {
            $st = $pdo->prepare('SELECT id FROM dentistas WHERE usuario_id = ? AND cro = ?');
            $st->execute([$existente['id'], $cro]);
            if (!$st->fetch()) {
                $pdo->rollBack();
                responder(409, ['ok' => false, 'erro' => 'O CRO não confere com o convite recebido']);
            }
            $st = $pdo->prepare("UPDATE usuarios SET nome = ?, senha_hash = ?, status_conta = 'ativo' WHERE id = ?");
            $st->execute([$nome, $hash, $existente['id']]);
            $pdo->commit();
            responder(200, ['ok' => true, 'id' => (int)$existente['id'], 'mensagem' => 'Conta ativada']);
        }
        $pdo->rollBack();
        responder(409, ['ok' => false, 'erro' => 'E-mail já cadastrado']);
    }

    // CRO já usado?
    $st = $pdo->prepare('SELECT id FROM dentistas WHERE cro = ?');
    $st->execute([$cro]);
    if ($st->fetch()) {
        $pdo->rollBack();
        responder(409, ['ok' => false, 'erro' => 'CRO já cadastrado']);
    }

    // crio usuário e dentista juntos: se um falhar, nenhum fica salvo
    $st = $pdo->prepare("INSERT INTO usuarios (nome, email, senha_hash, tipo_perfil, status_conta)
                         VALUES (?, ?, ?, 'dentista', 'ativo')");
    $st->execute([$nome, $email, $hash]);
    $usuarioId = (int)$pdo->lastInsertId();

    $st = $pdo->prepare('INSERT INTO dentistas (usuario_id, cro) VALUES (?, ?)');
    $st->execute([$usuarioId, $cro]);

    $pdo->commit();
    responder(201, ['ok' => true, 'id' => $usuarioId, 'mensagem' => 'Cadastro realizado']);

} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    error_log($e->getMessage());
    responder(500, ['ok' => false, 'erro' => 'Erro interno no servidor']);
}
