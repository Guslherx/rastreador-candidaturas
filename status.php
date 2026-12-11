<?php

declare(strict_types=1);

/** Troca rápida de status, usada pelo seletor de cada item do painel. */

require __DIR__ . '/includes/bootstrap.php';

$usuario = exigir_login();
exigir_post_com_csrf();

$id = (int) ($_POST['id'] ?? 0);
$status = (string) ($_POST['status'] ?? '');

if (mudar_status($conn, $usuario['id'], $id, $status)) {
    flash('sucesso', 'Status atualizado para "' . STATUS[$status] . '".');
} else {
    flash('erro', 'Não foi possível atualizar o status.');
}

redirecionar('index.php');
