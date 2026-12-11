<?php

declare(strict_types=1);

/**
 * Autenticação: cadastro, login, logout e proteção das páginas.
 */

/** Dados do usuário logado, ou null se ninguém estiver logado. */
function usuario_logado(): ?array
{
    return $_SESSION['usuario'] ?? null;
}

/** Coloque no topo das páginas que exigem login. */
function exigir_login(): array
{
    $usuario = usuario_logado();

    if ($usuario === null) {
        flash('info', 'Entre na sua conta para continuar.');
        redirecionar('login.php');
    }

    return $usuario;
}

/**
 * Cria uma conta nova.
 *
 * @return string[] lista de erros (vazia se deu tudo certo)
 */
function cadastrar_usuario(PDO $conn, string $nome, string $email, string $senha): array
{
    $erros = [];
    $nome = trim($nome);
    $email = mb_strtolower(trim($email));

    if (mb_strlen($nome) < 2 || mb_strlen($nome) > 100) {
        $erros[] = 'Informe seu nome (2 a 100 caracteres).';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erros[] = 'Informe um e-mail válido.';
    }

    if (mb_strlen($senha) < 8) {
        $erros[] = 'A senha precisa ter pelo menos 8 caracteres.';
    }

    if ($erros !== []) {
        return $erros;
    }

    $busca = $conn->prepare('SELECT 1 FROM usuarios WHERE email = :email');
    $busca->execute(['email' => $email]);

    if ($busca->fetchColumn()) {
        return ['Já existe uma conta com esse e-mail.'];
    }

    // password_hash gera um hash seguro (bcrypt) com "sal" aleatório.
    // A senha em si nunca é salva.
    $conn->prepare('INSERT INTO usuarios (nome, email, senha_hash) VALUES (:nome, :email, :hash)')
        ->execute(['nome' => $nome, 'email' => $email, 'hash' => password_hash($senha, PASSWORD_DEFAULT)]);

    entrar_na_sessao((int) $conn->lastInsertId(), $nome);

    return [];
}

/** Tenta fazer login. Retorna true se o e-mail e a senha estiverem certos. */
function fazer_login(PDO $conn, string $email, string $senha): bool
{
    $busca = $conn->prepare('SELECT id, nome, senha_hash FROM usuarios WHERE email = :email');
    $busca->execute(['email' => mb_strtolower(trim($email))]);
    $usuario = $busca->fetch();

    // password_verify compara a senha digitada com o hash salvo
    if (!$usuario || !password_verify($senha, $usuario['senha_hash'])) {
        return false;
    }

    entrar_na_sessao((int) $usuario['id'], $usuario['nome']);

    return true;
}

function entrar_na_sessao(int $id, string $nome): void
{
    // Gera um novo ID de sessão no login (evita "session fixation")
    session_regenerate_id(true);
    $_SESSION['usuario'] = ['id' => $id, 'nome' => $nome];
}

function sair(): void
{
    $_SESSION = [];
    session_destroy();
}
