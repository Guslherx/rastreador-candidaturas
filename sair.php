<?php

declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';

// Logout também é POST com CSRF: um link ou imagem em outro site não consegue te deslogar
exigir_post_com_csrf();
sair();

// Nova sessão só para mostrar a mensagem
session_start();
flash('info', 'Você saiu da sua conta.');
redirecionar('login.php');
