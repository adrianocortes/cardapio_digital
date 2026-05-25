<?php

require_once __DIR__ . '/db.php';

function sessao_iniciar(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

function usuario_logado(): array|null
{
    sessao_iniciar();
    return $_SESSION['usuario'] ?? null;
}

function esta_logado(): bool
{
    return usuario_logado() !== null;
}

function requer_login(): void
{
    if (!esta_logado()) {
        redirecionar('/login');
    }
}

function requer_perfil(string $perfil): void
{
    requer_login();

    $usuario = usuario_logado();
    if ($usuario['perfil'] !== $perfil && $usuario['perfil'] !== 'administrador') {
        http_response_code(403);
        require __DIR__ . '/../templates/403.php';
        exit;
    }
}

function fazer_login(string $loginUsuario, string $senha): bool
{
    $stmt = db()->prepare(
        'SELECT id, nome, usuario, senha_hash, perfil, status FROM usuarios WHERE usuario = ? LIMIT 1'
    );
    $stmt->execute([$loginUsuario]);
    $usuario = $stmt->fetch();

    if (!$usuario) {
        return false;
    }

    if ($usuario['status'] === 'inativo') {
        return false;
    }

    if (!password_verify($senha, $usuario['senha_hash'])) {
        return false;
    }

    sessao_iniciar();
    session_regenerate_id(true);

    $_SESSION['usuario'] = [
        'id'      => $usuario['id'],
        'nome'    => $usuario['nome'],
        'usuario' => $usuario['usuario'],
        'perfil'  => $usuario['perfil'],
    ];

    return true;
}

function fazer_logout(): void
{
    sessao_iniciar();
    $_SESSION = [];
    session_destroy();
}

function url_pos_login(string $perfil): string
{
    return $perfil === 'administrador' ? '/admin/usuarios' : '/painel';
}
