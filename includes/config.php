<?php

declare(strict_types=1);

/**
 * Configuração do banco de dados.
 *
 * Os valores padrão funcionam no XAMPP (usuário root, sem senha).
 * Em produção, defina as variáveis de ambiente DB_HOST, DB_PORT,
 * DB_DATABASE, DB_USERNAME e DB_PASSWORD no servidor: assim nenhuma
 * senha fica escrita no código nem vai para o GitHub.
 */
return [
    'host' => getenv('DB_HOST') ?: '127.0.0.1',
    'porta' => getenv('DB_PORT') ?: '3306',
    'banco' => getenv('DB_DATABASE') ?: 'rastreador_candidaturas',
    'usuario' => getenv('DB_USERNAME') ?: 'root',
    'senha' => getenv('DB_PASSWORD') ?: '',
];
