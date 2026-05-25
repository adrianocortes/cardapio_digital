# SPEC-003 — Sprint 2: Cadastro de Produtos e Vitrine do Cardápio

- **Status:** Pronto para implementação
- **Data:** 2026-05-17
- **Depende de:** SPEC-001 (estrutura), SPEC-002 (frontend), PRD-003
- **Entregável:** CRUD de produtos com upload de imagem + vitrine pública mobile-first com controles de carrinho (UI pronta, lógica JS na Sprint 3)

---

## Pré-requisitos

- Sprint 1 implementada e funcional (login, sessão, CRUD de usuários)
- Container Docker rodando (`docker compose up` em `infra/`)
- Variáveis de ambiente presentes (`infra/.env`)

---

## 1. Banco de Dados

### Criar `db/migrations/003_create_produtos.sql`

```sql
-- Migration 003: Criação da tabela de produtos
-- Sprint 2 — Cadastro de Produtos
-- Data: 2026-05-17

CREATE TABLE IF NOT EXISTS `produtos` (
  `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nome`           VARCHAR(100) NOT NULL,
  `descricao`      VARCHAR(300) NULL,
  `categoria`      ENUM('comidas','bebidas') NOT NULL,
  `preco`          DECIMAL(8,2) NOT NULL,
  `imagem_arquivo` VARCHAR(255) NULL,
  `status`         ENUM('ativo','inativo') NOT NULL DEFAULT 'ativo',
  `criado_em`      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `atualizado_em`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### Aplicar a migration

```bash
# Dentro do container pontoarabe-app:
php /var/www/pontoarabe/db/migrate.php
```

Saída esperada:
```
  [ok]  001_create_usuarios.sql
  [ok]  002_seed_admin_user.sql
  [run] 003_create_produtos.sql ... aplicado.
```

---

## 2. Estrutura de Arquivos

```
db/migrations/
  003_create_produtos.sql          ← CRIAR

src/
  index.php                        ← MODIFICAR (vitrine real)
  .htaccess                        ← MODIFICAR (adicionar rotas)
  templates/
    header.php                     ← MODIFICAR (link Produtos na nav)
  includes/
    helpers.php                    ← MODIFICAR (adicionar upload_imagem_produto())
  admin/
    produtos/                      ← CRIAR (pasta nova)
      index.php                    ← CRIAR
      novo.php                     ← CRIAR
      editar.php                   ← CRIAR
  assets/
    css/
      app.css                      ← MODIFICAR (estilos da vitrine e admin produtos)
    images/
      produtos/                    ← CRIAR (pasta vazia para imagens de produtos)
      produto-placeholder.svg      ← CRIAR
```

---

## 3. Modificações em Arquivos Existentes

### 3.1 `src/.htaccess` — Adicionar rotas de produtos

Adicionar **antes** do comentário `# Tela pública de pedidos`:

```apache
RewriteRule ^admin/produtos$           admin/produtos/index.php [L]
RewriteRule ^admin/produtos/novo$      admin/produtos/novo.php [L]
RewriteRule ^admin/produtos/editar$    admin/produtos/editar.php [QSA,L]
```

Resultado final do bloco de rotas admin:
```apache
RewriteRule ^admin/usuarios$           admin/usuarios/index.php [L]
RewriteRule ^admin/usuarios/novo$      admin/usuarios/novo.php [L]
RewriteRule ^admin/usuarios/editar$    admin/usuarios/editar.php [QSA,L]
RewriteRule ^admin/produtos$           admin/produtos/index.php [L]
RewriteRule ^admin/produtos/novo$      admin/produtos/novo.php [L]
RewriteRule ^admin/produtos/editar$    admin/produtos/editar.php [QSA,L]
RewriteRule ^painel$                   painel/index.php [L]
```

---

### 3.2 `src/templates/header.php` — Adicionar link Produtos na nav

Localizar o bloco da nav do administrador e adicionar o link:

```php
<?php if ($usuario['perfil'] === 'administrador'): ?>
  <a href="/admin/usuarios">Usuários</a>
  <a href="/admin/produtos">Produtos</a>   <!-- ADICIONAR ESTA LINHA -->
<?php endif; ?>
```

---

### 3.3 `src/includes/helpers.php` — Adicionar função de upload

Adicionar ao final do arquivo:

```php
/**
 * Processa o upload de imagem de produto.
 *
 * Recebe a chave do $_FILES, valida e move o arquivo para a pasta de imagens.
 * Retorna o nome do arquivo gerado em caso de sucesso, ou lança exceção em caso de erro.
 *
 * @param  string      $campo    Chave em $_FILES (ex: 'imagem')
 * @param  string|null $arquivo_atual  Nome do arquivo existente (para substituição)
 * @return string|null Nome do arquivo salvo, ou null se nenhum arquivo foi enviado
 * @throws RuntimeException Em caso de arquivo inválido
 */
function upload_imagem_produto(string $campo, ?string $arquivo_atual = null): ?string
{
    if (!isset($_FILES[$campo]) || $_FILES[$campo]['error'] === UPLOAD_ERR_NO_FILE) {
        return null; // Nenhum arquivo enviado — ok
    }

    $arquivo = $_FILES[$campo];

    if ($arquivo['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Erro no envio do arquivo. Tente novamente.');
    }

    $limite = 2 * 1024 * 1024; // 2 MB
    if ($arquivo['size'] > $limite) {
        throw new RuntimeException('A imagem deve ter no máximo 2 MB.');
    }

    // Validação de MIME type real (não confiar na extensão)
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

    // Apaga a imagem anterior se existia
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
```

---

### 3.4 `src/assets/css/app.css` — Adicionar estilos de produtos

Adicionar ao final do arquivo:

```css
/* ── Miniatura de produto (admin) ──────────────────────────── */

.produto-thumb {
  width:         60px;
  height:        60px;
  object-fit:    cover;
  border-radius: var(--border-radius-sm);
  background:    var(--color-accent);
  display:       block;
}

/* ── Vitrine — Cardápio público ────────────────────────────── */

.cardapio-vazio {
  text-align:  center;
  padding:     var(--spacing-xl) var(--spacing-md);
  color:       var(--color-text-muted);
}

.cardapio-secao {
  margin-bottom: var(--spacing-xl);
}

.cardapio-secao__titulo {
  font-size:      var(--font-size-lg);
  font-weight:    var(--font-weight-bold);
  color:          var(--color-primary);
  border-bottom:  2px solid var(--color-accent);
  padding-bottom: var(--spacing-xs);
  margin-bottom:  var(--spacing-md);
  text-transform: uppercase;
  letter-spacing: 0.05em;
}

.produto-item {
  display:       flex;
  gap:           var(--spacing-md);
  padding:       var(--spacing-md) 0;
  border-bottom: 1px solid var(--color-border);
}

.produto-item:last-child {
  border-bottom: none;
}

.produto-item__img {
  width:         80px;
  height:        80px;
  object-fit:    cover;
  border-radius: var(--border-radius);
  flex-shrink:   0;
  background:    var(--color-accent);
}

.produto-item__info {
  flex:           1;
  display:        flex;
  flex-direction: column;
  gap:            var(--spacing-xs);
  min-width:      0; /* evita overflow em flex */
}

.produto-item__cabecalho {
  display:         flex;
  justify-content: space-between;
  align-items:     flex-start;
  gap:             var(--spacing-sm);
}

.produto-item__nome {
  font-weight: var(--font-weight-bold);
  line-height: 1.3;
}

.produto-item__preco {
  color:       var(--color-primary);
  font-weight: var(--font-weight-bold);
  white-space: nowrap;
  font-size:   var(--font-size-lg);
}

.produto-item__desc {
  color:       var(--color-text-muted);
  font-size:   var(--font-size-sm);
  line-height: 1.4;
}

.produto-item__acoes {
  display:     flex;
  align-items: center;
  gap:         var(--spacing-sm);
  margin-top:  var(--spacing-xs);
  flex-wrap:   wrap;
}

/* Controle de quantidade [−] N [+] */

.qty-ctrl {
  display:     flex;
  align-items: center;
  gap:         var(--spacing-xs);
  border:      1px solid var(--color-border);
  border-radius: var(--border-radius-sm);
  overflow:    hidden;
}

.qty-btn {
  width:      32px;
  height:     32px;
  border:     none;
  background: var(--color-bg-card);
  font-size:  var(--font-size-lg);
  cursor:     pointer;
  display:    flex;
  align-items: center;
  justify-content: center;
  color:      var(--color-primary);
  font-weight: var(--font-weight-bold);
  transition: background 0.1s;
}

.qty-btn:hover {
  background: var(--color-accent);
}

.qty-valor {
  min-width:   24px;
  text-align:  center;
  font-weight: var(--font-weight-bold);
  font-size:   var(--font-size-base);
  user-select: none;
}

.btn-adicionar {
  margin-left: auto;
}
```

---

### 3.5 `src/index.php` — Vitrine real

Substituir o conteúdo completo pelo código abaixo:

```php
<?php

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

// Busca produtos ativos agrupados por categoria
$stmt = db()->query(
    "SELECT id, nome, descricao, categoria, preco, imagem_arquivo
     FROM produtos
     WHERE status = 'ativo'
     ORDER BY categoria ASC, nome ASC"
);
$todos = $stmt->fetchAll();

// Agrupa por categoria
$por_categoria = ['comidas' => [], 'bebidas' => []];
foreach ($todos as $p) {
    $por_categoria[$p['categoria']][] = $p;
}

$pageTitle = 'Cardápio';
require_once __DIR__ . '/templates/header.php';
?>

<div class="hero">
  <img src="/assets/images/logo-cartao.png" alt="<?= s(APP_NAME) ?>" class="hero__banner">
</div>

<div style="padding-top: var(--spacing-lg);">

<?php if (empty($todos)): ?>
  <div class="cardapio-vazio">
    <p style="font-size: var(--font-size-lg);">Em breve nosso cardápio!</p>
    <p style="margin-top: var(--spacing-sm);">Volte em instantes.</p>
  </div>

<?php else: ?>

  <?php
  $labels = ['comidas' => 'Comidas', 'bebidas' => 'Bebidas'];
  foreach ($por_categoria as $cat => $produtos):
    if (empty($produtos)) continue;
  ?>
  <section class="cardapio-secao">
    <h2 class="cardapio-secao__titulo"><?= s($labels[$cat]) ?></h2>

    <?php foreach ($produtos as $p): ?>
    <div class="produto-item">
      <img
        class="produto-item__img"
        src="<?= s(url_imagem_produto($p['imagem_arquivo'])) ?>"
        alt="<?= s($p['nome']) ?>"
        loading="lazy"
      >
      <div class="produto-item__info">
        <div class="produto-item__cabecalho">
          <span class="produto-item__nome"><?= s($p['nome']) ?></span>
          <span class="produto-item__preco"><?= s(formatar_moeda((float)$p['preco'])) ?></span>
        </div>

        <?php if ($p['descricao'] !== null && $p['descricao'] !== ''): ?>
          <p class="produto-item__desc"><?= s($p['descricao']) ?></p>
        <?php endif; ?>

        <div class="produto-item__acoes">
          <div class="qty-ctrl">
            <button class="qty-btn" data-acao="menos" aria-label="Diminuir quantidade">−</button>
            <span class="qty-valor" aria-live="polite">1</span>
            <button class="qty-btn" data-acao="mais" aria-label="Aumentar quantidade">+</button>
          </div>
          <button
            class="btn btn-primary btn-sm btn-adicionar"
            data-id="<?= (int)$p['id'] ?>"
            data-nome="<?= s($p['nome']) ?>"
            data-preco="<?= number_format((float)$p['preco'], 2, '.', '') ?>"
          >
            + Adicionar
          </button>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </section>
  <?php endforeach; ?>

<?php endif; ?>

</div>

<?php require_once __DIR__ . '/templates/footer.php'; ?>
```

---

## 4. Novos Arquivos

### 4.1 `src/assets/images/produto-placeholder.svg`

```svg
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 80 80" fill="none">
  <rect width="80" height="80" fill="#D6E8E4"/>
  <circle cx="40" cy="34" r="16" stroke="#7C968F" stroke-width="2.5" fill="none"/>
  <path d="M24 54 Q40 44 56 54" stroke="#7C968F" stroke-width="2.5" stroke-linecap="round" fill="none"/>
  <line x1="40" y1="50" x2="40" y2="62" stroke="#7C968F" stroke-width="2.5" stroke-linecap="round"/>
  <line x1="30" y1="62" x2="50" y2="62" stroke="#7C968F" stroke-width="2.5" stroke-linecap="round"/>
</svg>
```

Salvar em: `src/assets/images/produto-placeholder.svg`

---

### 4.2 `src/admin/produtos/index.php`

```php
<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';

requer_perfil('administrador');

$produtos = db()->query(
    'SELECT id, nome, categoria, preco, imagem_arquivo, status
     FROM produtos
     ORDER BY categoria ASC, nome ASC'
)->fetchAll();

$pageTitle = 'Produtos';
require_once __DIR__ . '/../../templates/header.php';
?>

<div class="page-header">
  <h1>Produtos</h1>
  <a href="/admin/produtos/novo" class="btn btn-primary">+ Novo produto</a>
</div>

<div class="table-wrapper">
  <table class="table">
    <thead>
      <tr>
        <th>Imagem</th>
        <th>Nome</th>
        <th>Categoria</th>
        <th>Preço</th>
        <th>Status</th>
        <th>Ações</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($produtos as $p): ?>
      <tr>
        <td>
          <img
            class="produto-thumb"
            src="<?= s(url_imagem_produto($p['imagem_arquivo'])) ?>"
            alt="<?= s($p['nome']) ?>"
          >
        </td>
        <td><?= s($p['nome']) ?></td>
        <td><?= $p['categoria'] === 'comidas' ? 'Comidas' : 'Bebidas' ?></td>
        <td><?= s(formatar_moeda((float)$p['preco'])) ?></td>
        <td>
          <span class="badge badge-<?= s($p['status']) ?>">
            <?= $p['status'] === 'ativo' ? 'Ativo' : 'Inativo' ?>
          </span>
        </td>
        <td>
          <a href="/admin/produtos/editar?id=<?= (int)$p['id'] ?>" class="btn btn-secondary btn-sm">Editar</a>

          <form method="post" action="/admin/produtos/editar?id=<?= (int)$p['id'] ?>" style="display:inline;">
            <?= campo_csrf() ?>
            <input type="hidden" name="acao" value="toggle_status">
            <button
              type="submit"
              class="btn btn-sm <?= $p['status'] === 'ativo' ? 'btn-danger' : 'btn-secondary' ?>"
              onclick="return confirm('<?= $p['status'] === 'ativo' ? 'Desativar este produto?' : 'Ativar este produto?' ?>')"
            >
              <?= $p['status'] === 'ativo' ? 'Desativar' : 'Ativar' ?>
            </button>
          </form>
        </td>
      </tr>
      <?php endforeach; ?>

      <?php if (empty($produtos)): ?>
      <tr>
        <td colspan="6" style="text-align:center; color: var(--color-text-muted); padding: var(--spacing-xl);">
          Nenhum produto cadastrado ainda.
        </td>
      </tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<?php require_once __DIR__ . '/../../templates/footer.php'; ?>
```

---

### 4.3 `src/admin/produtos/novo.php`

```php
<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';

requer_perfil('administrador');

$erros = [];
$dados = [
    'nome'      => '',
    'descricao' => '',
    'categoria' => 'comidas',
    'preco'     => '',
    'status'    => 'ativo',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();

    $dados['nome']      = post('nome');
    $dados['descricao'] = post('descricao');
    $dados['categoria'] = post('categoria');
    $dados['preco']     = post('preco');
    $dados['status']    = post('status');

    // Validações
    if ($dados['nome'] === '') {
        $erros[] = 'O nome é obrigatório.';
    } elseif (mb_strlen($dados['nome']) > 100) {
        $erros[] = 'O nome deve ter no máximo 100 caracteres.';
    }

    if (mb_strlen($dados['descricao']) > 300) {
        $erros[] = 'A descrição deve ter no máximo 300 caracteres.';
    }

    if (!in_array($dados['categoria'], ['comidas', 'bebidas'], true)) {
        $erros[] = 'Categoria inválida.';
    }

    $preco_float = filter_var(str_replace(',', '.', $dados['preco']), FILTER_VALIDATE_FLOAT);
    if ($preco_float === false || $preco_float <= 0) {
        $erros[] = 'O preço deve ser um valor maior que zero (ex: 5.00 ou 5,00).';
    }

    if (!in_array($dados['status'], ['ativo', 'inativo'], true)) {
        $erros[] = 'Status inválido.';
    }

    // Upload de imagem (opcional)
    $imagem_arquivo = null;
    if (empty($erros)) {
        try {
            $imagem_arquivo = upload_imagem_produto('imagem');
        } catch (RuntimeException $e) {
            $erros[] = $e->getMessage();
        }
    }

    // Salva no banco
    if (empty($erros)) {
        $stmt = db()->prepare(
            'INSERT INTO produtos (nome, descricao, categoria, preco, imagem_arquivo, status)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $dados['nome'],
            $dados['descricao'] !== '' ? $dados['descricao'] : null,
            $dados['categoria'],
            $preco_float,
            $imagem_arquivo,
            $dados['status'],
        ]);
        redirecionar('/admin/produtos');
    }
}

$pageTitle = 'Novo Produto';
require_once __DIR__ . '/../../templates/header.php';
?>

<div class="page-header">
  <h1>Novo Produto</h1>
  <a href="/admin/produtos" class="btn btn-secondary">← Voltar</a>
</div>

<?php if ($erros): ?>
  <div class="alert alert-danger">
    <?php foreach ($erros as $e): ?>
      <div><?= s($e) ?></div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<div class="card">
  <form method="post" action="/admin/produtos/novo" enctype="multipart/form-data" novalidate>
    <?= campo_csrf() ?>

    <div class="form-group">
      <label class="form-label" for="nome">Nome</label>
      <input class="form-input" type="text" id="nome" name="nome"
             value="<?= s($dados['nome']) ?>" maxlength="100" required autofocus>
    </div>

    <div class="form-group">
      <label class="form-label" for="descricao">Descrição <span style="font-weight:normal; color:var(--color-text-muted)">(opcional)</span></label>
      <textarea class="form-input" id="descricao" name="descricao"
                maxlength="300" rows="2"
                style="resize:vertical"><?= s($dados['descricao']) ?></textarea>
      <p class="form-hint">Máximo 300 caracteres. Exibida abaixo do nome no cardápio.</p>
    </div>

    <div class="form-group">
      <label class="form-label" for="categoria">Categoria</label>
      <select class="form-select" id="categoria" name="categoria">
        <option value="comidas" <?= $dados['categoria'] === 'comidas' ? 'selected' : '' ?>>Comidas</option>
        <option value="bebidas" <?= $dados['categoria'] === 'bebidas' ? 'selected' : '' ?>>Bebidas</option>
      </select>
    </div>

    <div class="form-group">
      <label class="form-label" for="preco">Preço (R$)</label>
      <input class="form-input" type="text" id="preco" name="preco"
             value="<?= s($dados['preco']) ?>" placeholder="Ex: 5.00"
             inputmode="decimal" required>
      <p class="form-hint">Use ponto ou vírgula como separador decimal.</p>
    </div>

    <div class="form-group">
      <label class="form-label" for="imagem">Imagem <span style="font-weight:normal; color:var(--color-text-muted)">(opcional)</span></label>
      <input class="form-input" type="file" id="imagem" name="imagem"
             accept="image/jpeg,image/png,image/webp,image/gif">
      <p class="form-hint">JPG, PNG, WebP ou GIF. Máximo 2 MB.</p>
    </div>

    <div class="form-group">
      <label class="form-label" for="status">Status</label>
      <select class="form-select" id="status" name="status">
        <option value="ativo"   <?= $dados['status'] === 'ativo'   ? 'selected' : '' ?>>Ativo</option>
        <option value="inativo" <?= $dados['status'] === 'inativo' ? 'selected' : '' ?>>Inativo</option>
      </select>
    </div>

    <div class="form-actions">
      <button type="submit" class="btn btn-primary">Criar produto</button>
      <a href="/admin/produtos" class="btn btn-secondary">Cancelar</a>
    </div>
  </form>
</div>

<?php require_once __DIR__ . '/../../templates/footer.php'; ?>
```

---

### 4.4 `src/admin/produtos/editar.php`

```php
<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';

requer_perfil('administrador');

$id = (int)get('id');
if ($id <= 0) redirecionar('/admin/produtos');

$stmt = db()->prepare('SELECT * FROM produtos WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$produto = $stmt->fetch();
if (!$produto) redirecionar('/admin/produtos');

$erros   = [];
$sucesso = false;

// ── Ação: toggle de status (POST vindo da listagem) ──────────

if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('acao') === 'toggle_status') {
    csrf_verificar();
    $novo = $produto['status'] === 'ativo' ? 'inativo' : 'ativo';
    db()->prepare('UPDATE produtos SET status = ? WHERE id = ?')->execute([$novo, $id]);
    redirecionar('/admin/produtos');
}

// ── Ação: salvar edição ──────────────────────────────────────

$dados = [
    'nome'      => $produto['nome'],
    'descricao' => $produto['descricao'] ?? '',
    'categoria' => $produto['categoria'],
    'preco'     => number_format((float)$produto['preco'], 2, '.', ''),
    'status'    => $produto['status'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();

    $dados['nome']      = post('nome');
    $dados['descricao'] = post('descricao');
    $dados['categoria'] = post('categoria');
    $dados['preco']     = post('preco');
    $dados['status']    = post('status');
    $remover_imagem     = isset($_POST['remover_imagem']);

    // Validações
    if ($dados['nome'] === '') {
        $erros[] = 'O nome é obrigatório.';
    } elseif (mb_strlen($dados['nome']) > 100) {
        $erros[] = 'O nome deve ter no máximo 100 caracteres.';
    }

    if (mb_strlen($dados['descricao']) > 300) {
        $erros[] = 'A descrição deve ter no máximo 300 caracteres.';
    }

    if (!in_array($dados['categoria'], ['comidas', 'bebidas'], true)) {
        $erros[] = 'Categoria inválida.';
    }

    $preco_float = filter_var(str_replace(',', '.', $dados['preco']), FILTER_VALIDATE_FLOAT);
    if ($preco_float === false || $preco_float <= 0) {
        $erros[] = 'O preço deve ser um valor maior que zero.';
    }

    if (!in_array($dados['status'], ['ativo', 'inativo'], true)) {
        $erros[] = 'Status inválido.';
    }

    // Processamento de imagem
    $imagem_nova   = null;
    $imagem_final  = $produto['imagem_arquivo']; // mantém a atual por padrão

    if (empty($erros)) {
        if ($remover_imagem) {
            // Admin quer remover a imagem atual
            remover_imagem_produto($produto['imagem_arquivo']);
            $imagem_final = null;
        } elseif (isset($_FILES['imagem']) && $_FILES['imagem']['error'] !== UPLOAD_ERR_NO_FILE) {
            // Admin enviou nova imagem — substitui a atual
            try {
                $imagem_nova  = upload_imagem_produto('imagem', $produto['imagem_arquivo']);
                $imagem_final = $imagem_nova;
            } catch (RuntimeException $e) {
                $erros[] = $e->getMessage();
            }
        }
    }

    // Salva no banco
    if (empty($erros)) {
        $upd = db()->prepare(
            'UPDATE produtos SET nome = ?, descricao = ?, categoria = ?, preco = ?,
             imagem_arquivo = ?, status = ? WHERE id = ?'
        );
        $upd->execute([
            $dados['nome'],
            $dados['descricao'] !== '' ? $dados['descricao'] : null,
            $dados['categoria'],
            $preco_float,
            $imagem_final,
            $dados['status'],
            $id,
        ]);
        // Recarrega para refletir as mudanças
        $stmt->execute([$id]);
        $produto = $stmt->fetch();
        $sucesso = true;
    }
}

$pageTitle = 'Editar Produto';
require_once __DIR__ . '/../../templates/header.php';
?>

<div class="page-header">
  <h1>Editar Produto</h1>
  <a href="/admin/produtos" class="btn btn-secondary">← Voltar</a>
</div>

<?php if ($erros): ?>
  <div class="alert alert-danger">
    <?php foreach ($erros as $e): ?>
      <div><?= s($e) ?></div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php if ($sucesso): ?>
  <div class="alert alert-success">Produto atualizado com sucesso.</div>
<?php endif; ?>

<div class="card">
  <form method="post" action="/admin/produtos/editar?id=<?= $id ?>"
        enctype="multipart/form-data" novalidate>
    <?= campo_csrf() ?>

    <div class="form-group">
      <label class="form-label" for="nome">Nome</label>
      <input class="form-input" type="text" id="nome" name="nome"
             value="<?= s($dados['nome']) ?>" maxlength="100" required autofocus>
    </div>

    <div class="form-group">
      <label class="form-label" for="descricao">Descrição <span style="font-weight:normal; color:var(--color-text-muted)">(opcional)</span></label>
      <textarea class="form-input" id="descricao" name="descricao"
                maxlength="300" rows="2" style="resize:vertical"><?= s($dados['descricao']) ?></textarea>
    </div>

    <div class="form-group">
      <label class="form-label" for="categoria">Categoria</label>
      <select class="form-select" id="categoria" name="categoria">
        <option value="comidas" <?= $dados['categoria'] === 'comidas' ? 'selected' : '' ?>>Comidas</option>
        <option value="bebidas" <?= $dados['categoria'] === 'bebidas' ? 'selected' : '' ?>>Bebidas</option>
      </select>
    </div>

    <div class="form-group">
      <label class="form-label" for="preco">Preço (R$)</label>
      <input class="form-input" type="text" id="preco" name="preco"
             value="<?= s($dados['preco']) ?>" inputmode="decimal" required>
    </div>

    <!-- Imagem atual + opções -->
    <div class="form-group">
      <label class="form-label">Imagem</label>

      <?php if ($produto['imagem_arquivo']): ?>
        <div style="display:flex; align-items:center; gap:var(--spacing-md); margin-bottom:var(--spacing-sm);">
          <img
            src="<?= s(url_imagem_produto($produto['imagem_arquivo'])) ?>"
            alt="Imagem atual"
            style="width:80px; height:80px; object-fit:cover; border-radius:var(--border-radius);"
          >
          <div>
            <p class="form-hint" style="margin-bottom:var(--spacing-xs);">Imagem atual</p>
            <label style="display:flex; align-items:center; gap:var(--spacing-xs); cursor:pointer;">
              <input type="checkbox" name="remover_imagem" value="1">
              Remover imagem atual
            </label>
          </div>
        </div>
      <?php else: ?>
        <p class="form-hint" style="margin-bottom:var(--spacing-sm);">Nenhuma imagem cadastrada.</p>
      <?php endif; ?>

      <input class="form-input" type="file" id="imagem" name="imagem"
             accept="image/jpeg,image/png,image/webp,image/gif">
      <p class="form-hint">
        <?= $produto['imagem_arquivo'] ? 'Envie um novo arquivo para substituir.' : 'JPG, PNG, WebP ou GIF.' ?>
        Máximo 2 MB.
      </p>
    </div>

    <div class="form-group">
      <label class="form-label" for="status">Status</label>
      <select class="form-select" id="status" name="status">
        <option value="ativo"   <?= $dados['status'] === 'ativo'   ? 'selected' : '' ?>>Ativo</option>
        <option value="inativo" <?= $dados['status'] === 'inativo' ? 'selected' : '' ?>>Inativo</option>
      </select>
    </div>

    <div class="form-actions">
      <button type="submit" class="btn btn-primary">Salvar alterações</button>
      <a href="/admin/produtos" class="btn btn-secondary">Cancelar</a>
    </div>
  </form>
</div>

<?php require_once __DIR__ . '/../../templates/footer.php'; ?>
```

---

## 5. Pasta de Imagens

Criar a pasta `src/assets/images/produtos/` — deve existir e ter permissão de escrita para o PHP.

```bash
# Dentro do container:
mkdir -p /var/www/pontoarabe/src/assets/images/produtos
chmod 755 /var/www/pontoarabe/src/assets/images/produtos
```

No cPanel: criar a pasta via File Manager com as mesmas permissões.

---

## 6. Ordem de Implementação

Seguir exatamente esta ordem para evitar erros de dependência:

| # | Ação | Arquivo |
|---|------|---------|
| 1 | Criar SQL da migration | `db/migrations/003_create_produtos.sql` |
| 2 | Aplicar migration | `php db/migrate.php` |
| 3 | Criar pasta de imagens | `src/assets/images/produtos/` |
| 4 | Criar SVG placeholder | `src/assets/images/produto-placeholder.svg` |
| 5 | Adicionar funções de upload | `src/includes/helpers.php` |
| 6 | Adicionar rotas | `src/.htaccess` |
| 7 | Adicionar link nav | `src/templates/header.php` |
| 8 | Criar listagem admin | `src/admin/produtos/index.php` |
| 9 | Criar formulário novo | `src/admin/produtos/novo.php` |
| 10 | Criar formulário editar | `src/admin/produtos/editar.php` |
| 11 | Adicionar CSS | `src/assets/css/app.css` |
| 12 | Atualizar vitrine | `src/index.php` |

---

## 7. Verificação de Sintaxe

Após implementar, rodar dentro do container:

```bash
cd /var/www/pontoarabe/src && for f in \
  index.php \
  includes/helpers.php \
  admin/produtos/index.php \
  admin/produtos/novo.php \
  admin/produtos/editar.php; \
do php -l "$f"; done
```

Todos devem retornar `No syntax errors detected`.

---

## 8. Critérios de Aceite

### Admin — Gestão de Produtos
- [ ] Acessar `/admin/produtos` exige login com perfil administrador
- [ ] Listagem mostra miniatura, nome, categoria, preço formatado e status
- [ ] Listagem mostra o SVG placeholder quando produto não tem imagem
- [ ] Botão "Novo produto" leva para `/admin/produtos/novo`
- [ ] Criar produto sem imagem funciona — placeholder aparece na listagem e vitrine
- [ ] Criar produto com imagem válida (JPG/PNG/WebP/GIF, ≤ 2 MB) funciona
- [ ] Enviar arquivo não-imagem exibe mensagem de erro, produto não é salvo
- [ ] Enviar imagem maior que 2 MB exibe mensagem de erro, produto não é salvo
- [ ] Editar produto altera todos os campos corretamente
- [ ] Checkbox "Remover imagem atual" apaga a imagem e passa a exibir o placeholder
- [ ] Enviar nova imagem na edição substitui a anterior (arquivo antigo apagado do disco)
- [ ] Desativar produto via listagem remove-o da vitrine imediatamente
- [ ] Reativar produto via listagem faz ele reaparecer na vitrine

### Vitrine — Cardápio Público
- [ ] Página `/` é acessível sem login
- [ ] Produtos aparecem em dois grupos: Comidas e Bebidas
- [ ] Dentro de cada grupo, ordem alfabética pelo nome
- [ ] Cada produto exibe: imagem (ou placeholder), nome, preço formatado e descrição (se houver)
- [ ] Produto sem descrição não exibe espaço em branco
- [ ] Controles `[−]`, `[+]` e `[+ Adicionar]` estão visíveis para cada produto
- [ ] Preço exibido no formato `R$ X,XX`
- [ ] Se não há produtos ativos, exibe mensagem "Em breve nosso cardápio!"
- [ ] Layout funciona bem em tela de celular (375px de largura)

---

## 9. Notas para a Sprint 3

Os botões `[−]`, `[+]` e `[+ Adicionar]` na vitrine já têm os `data-*` attributes necessários:
- `.qty-btn[data-acao="menos"]` e `.qty-btn[data-acao="mais"]` — controlam `.qty-valor`
- `.btn-adicionar[data-id][data-nome][data-preco]` — alimenta o carrinho

Na Sprint 3, o `src/assets/js/app.js` vai selecionar esses elementos e ligar o comportamento de carrinho sem nenhuma mudança no PHP ou no HTML.

---

## Referências

- PRD-003 — Sprint 2: Cadastro de Produtos
- SPEC-001 — Estrutura de Pastas
- SPEC-002 — Frontend e Identidade Visual
- ADR-002 — PHP Puro (sem framework)
- ADR-003 — Migrations SQL
