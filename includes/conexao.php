<?php

declare(strict_types=1);

/**
 * Conexão com o banco (evolução do conexao.php original).
 *
 * Correções em relação à versão antiga:
 *  - charset=utf8mb4 na conexão: acentos e emojis chegam certos ao banco
 *  - ERRMODE_EXCEPTION: erros de SQL viram exceções, em vez de falhar em silêncio
 *  - Mensagem amigável se o MySQL estiver desligado (antes aparecia um erro fatal)
 */

$config = require __DIR__ . '/config.php';

$dsn = "mysql:host={$config['host']};port={$config['porta']};dbname={$config['banco']};charset=utf8mb4";

try {
    $conn = new PDO($dsn, $config['usuario'], $config['senha'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false, // prepared statements reais no MySQL
    ]);
} catch (PDOException) {
    http_response_code(500);
    exit('Não foi possível conectar ao banco de dados. O MySQL está ligado?');
}
