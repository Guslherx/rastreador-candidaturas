<?php

declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';

if (usuario_logado()) {
    redirecionar('index.php');
}

$erros = [];
$nome = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigir_post_com_csrf();
    $nome = (string) ($_POST['nome'] ?? '');
    $email = (string) ($_POST['email'] ?? '');
    $senha = (string) ($_POST['senha'] ?? '');

    if ($senha !== (string) ($_POST['confirmar_senha'] ?? '')) {
        $erros[] = 'As senhas não conferem.';
    } else {
        $erros = cadastrar_usuario($conn, $nome, $email, $senha);
    }

    if ($erros === []) {
        flash('sucesso', 'Conta criada! Cadastre sua primeira candidatura.');
        redirecionar('index.php');
    }
}

$tituloPagina = 'Criar conta';
require __DIR__ . '/includes/topo.php';
?>

<section class="cartao cartao-estreito">
    <h1>Criar conta</h1>

    <?php if ($erros): ?>
        <div class="aviso aviso-erro">
            <?php foreach ($erros as $erro): ?>
                <div><?= e($erro) ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="post" class="formulario">
        <?= csrf_campo() ?>

        <label>
            Nome
            <input type="text" name="nome" value="<?= e($nome) ?>" required maxlength="100" autocomplete="name">
        </label>

        <label>
            E-mail
            <input type="email" name="email" value="<?= e($email) ?>" required maxlength="150" autocomplete="email">
        </label>

        <label>
            Senha <span class="texto-suave">(mínimo 8 caracteres)</span>
            <input type="password" name="senha" required minlength="8" autocomplete="new-password">
        </label>

        <label>
            Confirmar senha
            <input type="password" name="confirmar_senha" required minlength="8" autocomplete="new-password">
        </label>

        <button type="submit" class="botao botao-principal">Criar conta</button>
    </form>

    <p class="texto-suave centro">Já tem conta? <a href="login.php">Entrar</a></p>
</section>

<?php require __DIR__ . '/includes/rodape.php'; ?>
