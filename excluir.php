<?php

declare(strict_types=1);

/**
 * Exclui uma candidatura.
 *
 * Antes era delete.php?id=28 (GET): qualquer link, até um aberto sem querer,
 * apagava o registro. Agora só aceita POST, com token CSRF, do próprio usuário,
 * e o painel pede confirmação antes de enviar.
 */

require __DIR__ . '/includes/bootstrap.php';

$usuario = exigir_login();
exigir_post_com_csrf();

$id = (int) ($_POST['id'] ?? 0);

if (excluir_candidatura($conn, $usuario['id'], $id)) {
    flash('sucesso', 'Candidatura excluída.');
} else {
    flash('erro', 'Candidatura não encontrada.');
}

redirecionar('index.php');
