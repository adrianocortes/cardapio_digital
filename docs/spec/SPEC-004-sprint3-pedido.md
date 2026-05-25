# SPEC-004 — Sprint 3: Carrinho, Confirmação e Pedido

- **Status:** Pronto para implementação
- **Data:** 2026-05-17
- **Depende de:** SPEC-003 (Sprint 2 — produtos e vitrine implementados)
- **Entregável:** Cliente monta carrinho, informa nome, confirma pedido e recebe número para retirada

---

## Decisões Arquiteturais desta Sprint

| Tema | Decisão |
|------|---------|
| Estado do carrinho | `sessionStorage` via Alpine.js store — perde ao fechar o browser |
| Reatividade frontend | Alpine.js v3 via CDN (ver ADR-004) |
| Fluxo de páginas | Multi-página PHP: `index.php` → `confirmar.php` → `pedido.php` → `sucesso.php` |
| Passagem do carrinho | JS submete form POST com JSON; PHP valida e guarda em `$_SESSION` |
| Número do pedido | `id` AUTO_INCREMENT da tabela `pedidos` — reset via phpMyAdmin antes de cada evento |
| Preço no pedido | Snapshot do banco no momento da confirmação — JS não define preços |
| Concorrência | Garantida pelo AUTO_INCREMENT do MariaDB |

---

## Pré-requisitos

- Sprint 2 implementada (tabela `produtos` com dados, vitrine funcionando)
- `src/index.php` já gerado com estrutura de produto-item conforme SPEC-003

---

## 1. Banco de Dados

### `db/migrations/004_create_pedidos.sql`

```sql
-- Migration 004: Tabela de pedidos
-- Sprint 3 — Fazer Pedido
-- Data: 2026-05-17

CREATE TABLE IF NOT EXISTS `pedidos` (
  `id`            INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `nome_cliente`  VARCHAR(100)    NOT NULL,
  `total`         DECIMAL(8,2)   NOT NULL,
  `status`        ENUM('aberto','em_preparo','pronto','entregue') NOT NULL DEFAULT 'aberto',
  `criado_em`     DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `atualizado_em` DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_status` (`status`),
  KEY `idx_criado_em` (`criado_em`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

> O `id` é o número do pedido exibido para o cliente (#1, #2, #42...).
> Para reiniciar a numeração antes de um novo evento: `ALTER TABLE pedidos AUTO_INCREMENT = 1;` no phpMyAdmin.

### `db/migrations/005_create_pedido_itens.sql`

```sql
-- Migration 005: Itens dos pedidos (snapshot no momento da compra)
-- Sprint 3 — Fazer Pedido
-- Data: 2026-05-17

CREATE TABLE IF NOT EXISTS `pedido_itens` (
  `id`             INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `pedido_id`      INT UNSIGNED  NOT NULL,
  `produto_id`     INT UNSIGNED  NULL,
  `nome_produto`   VARCHAR(100)  NOT NULL,
  `preco_unitario` DECIMAL(8,2)  NOT NULL,
  `quantidade`     TINYINT UNSIGNED NOT NULL,
  `subtotal`       DECIMAL(8,2)  NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_pedido_id` (`pedido_id`),
  CONSTRAINT `fk_pedido_itens_pedido`
    FOREIGN KEY (`pedido_id`) REFERENCES `pedidos` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pedido_itens_produto`
    FOREIGN KEY (`produto_id`) REFERENCES `produtos` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

> `produto_id` é `NULL`-ável: se o produto for apagado no futuro, o histórico do pedido é preservado via `nome_produto` e `preco_unitario` (snapshot).

### Aplicar

```bash
php /var/www/pontoarabe/db/migrate.php
```

Saída esperada:
```
  [ok]  001_create_usuarios.sql
  [ok]  002_seed_admin_user.sql
  [ok]  003_create_produtos.sql
  [run] 004_create_pedidos.sql ... aplicado.
  [run] 005_create_pedido_itens.sql ... aplicado.
```

---

## 2. Estrutura de Arquivos

```
db/migrations/
  004_create_pedidos.sql          ← CRIAR
  005_create_pedido_itens.sql     ← CRIAR

src/
  confirmar.php                   ← CRIAR
  pedido.php                      ← CRIAR
  sucesso.php                     ← CRIAR
  index.php                       ← MODIFICAR (adicionar Alpine.js + barra flutuante)
  .htaccess                       ← MODIFICAR (3 novas rotas)
  templates/
    header.php                    ← MODIFICAR (Alpine CDN + meta csrf-token)
  assets/
    css/
      app.css                     ← MODIFICAR (barra flutuante + x-cloak + páginas novas)
    js/
      app.js                      ← SUBSTITUIR (store Alpine do carrinho)
```

---

## 3. Modificações em Arquivos Existentes

### 3.1 `src/.htaccess` — Adicionar rotas

Adicionar antes da linha `# Tela pública de pedidos`:

```apache
RewriteRule ^confirmar$   confirmar.php [L]
RewriteRule ^pedido$      pedido.php [L]
RewriteRule ^sucesso$     sucesso.php [L]
```

### 3.2 `src/templates/header.php` — Alpine CDN + meta CSRF

Adicionar no `<head>`, após os `<link>` de CSS:

```html
  <meta name="csrf-token" content="<?= s(csrf_token()) ?>">
  <script src="/assets/js/app.js"></script>
  <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3/dist/cdn.min.js"></script>
```

O arquivo completo do `<head>` ficará:

```html
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= s($pageTitle) ?></title>
  <link rel="stylesheet" href="/assets/css/theme.css">
  <link rel="stylesheet" href="/assets/css/app.css">
  <meta name="csrf-token" content="<?= s(csrf_token()) ?>">
  <script src="/assets/js/app.js"></script>
  <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3/dist/cdn.min.js"></script>
</head>
```

### 3.3 `src/assets/js/app.js` — Store Alpine do carrinho

Substituir o conteúdo atual pelo código completo abaixo:

```javascript
document.addEventListener('alpine:init', () => {

  Alpine.store('carrinho', {

    itens: [],

    // ── Mutações ────────────────────────────────────────────

    adicionar(produto) {
      const existente = this.itens.find(i => i.id === produto.id);
      if (existente) {
        existente.qty += produto.qty;
      } else {
        this.itens.push({
          id:    produto.id,
          nome:  produto.nome,
          preco: parseFloat(produto.preco),
          qty:   produto.qty,
        });
      }
      this._salvar();
    },

    remover(id) {
      this.itens = this.itens.filter(i => i.id !== id);
      this._salvar();
    },

    atualizarQty(id, qty) {
      const item = this.itens.find(i => i.id === id);
      if (!item) return;
      if (qty < 1) {
        this.remover(id);
      } else {
        item.qty = qty;
        this._salvar();
      }
    },

    limpar() {
      this.itens = [];
      this._salvar();
    },

    // ── Getters ─────────────────────────────────────────────

    get count() {
      return this.itens.reduce((sum, i) => sum + i.qty, 0);
    },

    get total() {
      return this.itens.reduce((sum, i) => sum + (i.preco * i.qty), 0);
    },

    formatarTotal() {
      return 'R$ ' + this.total.toFixed(2).replace('.', ',');
    },

    subtotalItem(item) {
      return 'R$ ' + (item.preco * item.qty).toFixed(2).replace('.', ',');
    },

    // ── Submissão ────────────────────────────────────────────

    fazerPedido() {
      if (this.itens.length === 0) return;

      const form   = document.createElement('form');
      form.method  = 'POST';
      form.action  = '/confirmar';

      const add = (name, value) => {
        const input  = document.createElement('input');
        input.type   = 'hidden';
        input.name   = name;
        input.value  = value;
        form.appendChild(input);
      };

      add('carrinho',   JSON.stringify(this.itens));
      add('csrf_token', document.querySelector('meta[name="csrf-token"]').content);

      document.body.appendChild(form);
      form.submit();
    },

    // ── Persistência ─────────────────────────────────────────

    _salvar() {
      sessionStorage.setItem('carrinho_pontoarabe', JSON.stringify(this.itens));
    },

    _carregar() {
      try {
        const salvo = sessionStorage.getItem('carrinho_pontoarabe');
        if (salvo) this.itens = JSON.parse(salvo);
      } catch (e) {
        this.itens = [];
      }
    },

  });

  Alpine.store('carrinho')._carregar();

});
```

### 3.4 `src/assets/css/app.css` — Adicionar ao final

```css
/* ── Alpine.js: ocultar antes de inicializar ───────────────── */

[x-cloak] { display: none !important; }

/* ── Barra flutuante do carrinho ───────────────────────────── */

.carrinho-bar {
  position:   fixed;
  bottom:     0;
  left:       0;
  right:      0;
  background: var(--color-primary);
  color:      #fff;
  padding:    var(--spacing-sm) var(--spacing-md);
  display:    flex;
  align-items: center;
  gap:        var(--spacing-md);
  z-index:    100;
  box-shadow: 0 -3px 12px rgba(0,0,0,0.2);
}

.carrinho-bar__resumo {
  flex:        1;
  display:     flex;
  flex-direction: column;
  line-height: 1.2;
}

.carrinho-bar__count {
  font-size:   var(--font-size-sm);
  opacity:     0.85;
}

.carrinho-bar__total {
  font-size:   var(--font-size-lg);
  font-weight: var(--font-weight-bold);
}

.carrinho-bar__btn {
  background:    rgba(255,255,255,0.2);
  color:         #fff;
  border:        2px solid rgba(255,255,255,0.4);
  padding:       var(--spacing-sm) var(--spacing-md);
  border-radius: var(--border-radius);
  font-size:     var(--font-size-base);
  font-weight:   var(--font-weight-bold);
  cursor:        pointer;
  white-space:   nowrap;
  transition:    background 0.15s;
}

.carrinho-bar__btn:hover {
  background: rgba(255,255,255,0.35);
}

/* Espaço para a barra não cobrir o último item */
.page-cardapio { padding-bottom: 72px; }

/* ── Página de confirmação ─────────────────────────────────── */

.confirmar-resumo {
  margin-bottom: var(--spacing-lg);
}

.confirmar-item {
  display:       flex;
  justify-content: space-between;
  align-items:   center;
  padding:       var(--spacing-sm) 0;
  border-bottom: 1px solid var(--color-border);
  gap:           var(--spacing-md);
}

.confirmar-item:last-child { border-bottom: none; }

.confirmar-item__nome { flex: 1; }
.confirmar-item__qty  { color: var(--color-text-muted); font-size: var(--font-size-sm); }
.confirmar-item__sub  { font-weight: var(--font-weight-bold); white-space: nowrap; }

.confirmar-total {
  display:       flex;
  justify-content: space-between;
  font-size:     var(--font-size-lg);
  font-weight:   var(--font-weight-bold);
  padding-top:   var(--spacing-md);
  margin-top:    var(--spacing-md);
  border-top:    2px solid var(--color-primary);
  color:         var(--color-primary);
}

/* ── Página de sucesso ─────────────────────────────────────── */

.sucesso-wrapper {
  text-align:  center;
  padding:     var(--spacing-xl) var(--spacing-md);
}

.sucesso-numero {
  font-size:   64px;
  font-weight: var(--font-weight-bold);
  color:       var(--color-primary);
  line-height: 1;
  margin:      var(--spacing-lg) 0 var(--spacing-sm);
}

.sucesso-label {
  font-size:     var(--font-size-sm);
  color:         var(--color-text-muted);
  text-transform: uppercase;
  letter-spacing: 0.05em;
}

.sucesso-msg {
  font-size:   var(--font-size-lg);
  margin:      var(--spacing-lg) 0;
  color:       var(--color-text);
}

.sucesso-detalhe {
  color:       var(--color-text-muted);
  font-size:   var(--font-size-sm);
  margin-bottom: var(--spacing-xl);
}
```

### 3.5 `src/index.php` — Adicionar Alpine.js + barra flutuante

Substituir o conteúdo completo:

```php
<?php

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

$stmt = db()->query(
    "SELECT id, nome, descricao, categoria, preco, imagem_arquivo
     FROM produtos
     WHERE status = 'ativo'
     ORDER BY categoria ASC, nome ASC"
);
$todos = $stmt->fetchAll();

$por_categoria = ['comidas' => [], 'bebidas' => []];
foreach ($todos as $p) {
    $por_categoria[$p['categoria']][] = $p;
}

// Sinaliza ao CSS que esta é a página do cardápio (padding-bottom para barra)
$body_class = 'page-cardapio';
$pageTitle  = 'Cardápio';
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
    <div class="produto-item" x-data="{ qty: 1 }">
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
            <button class="qty-btn" @click="qty = Math.max(1, qty - 1)" aria-label="Diminuir">−</button>
            <span class="qty-valor" x-text="qty" aria-live="polite"></span>
            <button class="qty-btn" @click="qty++" aria-label="Aumentar">+</button>
          </div>
          <button
            class="btn btn-primary btn-sm btn-adicionar"
            @click="$store.carrinho.adicionar({
              id:    <?= (int)$p['id'] ?>,
              nome:  <?= json_encode($p['nome']) ?>,
              preco: <?= number_format((float)$p['preco'], 2, '.', '') ?>,
              qty:   qty
            }); qty = 1"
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

<!-- Barra flutuante do carrinho -->
<div class="carrinho-bar" x-data x-show="$store.carrinho.count > 0" x-cloak>
  <div class="carrinho-bar__resumo">
    <span class="carrinho-bar__count"
          x-text="$store.carrinho.count + ($store.carrinho.count === 1 ? ' item' : ' itens')">
    </span>
    <span class="carrinho-bar__total" x-text="$store.carrinho.formatarTotal()"></span>
  </div>
  <button class="carrinho-bar__btn" @click="$store.carrinho.fazerPedido()">
    Fazer pedido →
  </button>
</div>

<?php require_once __DIR__ . '/templates/footer.php'; ?>
```

**Atenção:** o `header.php` precisa passar `$body_class` para a tag `<body>`. Adicionar em `header.php`:

```php
// Linha do <body> em header.php — alterar de:
<body>
// Para:
<body class="<?= isset($body_class) ? s($body_class) : '' ?>">
```

---

## 4. Novos Arquivos

### 4.1 `src/confirmar.php`

```php
<?php

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/db.php';

sessao_iniciar();

// ── Recebe carrinho via POST (vindo do JS) ───────────────────

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();

    $carrinho_raw = post('carrinho');
    $carrinho     = json_decode($carrinho_raw, true);

    if (!is_array($carrinho) || empty($carrinho)) {
        redirecionar('/');
    }

    $itens_validados  = [];
    $indisponiveis    = [];

    foreach ($carrinho as $item) {
        $id  = (int)($item['id']  ?? 0);
        $qty = max(1, (int)($item['qty'] ?? 1));

        if ($id <= 0) continue;

        $stmt = db()->prepare(
            'SELECT id, nome, preco, status FROM produtos WHERE id = ? LIMIT 1'
        );
        $stmt->execute([$id]);
        $produto = $stmt->fetch();

        if (!$produto || $produto['status'] !== 'ativo') {
            $indisponiveis[] = $produto['nome'] ?? "Produto #$id";
            continue;
        }

        // Preço sempre vem do banco — nunca do cliente
        $itens_validados[] = [
            'produto_id'     => (int)$produto['id'],
            'nome_produto'   => $produto['nome'],
            'preco_unitario' => (float)$produto['preco'],
            'quantidade'     => $qty,
            'subtotal'       => round((float)$produto['preco'] * $qty, 2),
        ];
    }

    if (empty($itens_validados)) {
        redirecionar('/');
    }

    $_SESSION['carrinho_pendente']      = $itens_validados;
    $_SESSION['carrinho_indisponiveis'] = $indisponiveis;

} elseif (!isset($_SESSION['carrinho_pendente'])) {
    // Acesso direto sem sessão — volta ao cardápio
    redirecionar('/');
}

// ── Exibe a tela de confirmação ──────────────────────────────

$itens   = $_SESSION['carrinho_pendente'];
$total   = array_sum(array_column($itens, 'subtotal'));
$avisos  = $_SESSION['carrinho_indisponiveis'] ?? [];
$erro    = $_SESSION['erro_confirmar'] ?? '';
unset($_SESSION['erro_confirmar']);

$pageTitle = 'Confirmar Pedido';
require_once __DIR__ . '/templates/header.php';
?>

<div class="page-header">
  <h1>Confirmar Pedido</h1>
  <a href="/" class="btn btn-secondary">← Voltar</a>
</div>

<?php if (!empty($avisos)): ?>
  <div class="alert alert-danger">
    <strong>Alguns itens não estão mais disponíveis e foram removidos:</strong>
    <?php foreach ($avisos as $a): ?>
      <div><?= s($a) ?></div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php if ($erro): ?>
  <div class="alert alert-danger"><?= s($erro) ?></div>
<?php endif; ?>

<!-- Resumo dos itens -->
<div class="card confirmar-resumo">
  <?php foreach ($itens as $item): ?>
  <div class="confirmar-item">
    <span class="confirmar-item__nome"><?= s($item['nome_produto']) ?></span>
    <span class="confirmar-item__qty">x<?= (int)$item['quantidade'] ?></span>
    <span class="confirmar-item__sub"><?= s(formatar_moeda($item['subtotal'])) ?></span>
  </div>
  <?php endforeach; ?>

  <div class="confirmar-total">
    <span>Total</span>
    <span><?= s(formatar_moeda($total)) ?></span>
  </div>
</div>

<!-- Formulário de nome -->
<div class="card">
  <form method="post" action="/pedido" novalidate>
    <?= campo_csrf() ?>

    <div class="form-group">
      <label class="form-label" for="nome_cliente">
        Seu nome para retirada
      </label>
      <input
        class="form-input"
        type="text"
        id="nome_cliente"
        name="nome_cliente"
        maxlength="100"
        placeholder="Ex: João Silva"
        required
        autofocus
      >
      <p class="form-hint">A equipe vai te chamar pelo nome quando o pedido estiver pronto.</p>
    </div>

    <div class="form-actions">
      <button type="submit" class="btn btn-primary">Confirmar pedido</button>
      <a href="/" class="btn btn-secondary">Cancelar</a>
    </div>
  </form>
</div>

<?php require_once __DIR__ . '/templates/footer.php'; ?>
```

---

### 4.2 `src/pedido.php`

```php
<?php

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/db.php';

sessao_iniciar();

// Só aceita POST com sessão válida
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_SESSION['carrinho_pendente'])) {
    redirecionar('/');
}

csrf_verificar();

$nome = post('nome_cliente');

if ($nome === '') {
    $_SESSION['erro_confirmar'] = 'Informe seu nome para retirada.';
    redirecionar('/confirmar');
}

if (mb_strlen($nome) > 100) {
    $_SESSION['erro_confirmar'] = 'Nome muito longo. Use no máximo 100 caracteres.';
    redirecionar('/confirmar');
}

$itens = $_SESSION['carrinho_pendente'];
$total = round(array_sum(array_column($itens, 'subtotal')), 2);

// ── Insere pedido em transação ───────────────────────────────

$pdo = db();
$pdo->beginTransaction();

try {
    // Insere o pedido
    $stmt = $pdo->prepare(
        "INSERT INTO pedidos (nome_cliente, total, status) VALUES (?, ?, 'aberto')"
    );
    $stmt->execute([$nome, $total]);
    $pedido_id = (int)$pdo->lastInsertId();

    // Insere os itens
    $stmt_item = $pdo->prepare(
        'INSERT INTO pedido_itens
         (pedido_id, produto_id, nome_produto, preco_unitario, quantidade, subtotal)
         VALUES (?, ?, ?, ?, ?, ?)'
    );

    foreach ($itens as $item) {
        $stmt_item->execute([
            $pedido_id,
            $item['produto_id'],
            $item['nome_produto'],
            $item['preco_unitario'],
            $item['quantidade'],
            $item['subtotal'],
        ]);
    }

    $pdo->commit();

    // Limpa o carrinho da sessão
    unset($_SESSION['carrinho_pendente']);
    unset($_SESSION['carrinho_indisponiveis']);

    // Guarda dados do pedido para exibir na tela de sucesso
    $_SESSION['ultimo_pedido'] = [
        'numero'       => $pedido_id,
        'nome_cliente' => $nome,
        'total'        => $total,
    ];

    redirecionar('/sucesso');

} catch (Exception $e) {
    $pdo->rollBack();
    $_SESSION['erro_confirmar'] = 'Ocorreu um erro ao registrar o pedido. Tente novamente.';
    redirecionar('/confirmar');
}
```

---

### 4.3 `src/sucesso.php`

```php
<?php

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

sessao_iniciar();

// Acessar sem pedido confirmado → volta ao cardápio
if (!isset($_SESSION['ultimo_pedido'])) {
    redirecionar('/');
}

$pedido = $_SESSION['ultimo_pedido'];
unset($_SESSION['ultimo_pedido']); // Consome uma vez — não pode recarregar e ver de novo

$pageTitle = 'Pedido Confirmado!';
require_once __DIR__ . '/templates/header.php';
?>

<div class="sucesso-wrapper">

  <p class="sucesso-label">Número do seu pedido</p>
  <div class="sucesso-numero">#<?= (int)$pedido['numero'] ?></div>

  <p class="sucesso-msg">
    Olá, <strong><?= s($pedido['nome_cliente']) ?></strong>! 🎉<br>
    Seu pedido foi confirmado.
  </p>

  <p class="sucesso-detalhe">
    Total: <strong><?= s(formatar_moeda((float)$pedido['total'])) ?></strong><br>
    Aguarde ser chamado pelo número <strong>#<?= (int)$pedido['numero'] ?></strong>.
  </p>

  <a href="/" class="btn btn-primary">Fazer novo pedido</a>

</div>

<?php require_once __DIR__ . '/templates/footer.php'; ?>
```

---

## 5. Ordem de Implementação

| # | Ação | Arquivo |
|---|------|---------|
| 1 | Criar migration de pedidos | `db/migrations/004_create_pedidos.sql` |
| 2 | Criar migration de itens | `db/migrations/005_create_pedido_itens.sql` |
| 3 | Aplicar migrations | `php db/migrate.php` |
| 4 | Substituir conteúdo do `app.js` | `src/assets/js/app.js` |
| 5 | Adicionar Alpine CDN + meta CSRF | `src/templates/header.php` |
| 6 | Adicionar classe no `<body>` | `src/templates/header.php` |
| 7 | Adicionar CSS da barra + páginas novas | `src/assets/css/app.css` |
| 8 | Atualizar vitrine com Alpine directives | `src/index.php` |
| 9 | Adicionar rotas | `src/.htaccess` |
| 10 | Criar página de confirmação | `src/confirmar.php` |
| 11 | Criar processador do pedido | `src/pedido.php` |
| 12 | Criar página de sucesso | `src/sucesso.php` |

---

## 6. Verificação de Sintaxe

```bash
cd /var/www/pontoarabe/src && for f in \
  index.php \
  confirmar.php \
  pedido.php \
  sucesso.php; \
do php -l "$f"; done
```

---

## 7. Critérios de Aceite

### F1 — Carrinho

- [ ] Clicar `+ Adicionar` inclui o produto na barra flutuante
- [ ] Clicar `+ Adicionar` duas vezes no mesmo produto soma a quantidade (não duplica a linha)
- [ ] Os botões `−` e `+` alteram a quantidade do item antes de adicionar
- [ ] A barra flutuante aparece ao adicionar o primeiro item e some ao esvaziar
- [ ] A barra exibe o total correto em tempo real a cada mudança
- [ ] Recarregar a página mantém o carrinho (`sessionStorage`)
- [ ] Fechar o browser/aba e reabrir esvazia o carrinho (`sessionStorage`, não `localStorage`)

### F2 — Confirmação

- [ ] Clicar "Fazer pedido" com carrinho vazio não faz nada (botão inativo ou barra oculta)
- [ ] `confirmar.php` exibe a lista de itens com quantidade e subtotal
- [ ] `confirmar.php` exibe o total geral
- [ ] Produtos que ficaram inativos entre o carrinho e a confirmação aparecem como aviso
- [ ] Campo "nome" vazio exibe mensagem de erro e não envia o pedido
- [ ] Clicar "Cancelar" volta ao cardápio sem inserir nada no banco

### F3 — Pedido no banco

- [ ] O pedido é inserido em `pedidos` com `status = 'aberto'`
- [ ] Os itens são inseridos em `pedido_itens` com o preço do **banco** (não do JS)
- [ ] O total salvo é calculado pelo servidor
- [ ] Dois pedidos simultâneos recebem números diferentes (AUTO_INCREMENT)

### F4 — Sucesso

- [ ] `sucesso.php` exibe o número do pedido em destaque
- [ ] `sucesso.php` exibe o nome do cliente e o total
- [ ] "Fazer novo pedido" retorna ao cardápio e a barra está vazia
- [ ] Acessar `/sucesso` diretamente (sem ter feito pedido) redireciona para `/`
- [ ] Recarregar a página de sucesso redireciona para `/` (sessão `ultimo_pedido` é consumida uma única vez)

---

## 8. Reset de Numeração entre Eventos

Antes de cada novo evento, o admin pode reiniciar o contador de pedidos via phpMyAdmin:

```sql
TRUNCATE TABLE pedido_itens;
TRUNCATE TABLE pedidos;
```

Ou, se quiser preservar histórico mas reiniciar a numeração:

```sql
ALTER TABLE pedidos AUTO_INCREMENT = 1;
```

> Documentar isso no checklist de abertura do evento.

---

## 9. Nota para a Sprint 4 (Painel de Atendimento)

O painel da Sprint 4 lê de `pedidos` e `pedido_itens`. Os campos que ele vai usar:

- `pedidos.id` — número do pedido
- `pedidos.nome_cliente` — nome para chamar
- `pedidos.status` — filtro "somente abertos" (padrão)
- `pedidos.criado_em` — ordenação da fila (mais antigo primeiro)
- `pedido_itens.*` — detalhes do que foi pedido

O painel avança o status: `aberto → em_preparo → pronto → entregue`. O campo `ENUM` já suporta todos os valores.

---

## Referências

- PRD-004 — Sprint 3: Fazer Pedido
- ADR-004 — Adoção do Alpine.js
- SPEC-003 — Sprint 2 (vitrine, estrutura HTML dos produtos)
- SPEC-001 — Estrutura de pastas
