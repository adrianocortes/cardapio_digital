<?php

function redirecionar(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function s(string $valor): string
{
    return htmlspecialchars($valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function formatar_moeda(float $valor): string
{
    return 'R$ ' . number_format($valor, 2, ',', '.');
}

function post(string $chave, string $padrao = ''): string
{
    return trim($_POST[$chave] ?? $padrao);
}

function get(string $chave, string $padrao = ''): string
{
    return trim($_GET[$chave] ?? $padrao);
}

function csrf_token(): string
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_verificar(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(403);
        exit('Requisição inválida.');
    }
}

function campo_csrf(): string
{
    return '<input type="hidden" name="csrf_token" value="' . s(csrf_token()) . '">';
}

/**
 * Processa o upload de imagem de produto.
 * Retorna o nome do arquivo gerado ou null se nenhum arquivo foi enviado.
 *
 * @throws RuntimeException em caso de arquivo inválido
 */
function upload_imagem_produto(string $campo, ?string $arquivo_atual = null): ?string
{
    if (!isset($_FILES[$campo]) || $_FILES[$campo]['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    $arquivo = $_FILES[$campo];

    if ($arquivo['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Erro no envio do arquivo. Tente novamente.');
    }

    $limite = 2 * 1024 * 1024; // 2 MB
    if ($arquivo['size'] > $limite) {
        throw new RuntimeException('A imagem deve ter no máximo 2 MB.');
    }

    $finfo    = new finfo(FILEINFO_MIME_TYPE);
    $mime     = $finfo->file($arquivo['tmp_name']);
    $mimes_ok = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif',
    ];

    if (!array_key_exists($mime, $mimes_ok)) {
        throw new RuntimeException('Formato inválido. Envie uma imagem JPG, PNG, WebP ou GIF.');
    }

    $extensao = $mimes_ok[$mime];
    $nome     = uniqid('p_', true) . '.' . $extensao;
    $destino  = __DIR__ . '/../assets/images/produtos/' . $nome;

    if (!move_uploaded_file($arquivo['tmp_name'], $destino)) {
        throw new RuntimeException('Não foi possível salvar a imagem. Verifique as permissões da pasta.');
    }

    if ($arquivo_atual !== null) {
        $caminho_antigo = __DIR__ . '/../assets/images/produtos/' . $arquivo_atual;
        if (file_exists($caminho_antigo)) {
            unlink($caminho_antigo);
        }
    }

    return $nome;
}

/**
 * Remove a imagem de um produto do disco.
 */
function remover_imagem_produto(?string $arquivo): void
{
    if ($arquivo === null) return;
    $caminho = __DIR__ . '/../assets/images/produtos/' . $arquivo;
    if (file_exists($caminho)) {
        unlink($caminho);
    }
}

/**
 * Retorna a URL pública da imagem de um produto.
 * Se não houver imagem, retorna o placeholder.
 */
function url_imagem_produto(?string $arquivo): string
{
    if ($arquivo && file_exists(__DIR__ . '/../assets/images/produtos/' . $arquivo)) {
        return '/assets/images/produtos/' . $arquivo;
    }
    return '/assets/images/produto-placeholder.svg';
}
