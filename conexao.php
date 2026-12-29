<?php

function conectar(): PDO {
    $pdo = new PDO(
        'mysql:host=127.0.0.1;port=3306;dbname=radflow;charset=utf8mb4',
        'root',
        '', // XAMPP: senha vazia
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
    return $pdo;
}

// o app em Flutter manda os dados em JSON, aqui eu transformo em array
function lerJson(): array {
    $dados = json_decode(file_get_contents('php://input'), true);
    return is_array($dados) ? $dados : [];
}

// devolve a resposta pro app e para o script
function responder(int $status, array $corpo): void {
    header('Content-Type: application/json; charset=utf-8');
    http_response_code($status);
    echo json_encode($corpo, JSON_UNESCAPED_UNICODE);
    exit;
}

// essas rotas só funcionam com POST
function exigirPost(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        responder(405, ['ok' => false, 'erro' => 'Use o método POST']);
    }
}
