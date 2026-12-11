<?php

declare(strict_types=1);

/**
 * Funções do CRUD de candidaturas (evolução do funcoes_crud.php original).
 *
 * REGRA DE SEGURANÇA: toda consulta filtra por usuario_id. Assim, mesmo que
 * alguém troque o id na URL (editar.php?id=5), só consegue ver e alterar as
 * PRÓPRIAS candidaturas. Esse tipo de falha se chama IDOR e é muito comum.
 */

/**
 * Lista as candidaturas do usuário, com busca e filtro por status.
 */
function listar_candidaturas(PDO $conn, int $usuarioId, string $busca = '', string $status = ''): array
{
    $sql = 'SELECT * FROM candidaturas WHERE usuario_id = :usuario';
    $parametros = ['usuario' => $usuarioId];

    if ($busca !== '') {
        $sql .= ' AND (empresa LIKE :busca1 OR vaga LIKE :busca2)';
        $parametros['busca1'] = $parametros['busca2'] = '%' . $busca . '%';
    }

    if (isset(STATUS[$status])) {
        $sql .= ' AND status = :status';
        $parametros['status'] = $status;
    }

    // Em andamento primeiro; dentro de cada grupo, as mais recentes no topo
    $sql .= " ORDER BY FIELD(status, 'entrevista', 'teste', 'enviada', 'aprovado', 'recusado'), data_candidatura DESC";

    $consulta = $conn->prepare($sql);
    $consulta->execute($parametros);

    return $consulta->fetchAll();
}

/** Uma candidatura do usuário, ou null se não existir (ou for de outra pessoa). */
function buscar_candidatura(PDO $conn, int $usuarioId, int $id): ?array
{
    $consulta = $conn->prepare('SELECT * FROM candidaturas WHERE id = :id AND usuario_id = :usuario');
    $consulta->execute(['id' => $id, 'usuario' => $usuarioId]);

    return $consulta->fetch() ?: null;
}

/**
 * Valida e limpa os dados vindos do formulário.
 *
 * @return array{0: array<string, mixed>, 1: string[]} [dados limpos, erros]
 */
function validar_candidatura(array $entrada): array
{
    $erros = [];

    $dados = [
        'empresa' => trim((string) ($entrada['empresa'] ?? '')),
        'vaga' => trim((string) ($entrada['vaga'] ?? '')),
        'link' => trim((string) ($entrada['link'] ?? '')),
        'status' => (string) ($entrada['status'] ?? 'enviada'),
        'data_candidatura' => (string) ($entrada['data_candidatura'] ?? ''),
        'bolsa' => trim((string) ($entrada['bolsa'] ?? '')),
        'observacoes' => trim((string) ($entrada['observacoes'] ?? '')),
    ];

    if ($dados['empresa'] === '' || mb_strlen($dados['empresa']) > 150) {
        $erros['empresa'] = 'Informe a empresa (até 150 caracteres).';
    }

    if ($dados['vaga'] === '' || mb_strlen($dados['vaga']) > 150) {
        $erros['vaga'] = 'Informe a vaga (até 150 caracteres).';
    }

    // Link opcional, mas se vier precisa ser http(s). Isso também bloqueia
    // links "javascript:...", que executariam código ao serem clicados.
    if ($dados['link'] !== '') {
        $esquema = parse_url($dados['link'], PHP_URL_SCHEME);
        if (!filter_var($dados['link'], FILTER_VALIDATE_URL) || !in_array($esquema, ['http', 'https'], true)) {
            $erros['link'] = 'O link precisa começar com http:// ou https://';
        }
    }

    if (!isset(STATUS[$dados['status']])) {
        $erros['status'] = 'Status inválido.';
    }

    $data = DateTimeImmutable::createFromFormat('!Y-m-d', $dados['data_candidatura']);
    if (!$data || $data->format('Y-m-d') !== $dados['data_candidatura']) {
        $erros['data_candidatura'] = 'Informe uma data válida.';
    } elseif ($data > new DateTimeImmutable('today')) {
        $erros['data_candidatura'] = 'A data da candidatura não pode estar no futuro.';
    }

    if ($dados['bolsa'] !== '') {
        // Aceita "1.500,00", "1500,50" ou "1500.50"
        $normalizado = str_contains($dados['bolsa'], ',')
            ? str_replace(['.', ','], ['', '.'], $dados['bolsa'])
            : $dados['bolsa'];

        if (!is_numeric($normalizado) || (float) $normalizado < 0) {
            $erros['bolsa'] = 'Informe um valor válido, ex.: 1500,00';
        } else {
            $dados['bolsa'] = $normalizado;
        }
    }

    // Campos opcionais vazios viram NULL no banco
    foreach (['link', 'bolsa', 'observacoes'] as $campo) {
        if ($dados[$campo] === '') {
            $dados[$campo] = null;
        }
    }

    return [$dados, $erros];
}

function criar_candidatura(PDO $conn, int $usuarioId, array $dados): int
{
    $conn->beginTransaction();

    $conn->prepare(<<<SQL
        INSERT INTO candidaturas (usuario_id, empresa, vaga, link, status, data_candidatura, bolsa, observacoes)
        VALUES (:usuario, :empresa, :vaga, :link, :status, :data_candidatura, :bolsa, :observacoes)
    SQL)->execute(['usuario' => $usuarioId] + $dados);

    $id = (int) $conn->lastInsertId();
    registrar_historico($conn, $id, null, $dados['status']);

    $conn->commit();

    return $id;
}

function atualizar_candidatura(PDO $conn, int $usuarioId, int $id, array $dados): void
{
    $atual = buscar_candidatura($conn, $usuarioId, $id);
    if ($atual === null) {
        return;
    }

    $conn->beginTransaction();

    $conn->prepare(<<<SQL
        UPDATE candidaturas
        SET empresa = :empresa, vaga = :vaga, link = :link, status = :status,
            data_candidatura = :data_candidatura, bolsa = :bolsa, observacoes = :observacoes
        WHERE id = :id AND usuario_id = :usuario
    SQL)->execute(['id' => $id, 'usuario' => $usuarioId] + $dados);

    if ($atual['status'] !== $dados['status']) {
        registrar_historico($conn, $id, $atual['status'], $dados['status']);
    }

    $conn->commit();
}

/** Muda só o status (usado no seletor rápido do painel). */
function mudar_status(PDO $conn, int $usuarioId, int $id, string $novoStatus): bool
{
    $atual = buscar_candidatura($conn, $usuarioId, $id);

    if ($atual === null || !isset(STATUS[$novoStatus])) {
        return false;
    }

    if ($atual['status'] === $novoStatus) {
        return true;
    }

    $conn->beginTransaction();
    $conn->prepare('UPDATE candidaturas SET status = :status WHERE id = :id AND usuario_id = :usuario')
        ->execute(['status' => $novoStatus, 'id' => $id, 'usuario' => $usuarioId]);
    registrar_historico($conn, $id, $atual['status'], $novoStatus);
    $conn->commit();

    return true;
}

function excluir_candidatura(PDO $conn, int $usuarioId, int $id): bool
{
    $apagar = $conn->prepare('DELETE FROM candidaturas WHERE id = :id AND usuario_id = :usuario');
    $apagar->execute(['id' => $id, 'usuario' => $usuarioId]);

    return $apagar->rowCount() > 0;
}

function registrar_historico(PDO $conn, int $candidaturaId, ?string $anterior, string $novo): void
{
    $conn->prepare(<<<SQL
        INSERT INTO historico_status (candidatura_id, status_anterior, status_novo)
        VALUES (:candidatura, :anterior, :novo)
    SQL)->execute(['candidatura' => $candidaturaId, 'anterior' => $anterior, 'novo' => $novo]);
}

function historico_da_candidatura(PDO $conn, int $usuarioId, int $id): array
{
    // O JOIN com candidaturas garante que o histórico é do próprio usuário
    $consulta = $conn->prepare(<<<SQL
        SELECT h.status_anterior, h.status_novo, h.alterado_em
        FROM historico_status h
        JOIN candidaturas c ON c.id = h.candidatura_id
        WHERE h.candidatura_id = :id AND c.usuario_id = :usuario
        ORDER BY h.alterado_em DESC, h.id DESC
    SQL);
    $consulta->execute(['id' => $id, 'usuario' => $usuarioId]);

    return $consulta->fetchAll();
}

/**
 * Números do painel: total, quantidade por status, taxa de resposta e paradas.
 */
function resumo_candidaturas(PDO $conn, int $usuarioId): array
{
    $consulta = $conn->prepare(<<<SQL
        SELECT status, COUNT(*) AS quantidade
        FROM candidaturas
        WHERE usuario_id = :usuario
        GROUP BY status
    SQL);
    $consulta->execute(['usuario' => $usuarioId]);

    // Começa com todos os status zerados, depois preenche com o que veio do banco
    $porStatus = array_fill_keys(array_keys(STATUS), 0);
    foreach ($consulta->fetchAll() as $linha) {
        $porStatus[$linha['status']] = (int) $linha['quantidade'];
    }

    $total = array_sum($porStatus);
    // "Resposta" = qualquer retorno da empresa (saiu de "enviada")
    $comResposta = $total - $porStatus['enviada'];

    $paradas = $conn->prepare(<<<SQL
        SELECT COUNT(*) FROM candidaturas
        WHERE usuario_id = :usuario
          AND status IN ('enviada', 'teste', 'entrevista')
          AND atualizado_em < NOW() - INTERVAL :dias DAY
    SQL);
    $paradas->execute(['usuario' => $usuarioId, 'dias' => DIAS_PARA_ALERTA]);

    return [
        'total' => $total,
        'por_status' => $porStatus,
        'taxa_resposta' => $total > 0 ? (int) round($comResposta / $total * 100) : 0,
        'paradas' => (int) $paradas->fetchColumn(),
    ];
}
