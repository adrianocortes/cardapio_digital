# SPEC-011 — Validação de Disponibilidade ao Fechar Pedido

- **Status:** Pronto para implementação
- **PRD de referência:** PRD-011-validacao-disponibilidade-pedido.md
- **Depende de:** SPEC-004 (fluxo de pedido), SPEC-006 (carrinho)
- **Migrations:** Nenhuma

---

## Visão Geral

Antes de gravar o pedido no banco, `pedido.php` re-valida se todos os produtos do carrinho ainda estão com `status = 'ativo'`. Se algum foi desativado desde que o cliente chegou à tela de confirmação, o pedido é bloqueado e o cliente vê uma tela de aviso dedicada. Ao continuar, os itens indisponíveis são removidos do carrinho (sessionStorage + Alpine store) e o cliente volta ao fluxo normal.

> **Compatibilidade multi-instância:** todas as alterações são em arquivos compartilhados (`pedido.php`, `confirmar.php`, `indisponivel.php`, `app.css`, `.htaccess`). Nenhum arquivo de tema (`themes/*/`) ou instância (`instances/*/`) precisa ser alterado.

---

## Contexto: o que já existe

`confirmar.php` já faz uma **primeira validação** quando o cliente envia o carrinho pela primeira vez. Produtos inativos nesse momento são descartados com aviso inline. O que o PRD-011 adiciona é uma **segunda validação** no `pedido.php`, cobrindo o intervalo entre o cliente chegar à tela de confirmação e clicar em "Confirmar pedido".

---

## Arquivos a criar ou modificar

| Arquivo | Ação |
|---------|------|
| `src/pedido.php` | Modificar — adicionar bloco de re-validação |
| `src/confirmar.php` | Modificar — pré-preencher nome preservado |
| `src/indisponivel.php` | **Criar** — nova tela de aviso |
| `src/.htaccess` | Modificar — adicionar rota `/indisponivel` |
| `src/assets/css/app.css` | Modificar — estilos da tela de aviso |

---

## 1. `src/pedido.php` — Re-validação antes da transação

Inserir o bloco abaixo **após** a leitura de `$itens` e `$total` (linha 27–28 do arquivo atual) e **antes** de `$pdo->beginTransaction()`.

```php
// ── Re-validar disponibilidade dos itens ─────────────────────
$ids_pedido   = array_column($itens, 'produto_id');
$placeholders = implode(',', array_fill(0, count($ids_pedido), '?'));

$stmt_check = db()->prepare(
    "SELECT id, status FROM produtos WHERE id IN ($placeholders)"
);
$stmt_check->execute($ids_pedido);

$status_por_id = [];
foreach ($stmt_check->fetchAll() as $row) {
    $status_por_id[(int)$row['id']] = $row['status'];
}

$indisponiveis_agora = [];
$itens_validos       = [];

foreach ($itens as $item) {
    $status = $status_por_id[$item['produto_id']] ?? null;
    if ($status !== 'ativo') {
        $indisponiveis_agora[] = [
            'id'   => (int)$item['produto_id'],
            'nome' => $item['nome_produto'],
        ];
    } else {
        $itens_validos[] = $item;
    }
}

if (!empty($indisponiveis_agora)) {
    $_SESSION['nome_cliente']      = $nome;
    $_SESSION['indisponiveis']     = $indisponiveis_agora;
    $_SESSION['carrinho_pendente'] = array_values($itens_validos); // pode ficar vazio
    redirecionar('/indisponivel');
}

// Recalcula total apenas com itens válidos (paranoia — não deveria diferir)
$itens = $itens_validos;
$total = round(array_sum(array_column($itens, 'subtotal')), 2);
// ─────────────────────────────────────────────────────────────

$pdo = db();
$pdo->beginTransaction();
// ... resto do arquivo permanece igual
```

> **Nota:** `db()` é chamado uma vez para a validação e depois novamente para a transação. Ambas as chamadas retornam a mesma instância PDO (singleton), então não há custo extra de conexão.

---

## 2. `src/confirmar.php` — Pré-preencher nome preservado

### 2a. Adicionar leitura da sessão antes de `$pageTitle`

Inserir após as linhas que lêem `$avisos` e `$erro` (por volta da linha 66):

```php
$nome_preservado = $_SESSION['nome_cliente'] ?? '';
unset($_SESSION['nome_cliente']);
```

### 2b. Pré-preencher o campo de nome

No `<input>` do campo `nome_cliente`, adicionar o atributo `value`:

```html
<input
  class="form-input"
  type="text"
  id="nome_cliente"
  name="nome_cliente"
  maxlength="100"
  placeholder="Ex: João Silva"
  value="<?= s($nome_preservado) ?>"
  required
  autofocus
>
```

---

## 3. `src/indisponivel.php` — Tela de aviso (arquivo novo)

```php
<?php

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

sessao_iniciar();

$indisponiveis = $_SESSION['indisponiveis'] ?? [];
unset($_SESSION['indisponiveis']);

// Acesso direto sem dados de sessão — volta ao cardápio
if (empty($indisponiveis)) {
    redirecionar('/');
}

$ids_json = json_encode(array_column($indisponiveis, 'id'));

$pageTitle = 'Pedido Incompleto';
require_once __DIR__ . '/templates/header.php';
?>

<div
  class="indisponivel-wrapper"
  x-data="{ ids: <?= $ids_json ?> }"
>

  <div class="indisponivel-icone" aria-hidden="true">⚠️</div>

  <h1 class="indisponivel-titulo">Alguns itens acabaram</h1>

  <p class="indisponivel-msg">
    Os itens abaixo não estão mais disponíveis e não puderam ser incluídos no seu pedido:
  </p>

  <ul class="indisponivel-lista">
    <?php foreach ($indisponiveis as $item): ?>
      <li><?= s($item['nome']) ?></li>
    <?php endforeach; ?>
  </ul>

  <p class="indisponivel-orientacao">
    Clique em <strong>Continuar</strong> para prosseguir sem esses itens.
    <?php if (empty($_SESSION['carrinho_pendente'])): ?>
      Você poderá escolher novamente no cardápio.
    <?php endif; ?>
  </p>

  <div class="indisponivel-acoes">
    <button
      class="btn btn-primary"
      @click="
        ids.forEach(id => $store.carrinho.remover(id));
        if ($store.carrinho.count > 0) {
          window.location.href = '/carrinho';
        } else {
          $store.carrinho.limpar();
          window.location.href = '/';
        }
      "
    >Continuar</button>
  </div>

</div>

<?php require_once __DIR__ . '/templates/footer.php'; ?>
```

### Como funciona o botão "Continuar"

1. `$store.carrinho.remover(id)` é chamado para cada ID indisponível.  
   O método `remover()` já atualiza `sessionStorage` via `_salvar()` — nenhuma lógica extra é necessária.
2. Se restar ao menos um item (`count > 0`): navega para `/carrinho`.  
   `carrinho.php` é 100% Alpine.js client-side e lê do `$store.carrinho` que acabou de ser atualizado.
3. Se o carrinho ficar vazio: `limpar()` zera a sessão storage e navega para `/` (cardápio).

---

## 4. `src/.htaccess` — Rota `/indisponivel`

Adicionar a linha abaixo, junto às demais rotas limpas:

```apache
RewriteRule ^indisponivel$   indisponivel.php [L]
```

---

## 5. `src/assets/css/app.css` — Estilos da tela de aviso

Adicionar ao final do arquivo:

```css
/* ── Tela de indisponibilidade ─────────────────────────────── */

.indisponivel-wrapper {
  max-width:   480px;
  margin:      var(--spacing-xl) auto;
  text-align:  center;
  display:     flex;
  flex-direction: column;
  align-items: center;
  gap:         var(--spacing-md);
}

.indisponivel-icone {
  font-size: 3rem;
  line-height: 1;
}

.indisponivel-titulo {
  font-size:   var(--font-size-xl);
  font-weight: var(--font-weight-bold);
  color:       var(--color-text);
}

.indisponivel-msg {
  color: var(--color-text-muted);
}

.indisponivel-lista {
  list-style:   none;
  width:        100%;
  background:   var(--color-surface);
  border:       1px solid var(--color-border);
  border-radius: var(--border-radius);
  padding:      var(--spacing-sm) var(--spacing-md);
  text-align:   left;
}

.indisponivel-lista li {
  padding:       var(--spacing-xs) 0;
  border-bottom: 1px solid var(--color-border);
  font-weight:   var(--font-weight-medium);
  color:         var(--color-danger, #dc2626);
}

.indisponivel-lista li:last-child {
  border-bottom: none;
}

.indisponivel-orientacao {
  color:      var(--color-text-muted);
  font-size:  var(--font-size-sm);
}

.indisponivel-acoes {
  margin-top: var(--spacing-sm);
}
```

---

## Fluxo completo após a implementação

```
Cliente → /confirmar (POST com carrinho)
  confirmar.php valida produtos → remove inativos → aviso inline se houver
  Cliente preenche nome → clica "Confirmar pedido"
    ↓
  pedido.php
    re-valida os itens da $_SESSION['carrinho_pendente'] contra o banco
    ┌── TODOS ativos ──────────────────────────────────────────────────┐
    │  Cria pedido → redireciona /sucesso                              │
    └──────────────────────────────────────────────────────────────────┘
    ┌── ALGUM inativo ──────────────────────────────────────────────────┐
    │  $_SESSION['nome_cliente']  = nome preenchido                     │
    │  $_SESSION['indisponiveis'] = [{id, nome}, ...]                   │
    │  $_SESSION['carrinho_pendente'] = itens válidos restantes         │
    │  → redireciona /indisponivel                                      │
    │                                                                   │
    │  indisponivel.php                                                 │
    │    lista produtos indisponíveis                                   │
    │    botão "Continuar":                                             │
    │      remove IDs do $store.carrinho (sessionStorage atualizado)    │
    │      se count > 0 → /carrinho                                     │
    │      se count = 0 → / (cardápio zerado)                          │
    │                                                                   │
    │  confirmar.php (próxima tentativa)                                │
    │    pré-preenche nome do $_SESSION['nome_cliente']                 │
    └──────────────────────────────────────────────────────────────────┘
```

---

## Critérios de aceite verificáveis

- [ ] Ao confirmar o pedido, se um produto foi desativado após o cliente ir para a tela de confirmação, o pedido **não é criado**.
- [ ] A tela `/indisponivel` lista pelo nome os produtos indisponíveis.
- [ ] O botão "Continuar" remove os itens do `$store.carrinho` e atualiza o `sessionStorage`.
- [ ] Se restar ao menos um produto, o cliente vai para `/carrinho`.
- [ ] Se o carrinho esvaziar por completo, o cliente vai para `/` com o carrinho zerado.
- [ ] O nome preenchido pelo cliente é preservado na próxima visita a `/confirmar`.
- [ ] Acessar `/indisponivel` diretamente (sem sessão) redireciona para `/`.
- [ ] A tela de aviso usa as variáveis CSS do tema — visual consistente em ambas as instâncias.

---

## Notas para o dev

- **Não alterar** `themes/pontoarabe/`, `themes/divino-strogonoff/`, nem arquivos de `instances/`. Esta feature é 100% no código-fonte compartilhado.
- A variável CSS `--color-danger` pode não existir nos temas atuais. Se não existir, use `color: #dc2626` diretamente no `.indisponivel-lista li` como fallback.
- O `$store.carrinho.remover(id)` recebe `Number`. Os IDs vindos do PHP via `json_encode` já são inteiros — nenhuma conversão extra é necessária.
