<?php

declare(strict_types=1);

/**
 * Carrega tudo o que as páginas precisam. Cada página começa com:
 *   require __DIR__ . '/includes/bootstrap.php';
 */

date_default_timezone_set('America/Sao_Paulo');

require __DIR__ . '/helpers.php';
require __DIR__ . '/conexao.php';
require __DIR__ . '/auth.php';
require __DIR__ . '/candidaturas.php';
