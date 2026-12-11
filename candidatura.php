<?php

declare(strict_types=1);

/**
 * Formulário de candidatura: cria (sem ?id) ou edita (com ?id=5).
 *
 * Substitui o editar.php + processamento.php + update.php antigos e corrige:
 *  - o bug do campo vazio na edição (lia a coluna errada)
 *  - valores sem htmlspecialchars no formulário (XSS)
 *  - edição de um id inexistente (antes gerava erros na tela)
 *  - falta de validação (dava pra salvar texto vazio)
 */

require __DIR__ . '/includes/bootstrap.php';

$usuario = exigir_login();

$id = (int) ($_GET['id'] ?? 0);
$editando = $id > 0;
$erros = [];

if ($editando) {
    $candidatura = buscar_candidatura($conn, $usuario['id'], $id);

    if ($candidatura === null) {
        // Não existe OU é de outro usuário: para quem pediu, as duas coisas são iguais
        flash('erro', 'Candidatura não encontrada.');
        redirecionar('index.php');
    }

    // Banco guarda "1800.00"; no formulário mostramos no formato brasileiro "1800,00"
    if ($candidatura['bolsa'] !== null) {
        $candidatura['bolsa'] = str_replace('.', ',', $candidatura['bolsa']);
    }
} else {
    // Valores iniciais de uma candidatura nova
    $candidatura = [
        'empresa' => '', 'vaga' => '', 'link' => '', 'status' => 'enviada',
        'data_candidatura' => date('Y-m-d'), 'bolsa' => '', 'observacoes' => '',
    ];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigir_post_com_csrf();
    [$dados, $erros] = validar_candidatura($_POST);

    if ($erros === []) {
        if ($editando) {
            atualizar_candidatura($conn, $usuario['id'], $id, $dados);
            flash('sucesso', 'Candidatura atualizada.');
        } else {
            criar_candidatura($conn, $usuario['id'], $dados);
            flash('sucesso', 'Candidatura cadastrada. Boa sorte! 🍀');
        }

        redirecionar('index.php');
    }

    // Com erro: mantém no formulário o que a pessoa digitou
    $candidatura = array_merge($candidatura, array_map(fn ($v) => $v ?? '', $dados));
}

$historico = $editando ? historico_da_candidatura($conn, $usuario['id'], $id) : [];

$tituloPagina = $editando ? 'Editar candidatura' : 'Nova candidatura';
require __DIR__ . '/includes/topo.php';

/** Mostra a mensagem de erro de um campo, se houver. */
$erroCampo = fn (string $campo): string => isset($erros[$campo])
    ? '<span class="erro-campo">' . e($erros[$campo]) . '</span>'
    : '';
?>

<div class="cabecalho-pagina">
    <h1><?= e($tituloPagina) ?></h1>
    <a class="botao botao-texto" href="index.php">← Voltar</a>
</div>

<?php if ($erros): ?>
    <div class="aviso aviso-erro">Confira os campos destacados abaixo.</div>
<?php endif; ?>

<div class="grade-formulario">
    <form method="post" class="cartao formulario" novalidate>
        <?= csrf_campo() ?>

        <div class="duas-colunas">
            <label class="<?= isset($erros['empresa']) ? 'com-erro' : '' ?>">
                Empresa *
                <input type="text" name="empresa" value="<?= e($candidatura['empresa']) ?>" required maxlength="150" autofocus>
                <?= $erroCampo('empresa') ?>
            </label>

            <label class="<?= isset($erros['vaga']) ? 'com-erro' : '' ?>">
                Vaga *
                <input type="text" name="vaga" value="<?= e($candidatura['vaga']) ?>" required maxlength="150">
                <?= $erroCampo('vaga') ?>
            </label>
        </div>

        <label class="<?= isset($erros['link']) ? 'com-erro' : '' ?>">
            Link da vaga
            <input type="url" name="link" value="<?= e($candidatura['link']) ?>" placeholder="https://..." maxlength="500">
            <?= $erroCampo('link') ?>
        </label>

        <div class="tres-colunas">
            <label class="<?= isset($erros['status']) ? 'com-erro' : '' ?>">
                Status
                <select name="status">
                    <?php foreach (STATUS as $chave => $rotulo): ?>
                        <option value="<?= e($chave) ?>" <?= $candidatura['status'] === $chave ? 'selected' : '' ?>><?= e($rotulo) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= $erroCampo('status') ?>
            </label>

            <label class="<?= isset($erros['data_candidatura']) ? 'com-erro' : '' ?>">
                Data da candidatura *
                <input type="date" name="data_candidatura" value="<?= e($candidatura['data_candidatura']) ?>"
                       max="<?= date('Y-m-d') ?>" required>
                <?= $erroCampo('data_candidatura') ?>
            </label>

            <label class="<?= isset($erros['bolsa']) ? 'com-erro' : '' ?>">
                Bolsa / salário (R$)
                <input type="text" name="bolsa" value="<?= e($candidatura['bolsa']) ?>" placeholder="1500,00" inputmode="decimal">
                <?= $erroCampo('bolsa') ?>
            </label>
        </div>

        <label>
            Observações
            <textarea name="observacoes" rows="4" placeholder="Etapas, contatos, o que estudar para a entrevista..."><?= e($candidatura['observacoes']) ?></textarea>
        </label>

        <div class="acoes-formulario">
            <button type="submit" class="botao botao-principal"><?= $editando ? 'Salvar alterações' : 'Cadastrar' ?></button>
            <a class="botao botao-texto" href="index.php">Cancelar</a>
        </div>
    </form>

    <?php if ($historico): ?>
        <aside class="cartao historico">
            <h2>Histórico</h2>
            <ol>
                <?php foreach ($historico as $h): ?>
                    <li>
                        <span class="historico-data"><?= e(date('d/m/Y H:i', strtotime($h['alterado_em']))) ?></span>
                        <?php if ($h['status_anterior'] === null): ?>
                            Cadastrada como <strong><?= e(STATUS[$h['status_novo']] ?? $h['status_novo']) ?></strong>
                        <?php else: ?>
                            <?= e(STATUS[$h['status_anterior']] ?? $h['status_anterior']) ?> →
                            <strong><?= e(STATUS[$h['status_novo']] ?? $h['status_novo']) ?></strong>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ol>
        </aside>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/rodape.php'; ?>
