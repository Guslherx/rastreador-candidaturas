<?php

declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';

$usuario = exigir_login();

$busca = trim((string) ($_GET['q'] ?? ''));
$statusFiltro = (string) ($_GET['status'] ?? '');

$resumo = resumo_candidaturas($conn, $usuario['id']);
$candidaturas = listar_candidaturas($conn, $usuario['id'], $busca, $statusFiltro);
$filtrando = $busca !== '' || isset(STATUS[$statusFiltro]);

$tituloPagina = 'Painel';
require __DIR__ . '/includes/topo.php';
?>

<div class="cabecalho-pagina">
    <h1>Minhas candidaturas</h1>
    <a class="botao botao-principal" href="candidatura.php">+ Nova candidatura</a>
</div>

<!-- Resumo -->
<section class="resumo" aria-label="Resumo">
    <div class="numero-cartao">
        <span class="numero"><?= $resumo['total'] ?></span>
        <span class="rotulo">candidaturas</span>
    </div>
    <div class="numero-cartao">
        <span class="numero"><?= $resumo['taxa_resposta'] ?>%</span>
        <span class="rotulo">taxa de resposta</span>
    </div>
    <div class="numero-cartao">
        <span class="numero"><?= $resumo['por_status']['entrevista'] ?></span>
        <span class="rotulo">em entrevista</span>
    </div>
    <div class="numero-cartao <?= $resumo['paradas'] > 0 ? 'numero-alerta' : '' ?>">
        <span class="numero"><?= $resumo['paradas'] ?></span>
        <span class="rotulo">paradas há <?= DIAS_PARA_ALERTA ?>+ dias</span>
    </div>
</section>

<!-- Funil por status: cada etapa também funciona como filtro -->
<nav class="funil" aria-label="Filtrar por status">
    <a class="funil-item <?= $statusFiltro === '' ? 'ativo' : '' ?>" href="index.php">
        Todas <strong><?= $resumo['total'] ?></strong>
    </a>
    <?php foreach (STATUS as $chave => $rotulo): ?>
        <a class="funil-item status-<?= e($chave) ?> <?= $statusFiltro === $chave ? 'ativo' : '' ?>"
           href="?<?= e(http_build_query(['status' => $chave, 'q' => $busca])) ?>">
            <?= e($rotulo) ?> <strong><?= $resumo['por_status'][$chave] ?></strong>
        </a>
    <?php endforeach; ?>
</nav>

<!-- Busca -->
<form class="busca" method="get">
    <?php if (isset(STATUS[$statusFiltro])): ?>
        <input type="hidden" name="status" value="<?= e($statusFiltro) ?>">
    <?php endif; ?>
    <label class="leitor-de-tela" for="q">Buscar</label>
    <input id="q" type="search" name="q" value="<?= e($busca) ?>" placeholder="Buscar por empresa ou vaga">
    <button type="submit" class="botao">Buscar</button>
    <?php if ($filtrando): ?>
        <a class="botao botao-texto" href="index.php">Limpar</a>
    <?php endif; ?>
</form>

<!-- Lista -->
<?php if ($candidaturas === []): ?>
    <div class="vazio">
        <?php if ($filtrando): ?>
            <p>Nenhuma candidatura com esses filtros.</p>
            <a class="botao" href="index.php">Ver todas</a>
        <?php else: ?>
            <p>Você ainda não cadastrou nenhuma candidatura.</p>
            <a class="botao botao-principal" href="candidatura.php">Cadastrar a primeira</a>
        <?php endif; ?>
    </div>
<?php else: ?>
    <ul class="lista">
        <?php foreach ($candidaturas as $c): ?>
            <?php
            $diasParada = dias_desde($c['atualizado_em']);
            $parada = in_array($c['status'], STATUS_EM_ANDAMENTO, true) && $diasParada >= DIAS_PARA_ALERTA;
            ?>
            <li class="item">
                <div class="item-principal">
                    <h2 class="item-titulo">
                        <?php if ($c['link']): ?>
                            <a href="<?= e($c['link']) ?>" target="_blank" rel="noopener noreferrer"><?= e($c['vaga']) ?></a>
                        <?php else: ?>
                            <?= e($c['vaga']) ?>
                        <?php endif; ?>
                    </h2>
                    <p class="item-detalhes">
                        <strong><?= e($c['empresa']) ?></strong>
                        <span>Enviada em <?= e(data_br($c['data_candidatura'])) ?></span>
                        <?php if ($c['bolsa'] !== null): ?>
                            <span><?= e(dinheiro_br($c['bolsa'])) ?></span>
                        <?php endif; ?>
                    </p>
                    <?php if ($parada): ?>
                        <p class="item-alerta">Sem novidades há <?= $diasParada ?> dias. Que tal mandar um follow-up?</p>
                    <?php endif; ?>
                </div>

                <div class="item-acoes">
                    <!-- Troca rápida de status: muda e envia sozinho -->
                    <form method="post" action="status.php" class="form-status">
                        <?= csrf_campo() ?>
                        <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                        <label class="leitor-de-tela" for="status-<?= (int) $c['id'] ?>">Status</label>
                        <select id="status-<?= (int) $c['id'] ?>" name="status"
                                class="selo-status status-<?= e($c['status']) ?>" onchange="this.form.submit()">
                            <?php foreach (STATUS as $chave => $rotulo): ?>
                                <option value="<?= e($chave) ?>" <?= $c['status'] === $chave ? 'selected' : '' ?>><?= e($rotulo) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <noscript><button type="submit" class="botao">OK</button></noscript>
                    </form>

                    <a class="botao" href="candidatura.php?id=<?= (int) $c['id'] ?>">Editar</a>

                    <!-- Excluir é POST com confirmação (antes era um link GET) -->
                    <form method="post" action="excluir.php"
                          onsubmit="return confirm('Excluir a candidatura para <?= e(addslashes($c['vaga'])) ?>?');">
                        <?= csrf_campo() ?>
                        <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                        <button type="submit" class="botao botao-perigo">Excluir</button>
                    </form>
                </div>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<?php require __DIR__ . '/includes/rodape.php'; ?>
