<?php

declare(strict_types=1);

/**
 * Funções de apoio usadas em todas as páginas: sessão, segurança e formatação.
 */

// ---------------------------------------------------------------
// Sessão
// ---------------------------------------------------------------

if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_httponly' => true,  // JavaScript não consegue ler o cookie da sessão
        'cookie_samesite' => 'Lax', // o cookie não vai junto em formulários de outros sites
        'use_strict_mode' => true,  // rejeita IDs de sessão inventados
    ]);
}

// ---------------------------------------------------------------
// Status possíveis de uma candidatura (a "lista branca")
// ---------------------------------------------------------------

const STATUS = [
    'enviada' => 'Enviada',
    'teste' => 'Teste online',
    'entrevista' => 'Entrevista',
    'aprovado' => 'Aprovado',
    'recusado' => 'Recusado',
];

/** Status que ainda esperam resposta da empresa. */
const STATUS_EM_ANDAMENTO = ['enviada', 'teste', 'entrevista'];

/** Depois de quantos dias sem novidade uma candidatura é marcada como "parada". */
const DIAS_PARA_ALERTA = 14;

// ---------------------------------------------------------------
// Segurança
// ---------------------------------------------------------------

/**
 * Escapa texto antes de colocar no HTML (proteção contra XSS).
 * Use SEMPRE que um dado do usuário ou do banco for para a página.
 */
function e(mixed $valor): string
{
    return htmlspecialchars((string) ($valor ?? ''), ENT_QUOTES, 'UTF-8');
}

/** Token CSRF da sessão: prova que um formulário veio do próprio site. */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf'];
}

/** Campo escondido com o token, para colocar dentro de todo <form method="post">. */
function csrf_campo(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

/** Interrompe a requisição se não for POST ou se o token não bater. */
function exigir_post_com_csrf(): void
{
    $tokenEnviado = (string) ($_POST['csrf'] ?? '');

    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !hash_equals(csrf_token(), $tokenEnviado)) {
        http_response_code(400);
        exit('Requisição inválida. Volte e tente de novo.');
    }
}

// ---------------------------------------------------------------
// Navegação e mensagens
// ---------------------------------------------------------------

function redirecionar(string $url): never
{
    header("Location: {$url}");
    exit;
}

/** Guarda uma mensagem para mostrar na próxima página (ex.: "Candidatura salva!"). */
function flash(string $tipo, string $mensagem): void
{
    $_SESSION['flash'] = ['tipo' => $tipo, 'mensagem' => $mensagem];
}

/** Pega a mensagem guardada e apaga, para aparecer uma vez só. */
function pegar_flash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);

    return $flash;
}

// ---------------------------------------------------------------
// Formatação
// ---------------------------------------------------------------

function data_br(?string $data): string
{
    return $data ? date('d/m/Y', strtotime($data)) : '—';
}

function dinheiro_br(mixed $valor): string
{
    return $valor === null ? '—' : 'R$ ' . number_format((float) $valor, 2, ',', '.');
}

function dias_desde(string $dataHora): int
{
    $inicio = new DateTimeImmutable(substr($dataHora, 0, 10));
    $hoje = new DateTimeImmutable('today');

    return (int) $inicio->diff($hoje)->days;
}
