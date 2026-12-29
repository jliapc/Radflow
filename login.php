<?php
// POST /radflow/login.php
// Corpo: { "email", "senha", "perfil": "dentista" | "radiologia" }
require_once __DIR__ . '/conexao.php';
exigirPost();

$d      = lerJson();
$email  = strtolower(trim($d['email'] ?? ''));
$senha  = $d['senha'] ?? '';
$perfil = $d['perfil'] ?? '';

if ($email === '' || $senha === '') {
    responder(400, ['ok' => false, 'erro' => 'Informe e-mail e senha']);
}

try {
    $pdo = conectar();
    $st = $pdo->prepare('SELECT id, nome, senha_hash, tipo_perfil, status_conta FROM usuarios WHERE email = ?');
    $st->execute([$email]);
    $u = $st->fetch();

    // mesma mensagem pros dois casos, assim ninguém descobre quais e-mails têm conta
    if (!$u || $u['senha_hash'] === null || !password_verify($senha, $u['senha_hash'])) {
        if ($u && $u['status_conta'] === 'pendente_convite') {
            responder(403, ['ok' => false, 'erro' => 'Conta ainda não ativada. Faça o primeiro acesso.']);
        }
        responder(401, ['ok' => false, 'erro' => 'E-mail ou senha inválidos']);
    }

    // o app manda qual perfil está tentando entrar
    if ($perfil !== '' && $perfil !== $u['tipo_perfil']) {
        responder(403, ['ok' => false, 'erro' => 'Este e-mail pertence a outro tipo de perfil']);
    }

    // guardo no log que essa pessoa entrou
    $st = $pdo->prepare('INSERT INTO logs_acesso (usuario_id, acao) VALUES (?, ?)');
    $st->execute([$u['id'], 'login']);

    responder(200, [
        'ok'     => true,
        'id'     => (int)$u['id'],
        'nome'   => $u['nome'],
        'perfil' => $u['tipo_perfil'],
    ]);

} catch (Throwable $e) {
    error_log($e->getMessage());
    responder(500, ['ok' => false, 'erro' => 'Erro interno no servidor']);
}
