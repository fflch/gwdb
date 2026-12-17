<?php

require __DIR__ . '/../vendor/autoload.php';

use Dotenv\Dotenv;
use Fflch\Gwdb\Database;

header('Content-Type: application/json');

// carrega .env (se existir); variaveis ja definidas no ambiente tem prioridade
Dotenv::createUnsafeImmutable(__DIR__ . '/../')->safeLoad();

// validacao do X-Token: falha fechada se TOKEN nao estiver configurado
$token = $_ENV['TOKEN'] ?? $_SERVER['TOKEN'] ?? getenv('TOKEN') ?: '';
$recebido = $_SERVER['HTTP_X_TOKEN'] ?? '';

if (!is_string($token) || $token === '' || !is_string($recebido) || !hash_equals($token, $recebido)) {
    http_response_code(401);
    echo json_encode(['error' => 'unauthorized']);
    exit;
}

// GET / serve apenas para testar a autenticacao
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
    echo json_encode(['success' => true]);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true) ?? [];

// "driver" e opcional: se nao vier, usa DB_DRIVER_PADRAO do .env
Database::usar($input['driver'] ?? null);

$action = $input['action'] ?? null;
$nome = $input['nome'] ?? null;

$resposta = match ($action) {
    'listar_databases' => Database::listar_databases(),
    'listar_usuarios' => Database::listar_usuarios(),
    'database_existe' => json_encode(['existe' => Database::database_existe($nome)]),
    'usuario_existe' => json_encode(['existe' => Database::usuario_existe($nome)]),
    'criar_database' => Database::criar_database($nome),
    'criar_usuario' => Database::criar_usuario($nome),
    'criar_database_usuario' => Database::criar_database_usuario($nome),
    'conceder_privilegios' => Database::conceder_privilegios($nome),
    'criar_database_usuario_privilegio' => Database::criar_database_usuario_privilegio($nome),
    'trocar_senha' => Database::trocar_senha($nome),
    default => json_encode(['sucesso' => false, 'mensagem' => 'Action invalida']),
};

echo $resposta;