<?php

// Garante que todo o PHP use o fuso horário de Brasília,
// independente da configuração do servidor (cPanel, Docker, etc.).
date_default_timezone_set('America/Sao_Paulo');

// Carrega identidade e credenciais do tema ativo.
// Em dev: src/theme é symlink para themes/<cliente>/ — sem credenciais de banco.
// Em produção: public_html/theme/identity.php gerado pelo deploy.sh com todas as vars.
$_theme_cfg = __DIR__ . '/../theme/identity.php';
if (file_exists($_theme_cfg)) {
    require_once $_theme_cfg;
}
unset($_theme_cfg);

function db(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        // Prioridade: constantes do identity.php → env vars (Docker local) → padrão
        $host    = defined('_DB_HOST')    ? _DB_HOST    : (getenv('DB_HOST')    ?: 'localhost');
        $name    = defined('_DB_NAME')    ? _DB_NAME    : (getenv('DB_NAME')    ?: 'pontoarabe');
        $user    = defined('_DB_USER')    ? _DB_USER    : (getenv('DB_USER')    ?: 'pontoarabe');
        $pass    = defined('_DB_PASS')    ? _DB_PASS    : (getenv('DB_PASS')    ?: '');
        $charset = defined('_DB_CHARSET') ? _DB_CHARSET : (getenv('DB_CHARSET') ?: 'utf8mb4');

        $dsn = "mysql:host={$host};dbname={$name};charset={$charset}";

        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);

        // Garante que a sessão MySQL também use o fuso de Brasília.
        // Afeta NOW(), CURRENT_TIMESTAMP() e DEFAULT CURRENT_TIMESTAMP em inserções.
        $pdo->exec("SET time_zone = '-03:00'");
    }

    return $pdo;
}
