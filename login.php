<?php

declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';

if (usuario_logado()) {
    redirecionar('index.php');
}

$erro = null;
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigir_post_com_csrf();
    $email = (string) ($_POST['email'] ?? '');

    if (fazer_login($conn, $email, (string) ($_POST['senha'] ?? ''))) {
        redirecionar('index.php');
    }

    // Mensagem genérica de propósito: não revela se o e-mail existe ou não
    $erro = 'E-mail ou senha incorretos.';
}

$tituloPagina = 'Entrar';
require __DIR__ . '/includes/topo.php';
?>

<section class="cartao cartao-estreito">
    <h1>Entrar</h1>
    <p class="texto-suave">Acompanhe suas candidaturas de estágio e emprego num lugar só.</p>

    <?php if ($erro): ?>
        <div class="aviso aviso-erro"><?= e($erro) ?></div>
    <?php endif; ?>

    <form method="post" class="formulario">
        <?= csrf_campo() ?>

        <label>
            E-mail
            <input type="email" name="email" value="<?= e($email) ?>" required autofocus autocomplete="email">
        </label>

        <label>
            Senha
            <input type="password" name="senha" required autocomplete="current-password">
        </label>

        <button type="submit" class="botao botao-principal">Entrar</button>
    </form>

    <p class="texto-suave centro">Ainda não tem conta? <a href="cadastro.php">Cadastre-se</a></p>
</section>

<?php require __DIR__ . '/includes/rodape.php'; ?>
