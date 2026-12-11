<?php
/**
 * Início do HTML, comum a todas as páginas.
 * Antes de incluir, defina $tituloPagina.
 */
$usuarioTopo = usuario_logado();
$flash = pegar_flash();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($tituloPagina ?? 'Rastreador de Candidaturas') ?> · Rastreador de Candidaturas</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header class="topo">
    <div class="container topo-conteudo">
        <a class="marca" href="index.php">
            <svg class="marca-icone" viewBox="0 0 24 24" aria-hidden="true">
                <rect x="3" y="4" width="18" height="17" rx="2" />
                <path d="M8 2.5v3M16 2.5v3M3 9h18M8 14l2.5 2.5L16 12" />
            </svg>
            Rastreador de Candidaturas
        </a>

        <?php if ($usuarioTopo): ?>
            <div class="topo-usuario">
                <span>Olá, <?= e($usuarioTopo['nome']) ?></span>
                <form method="post" action="sair.php">
                    <?= csrf_campo() ?>
                    <button type="submit" class="botao botao-texto">Sair</button>
                </form>
            </div>
        <?php endif; ?>
    </div>
</header>

<main class="container">
    <?php if ($flash): ?>
        <div class="aviso aviso-<?= e($flash['tipo']) ?>" role="status"><?= e($flash['mensagem']) ?></div>
    <?php endif; ?>
