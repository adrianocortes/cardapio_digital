<?php

/**
 * migrate.php — Aplica migrations pendentes no banco de dados.
 *
 * Uso local (dentro do container):
 *   php /var/www/pontoarabe/db/migrate.php
 *
 * Uso em produção (cPanel via SSH):
 *   php db/migrate.php
 *
 * O script lê todos os arquivos .sql em db/migrations/, verifica quais
 * já foram aplicados (tabela _migrations), e executa apenas os novos.
 */

// ── Configuração ────────────────────────────────────────────────────────────

$host    = getenv('DB_HOST') ?: 'localhost';
$name    = getenv('DB_NAME') ?: 'pontoarabe';
$user    = getenv('DB_USER') ?: 'pontoarabe';
$pass    = getenv('DB_PASS') ?: '';
$dir     = __DIR__ . '/migrations';

// ── Conexão ─────────────────────────────────────────────────────────────────

try {
    $pdo = new PDO(
        "mysql:host={$host};dbname={$name};charset=utf8mb4",
        $user,
        $pass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (PDOException $e) {
    echo "[ERRO] Não foi possível conectar ao banco: " . $e->getMessage() . PHP_EOL;
    exit(1);
}

// ── Tabela de controle ───────────────────────────────────────────────────────

$pdo->exec("
    CREATE TABLE IF NOT EXISTS `_migrations` (
        `arquivo`    VARCHAR(255) NOT NULL,
        `aplicado_em` DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`arquivo`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
");

// ── Migrations já aplicadas ──────────────────────────────────────────────────

$aplicadas = $pdo->query("SELECT arquivo FROM `_migrations`")
               ->fetchAll(PDO::FETCH_COLUMN);
$aplicadas = array_flip($aplicadas);

// ── Arquivos disponíveis ─────────────────────────────────────────────────────

$arquivos = glob($dir . '/*.sql');
sort($arquivos);

if (empty($arquivos)) {
    echo "Nenhum arquivo .sql encontrado em {$dir}" . PHP_EOL;
    exit(0);
}

// ── Aplicar pendentes ────────────────────────────────────────────────────────

$pendentes = 0;
foreach ($arquivos as $caminho) {
    $nome = basename($caminho);

    if (isset($aplicadas[$nome])) {
        echo "  [ok]  {$nome}" . PHP_EOL;
        continue;
    }

    echo "  [run] {$nome} ... ";

    try {
        $sql = file_get_contents($caminho);
        $pdo->exec($sql);

        $ins = $pdo->prepare("INSERT INTO `_migrations` (arquivo) VALUES (?)");
        $ins->execute([$nome]);

        echo "aplicado." . PHP_EOL;
        $pendentes++;
    } catch (PDOException $e) {
        echo PHP_EOL . "[ERRO] Falha em {$nome}: " . $e->getMessage() . PHP_EOL;
        exit(1);
    }
}

// ── Resumo ───────────────────────────────────────────────────────────────────

echo PHP_EOL;
if ($pendentes === 0) {
    echo "Banco já está atualizado. Nenhuma migration pendente." . PHP_EOL;
} else {
    echo "{$pendentes} migration(s) aplicada(s) com sucesso." . PHP_EOL;
}
