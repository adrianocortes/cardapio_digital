# SPEC-010 — Controle de Ações no Painel

- **Status:** Pronto para implementação ✓
- **PRD de origem:** PRD-010-controle-acoes-painel.md
- **Versão:** 1.0
- **Data:** 2026-05-22
- **Depende de:** SPEC-005 (Painel de Atendimento) — este SPEC **substitui** partes do SPEC-005

---

## Resumo

Três mudanças no painel existente:

1. **Controle de acesso por perfil** — botões "Pago" e "Cancelar" ficam visíveis porém desabilitados para o perfil Atendente. Admin executa sem restrição.
2. **Confirmação obrigatória** — "Pago" e "Cancelar" exigem `confirm()` antes de executar.
3. **Rastreabilidade** — os três status críticos (Pago, Em preparo, Cancelado) registram quem executou e quando. "Em preparo" exibe o responsável visível na lista; os três aparecem no histórico do detalhe.

> **Revisão do SPEC-005:** o SPEC-005 permitia que atendentes cancelassem pedidos. Esta regra é **revogada**. Cancelamento passa a ser exclusivo do Administrador, conforme PRD-010.

---

## Decisões Arquiteturais

| Questão | Decisão |
|---------|---------|
| Armazenamento do responsável | 6 colunas novas na tabela `pedidos` (3 nomes + 3 timestamps). Sem tabela separada. |
| Tipo do campo nome | `VARCHAR(100)` com o nome do usuário na hora da ação — não o ID. Sobrevive a desativações. |
| Controle de acesso | Somente frontend (botão `disabled`). Contexto escolar — sem verificação adicional no backend. |
| Perfil no frontend | Injetado via PHP inline no `x-init` do painel, lido por `$store.painel.perfil`. |
| Confirmação | `confirm()` nativo do browser. Sem modal customizado. |

---

## Novos Arquivos

### `db/migrations/008_alter_pedidos_responsaveis.sql`

```sql
-- Migration 008: Adiciona colunas de responsável por ação na tabela pedidos
-- PRD-010 — Controle de Ações no Painel
-- Data: 2026-05-22

ALTER TABLE `pedidos`
  ADD COLUMN `pago_por`      VARCHAR(100) NULL DEFAULT NULL AFTER `status`,
  ADD COLUMN `pago_em`       DATETIME     NULL DEFAULT NULL AFTER `pago_por`,
  ADD COLUMN `preparado_por` VARCHAR(100) NULL DEFAULT NULL AFTER `pago_em`,
  ADD COLUMN `preparado_em`  DATETIME     NULL DEFAULT NULL AFTER `preparado_por`,
  ADD COLUMN `cancelado_por` VARCHAR(100) NULL DEFAULT NULL AFTER `preparado_em`,
  ADD COLUMN `cancelado_em`  DATETIME     NULL DEFAULT NULL AFTER `cancelado_por`;
```

---

## Arquivos Modificados

### `src/painel/acao.php`

Substituição completa. Registra nome do usuário e horário nos três status críticos.

```php
<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

sessao_iniciar();
requer_login();

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['erro' => 'Método não permitido']);
    exit;
}

csrf_verificar();

$pedido_id   = (int)post('pedido_id');
$novo_status = post('novo_status');

$status_validos = ['pago', 'em_preparo', 'pronto', 'entregue', 'cancelado'];

if ($pedido_id <= 0 || !in_array($novo_status, $status_validos, true)) {
    http_response_code(400);
    echo json_encode(['erro' => 'Dados inválidos']);
    exit;
}

$stmt = db()->prepare('SELECT status FROM pedidos WHERE id = ? LIMIT 1');
$stmt->execute([$pedido_id]);
$pedido = $stmt->fetch();

if (!$pedido) {
    http_response_code(404);
    echo json_encode(['erro' => 'Pedido não encontrado']);
    exit;
}

if (in_array($pedido['status'], ['entregue', 'cancelado'])) {
    http_response_code(409);
    echo json_encode(['erro' => 'Pedido já finalizado — não pode ser alterado']);
    exit;
}

// Registra o responsável nos status que exigem rastreabilidade
$usuario_nome = usuario_logado()['nome'];
$agora        = date('Y-m-d H:i:s');

switch ($novo_status) {
    case 'pago':
        db()->prepare(
            'UPDATE pedidos SET status = ?, pago_por = ?, pago_em = ? WHERE id = ?'
        )->execute([$novo_status, $usuario_nome, $agora, $pedido_id]);
        break;

    case 'em_preparo':
        db()->prepare(
            'UPDATE pedidos SET status = ?, preparado_por = ?, preparado_em = ? WHERE id = ?'
        )->execute([$novo_status, $usuario_nome, $agora, $pedido_id]);
        break;

    case 'cancelado':
        db()->prepare(
            'UPDATE pedidos SET status = ?, cancelado_por = ?, cancelado_em = ? WHERE id = ?'
        )->execute([$novo_status, $usuario_nome, $agora, $pedido_id]);
        break;

    default:
        db()->prepare('UPDATE pedidos SET status = ? WHERE id = ?')
           ->execute([$novo_status, $pedido_id]);
}

echo json_encode(['ok' => true, 'novo_status' => $novo_status]);
```

---

### `src/api/pedidos.php`

A query SELECT passa a incluir as 6 novas colunas. O JSON de resposta recebe os campos de responsável e timestamps formatados.

**Trecho da query — alterar linha 18:**
```php
// Antes:
"SELECT id, nome_cliente, total, status, criado_em
 FROM pedidos ..."

// Depois:
"SELECT id, nome_cliente, total, status, criado_em,
        pago_por, pago_em, preparado_por, preparado_em, cancelado_por, cancelado_em
 FROM pedidos ..."
```

**Trecho do loop de montagem do resultado — substituir o `$resultado[]` completo:**
```php
$resultado = [];
foreach ($pedidos as $p) {
    $id = (int)$p['id'];
    $dt = new DateTime($p['criado_em']);

    // Formata timestamps dos responsáveis (null se não preenchido)
    $fmt = fn(?string $d) => $d ? (new DateTime($d))->format('H:i') : null;

    $resultado[] = [
        'id'              => $id,
        'nome_cliente'    => $p['nome_cliente'],
        'total'           => $p['total'],
        'total_fmt'       => 'R$ ' . number_format((float)$p['total'], 2, ',', '.'),
        'status'          => $p['status'],
        'status_label'    => $labels[$p['status']] ?? $p['status'],
        'criado_em'       => $p['criado_em'],
        'criado_em_fmt'   => $dt->format('H:i'),
        'itens'           => $itens_por_pedido[$id] ?? [],
        // Rastreabilidade — PRD-010
        'pago_por'        => $p['pago_por'],
        'pago_em_fmt'     => $fmt($p['pago_em']),
        'preparado_por'   => $p['preparado_por'],
        'preparado_em_fmt'=> $fmt($p['preparado_em']),
        'cancelado_por'   => $p['cancelado_por'],
        'cancelado_em_fmt'=> $fmt($p['cancelado_em']),
    ];
}
```

**Arquivo completo após as alterações:**
```php
<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

sessao_iniciar();
requer_login();

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$somente_abertos = (get('somente_abertos', '1') === '1');
$status_abertos  = ['aberto', 'pago', 'em_preparo', 'pronto'];

$colunas = "id, nome_cliente, total, status, criado_em,
            pago_por, pago_em, preparado_por, preparado_em, cancelado_por, cancelado_em";

if ($somente_abertos) {
    $marks = implode(',', array_fill(0, count($status_abertos), '?'));
    $stmt  = db()->prepare(
        "SELECT $colunas FROM pedidos
         WHERE status IN ($marks)
         ORDER BY criado_em ASC"
    );
    $stmt->execute($status_abertos);
} else {
    $stmt = db()->query(
        "SELECT $colunas FROM pedidos ORDER BY criado_em ASC"
    );
}

$pedidos = $stmt->fetchAll(PDO::FETCH_ASSOC);

$labels = [
    'aberto'     => 'Aberto',
    'pago'       => 'Pago',
    'em_preparo' => 'Em preparo',
    'pronto'     => 'Pronto',
    'entregue'   => 'Entregue',
    'cancelado'  => 'Cancelado',
];

// Busca itens em uma única query (evita N+1)
$ids_pedidos      = array_column($pedidos, 'id');
$itens_por_pedido = [];

if (!empty($ids_pedidos)) {
    $marks_itens = implode(',', array_fill(0, count($ids_pedidos), '?'));
    $stmt_itens  = db()->prepare(
        "SELECT pedido_id, nome_produto, quantidade, subtotal
         FROM pedido_itens
         WHERE pedido_id IN ($marks_itens)
         ORDER BY pedido_id ASC, id ASC"
    );
    $stmt_itens->execute($ids_pedidos);
    $todos_itens = $stmt_itens->fetchAll(PDO::FETCH_ASSOC);

    foreach ($todos_itens as $item) {
        $item['subtotal_fmt'] = 'R$ ' . number_format((float)$item['subtotal'], 2, ',', '.');
        $itens_por_pedido[(int)$item['pedido_id']][] = $item;
    }
}

$resultado = [];
foreach ($pedidos as $p) {
    $id  = (int)$p['id'];
    $dt  = new DateTime($p['criado_em']);
    $fmt = fn(?string $d) => $d ? (new DateTime($d))->format('H:i') : null;

    $resultado[] = [
        'id'               => $id,
        'nome_cliente'     => $p['nome_cliente'],
        'total'            => $p['total'],
        'total_fmt'        => 'R$ ' . number_format((float)$p['total'], 2, ',', '.'),
        'status'           => $p['status'],
        'status_label'     => $labels[$p['status']] ?? $p['status'],
        'criado_em'        => $p['criado_em'],
        'criado_em_fmt'    => $dt->format('H:i'),
        'itens'            => $itens_por_pedido[$id] ?? [],
        'pago_por'         => $p['pago_por'],
        'pago_em_fmt'      => $fmt($p['pago_em']),
        'preparado_por'    => $p['preparado_por'],
        'preparado_em_fmt' => $fmt($p['preparado_em']),
        'cancelado_por'    => $p['cancelado_por'],
        'cancelado_em_fmt' => $fmt($p['cancelado_em']),
    ];
}

echo json_encode($resultado, JSON_UNESCAPED_UNICODE);
```

---

### `src/assets/js/app.js`

Duas alterações no store `painel`:

**1. Adicionar propriedade `perfil`** (logo abaixo de `somente_abertos`):
```javascript
// Antes:
Alpine.store('painel', {
    pedidos:         [],
    somente_abertos: true,

// Depois:
Alpine.store('painel', {
    pedidos:         [],
    somente_abertos: true,
    perfil:          '',   // preenchido pelo painel/index.php via x-init
```

**2. Atualizar o método `cancelar`** — trocar `nome_cliente` pelo número do pedido na mensagem:
```javascript
// Antes:
async cancelar(id, nome_cliente) {
    if (!confirm('Cancelar o pedido de ' + nome_cliente + '?\nEsta ação não pode ser desfeita.')) return;

// Depois:
async cancelar(id, numero) {
    if (!confirm('Cancelar o Pedido #' + numero + '?\nEsta ação não pode ser desfeita.')) return;
```

---

### `src/painel/index.php`

Substituição completa. Mudanças em relação ao SPEC-005:
- `x-init` injeta o perfil do usuário no store
- Botões "Pago" e "Cancelar" têm `:disabled` baseado no perfil
- Botão "Pago" exige confirmação via `confirm()` inline
- Badge "Em preparo" exibe nome do responsável abaixo
- Detalhes expandidos mostram histórico de rastreabilidade

```php
<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

sessao_iniciar();
requer_login();

$usuario   = usuario_logado();
$perfil    = $usuario['perfil'];    // 'administrador' | 'atendente'
$eh_admin  = $perfil === 'administrador';

$pageTitle = 'Painel de Atendimento';
require_once __DIR__ . '/../templates/header.php';
?>

<div
  class="painel-wrapper"
  x-data
  x-init="$store.painel.perfil = <?= json_encode($perfil) ?>; $store.painel.iniciar()"
>

  <div class="painel-header">
    <h1>Pedidos</h1>
    <label class="filtro-toggle">
      <input
        type="checkbox"
        x-model="$store.painel.somente_abertos"
        @change="$store.painel.carregar()"
      >
      Somente abertos
    </label>
  </div>

  <div class="painel-vazio" x-show="$store.painel.pedidos.length === 0" x-cloak>
    <p>Nenhum pedido encontrado.</p>
    <p style="font-size: var(--font-size-sm); margin-top: var(--spacing-xs);">
      Atualizando a cada 10 segundos...
    </p>
  </div>

  <div class="pedido-lista">
    <template x-for="pedido in $store.painel.pedidos" :key="pedido.id">
      <div
        class="pedido-card"
        :class="{ 'pedido-card--novo': $store.painel.eRecente(pedido.criado_em) }"
        x-data="{ expandido: false }"
      >

        <!-- Cabeçalho clicável -->
        <div class="pedido-card__header" @click="expandido = !expandido">
          <span class="pedido-card__num" x-text="'#' + pedido.id"></span>

          <div class="pedido-card__info">
            <span class="pedido-card__nome" x-text="pedido.nome_cliente"></span>
            <span class="pedido-card__hora"  x-text="pedido.criado_em_fmt"></span>
          </div>

          <div class="pedido-card__right">
            <div class="pedido-card__status-grupo">
              <span
                class="badge"
                :class="'badge--' + pedido.status"
                x-text="pedido.status_label"
              ></span>
              <!-- Nome do responsável abaixo do badge "Em preparo" -->
              <span
                class="badge-responsavel"
                x-show="pedido.status === 'em_preparo' && pedido.preparado_por"
                x-text="pedido.preparado_por"
              ></span>
            </div>
            <span class="pedido-card__total"   x-text="pedido.total_fmt"></span>
            <span class="pedido-card__chevron" x-text="expandido ? '▲' : '▼'"></span>
          </div>
        </div>

        <!-- Detalhes (expandido) -->
        <div class="pedido-card__detalhes" x-show="expandido">

          <!-- Itens do pedido -->
          <div class="pedido-itens">
            <template x-for="(item, idx) in pedido.itens" :key="idx">
              <div class="pedido-item">
                <span class="pedido-item__nome" x-text="item.nome_produto"></span>
                <span class="pedido-item__qty"  x-text="'x' + item.quantidade"></span>
                <span class="pedido-item__sub"  x-text="item.subtotal_fmt"></span>
              </div>
            </template>
          </div>

          <!-- Histórico de rastreabilidade -->
          <div
            class="pedido-historico"
            x-show="pedido.pago_por || pedido.preparado_por || pedido.cancelado_por"
          >
            <p class="pedido-historico__titulo">Histórico</p>
            <template x-if="pedido.pago_por">
              <p class="pedido-historico__linha">
                ✓ Pago por <strong x-text="pedido.pago_por"></strong>
                <span x-text="pedido.pago_em_fmt ? ' às ' + pedido.pago_em_fmt : ''"></span>
              </p>
            </template>
            <template x-if="pedido.preparado_por">
              <p class="pedido-historico__linha">
                ✓ Em preparo por <strong x-text="pedido.preparado_por"></strong>
                <span x-text="pedido.preparado_em_fmt ? ' às ' + pedido.preparado_em_fmt : ''"></span>
              </p>
            </template>
            <template x-if="pedido.cancelado_por">
              <p class="pedido-historico__linha pedido-historico__linha--cancelado">
                ✗ Cancelado por <strong x-text="pedido.cancelado_por"></strong>
                <span x-text="pedido.cancelado_em_fmt ? ' às ' + pedido.cancelado_em_fmt : ''"></span>
              </p>
            </template>
          </div>

          <!-- Ações por status -->
          <div class="pedido-card__acoes">

            <template x-if="pedido.status === 'aberto'">
              <div class="acoes-grupo">
                <button
                  class="btn-status btn-pago"
                  :disabled="$store.painel.perfil === 'atendente'"
                  @click="confirm('Confirmar pagamento do Pedido #' + pedido.id + '?') && $store.painel.avancarStatus(pedido.id, 'pago')"
                >Pago</button>
                <button class="btn-status btn-preparo"
                  @click="$store.painel.avancarStatus(pedido.id, 'em_preparo')">Em preparo</button>
                <button class="btn-status btn-pronto"
                  @click="$store.painel.avancarStatus(pedido.id, 'pronto')">Pronto</button>
                <button class="btn-status btn-entregue"
                  @click="$store.painel.avancarStatus(pedido.id, 'entregue')">Entregue</button>
                <button
                  class="btn-cancelar"
                  :disabled="$store.painel.perfil === 'atendente'"
                  @click="$store.painel.cancelar(pedido.id, pedido.id)"
                >Cancelar</button>
              </div>
            </template>

            <template x-if="pedido.status === 'pago'">
              <div class="acoes-grupo">
                <button class="btn-status btn-preparo"
                  @click="$store.painel.avancarStatus(pedido.id, 'em_preparo')">Em preparo</button>
                <button class="btn-status btn-pronto"
                  @click="$store.painel.avancarStatus(pedido.id, 'pronto')">Pronto</button>
                <button class="btn-status btn-entregue"
                  @click="$store.painel.avancarStatus(pedido.id, 'entregue')">Entregue</button>
                <button
                  class="btn-cancelar"
                  :disabled="$store.painel.perfil === 'atendente'"
                  @click="$store.painel.cancelar(pedido.id, pedido.id)"
                >Cancelar</button>
              </div>
            </template>

            <template x-if="pedido.status === 'em_preparo'">
              <div class="acoes-grupo">
                <button class="btn-status btn-pronto"
                  @click="$store.painel.avancarStatus(pedido.id, 'pronto')">Pronto</button>
                <button class="btn-status btn-entregue"
                  @click="$store.painel.avancarStatus(pedido.id, 'entregue')">Entregue</button>
                <button
                  class="btn-cancelar"
                  :disabled="$store.painel.perfil === 'atendente'"
                  @click="$store.painel.cancelar(pedido.id, pedido.id)"
                >Cancelar</button>
              </div>
            </template>

            <template x-if="pedido.status === 'pronto'">
              <div class="acoes-grupo">
                <button class="btn-status btn-entregue"
                  @click="$store.painel.avancarStatus(pedido.id, 'entregue')">Entregue</button>
                <button
                  class="btn-cancelar"
                  :disabled="$store.painel.perfil === 'atendente'"
                  @click="$store.painel.cancelar(pedido.id, pedido.id)"
                >Cancelar</button>
              </div>
            </template>

            <template x-if="pedido.status === 'entregue'">
              <div class="acoes-concluido">✓ Pedido entregue</div>
            </template>

            <template x-if="pedido.status === 'cancelado'">
              <div class="acoes-concluido acoes-concluido--cancelado">✗ Pedido cancelado</div>
            </template>

          </div>
        </div>

      </div>
    </template>
  </div>

</div>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>
```

---

### `src/assets/css/app.css`

Adicionar ao final do arquivo os estilos dos novos elementos.

```css
/* ============================================================
   Rastreabilidade do Painel — PRD-010
   ============================================================ */

/* Nome do responsável abaixo do badge "Em preparo" na lista */
.pedido-card__status-grupo {
  display:        flex;
  flex-direction: column;
  align-items:    flex-end;
  gap:            2px;
}

.badge-responsavel {
  font-size:   11px;
  color:       var(--color-text-muted);
  font-style:  italic;
  line-height: 1;
}

/* Histórico no detalhe expandido */
.pedido-historico {
  margin:        var(--spacing-sm) 0;
  padding:       var(--spacing-sm) var(--spacing-md);
  background:    var(--color-bg);
  border-radius: var(--border-radius-sm);
  border-left:   3px solid var(--color-border);
}

.pedido-historico__titulo {
  font-size:     var(--font-size-sm);
  font-weight:   var(--font-weight-bold);
  color:         var(--color-text-muted);
  margin-bottom: var(--spacing-xs);
}

.pedido-historico__linha {
  font-size:  var(--font-size-sm);
  color:      var(--color-text);
  margin:     2px 0;
}

.pedido-historico__linha--cancelado {
  color: var(--color-danger);
}

/* Botão desabilitado para atendente */
.btn-status:disabled,
.btn-cancelar:disabled {
  opacity:       0.4;
  cursor:        not-allowed;
  pointer-events: none;
}
```

---

## Checklist de Implementação

### Banco de dados
- [ ] Criar `db/migrations/008_alter_pedidos_responsaveis.sql`
- [ ] Rodar migration em dev: `php db/migrate.php`
- [ ] Confirmar as 6 novas colunas na tabela `pedidos`

### Arquivos PHP
- [ ] Substituir `src/painel/acao.php` pela versão completa acima
- [ ] Substituir `src/api/pedidos.php` pela versão completa acima

### JavaScript
- [ ] Adicionar `perfil: ''` ao store `painel` em `src/assets/js/app.js`
- [ ] Atualizar `cancelar(id, nome_cliente)` → `cancelar(id, numero)` no mesmo store

### Template
- [ ] Substituir `src/painel/index.php` pela versão completa acima

### CSS
- [ ] Adicionar estilos de rastreabilidade ao final de `src/assets/css/app.css`

---

## Critérios de Aceite

### Controle de acesso
- [ ] Logado como Atendente: botão "Pago" visível, mas não clicável (`disabled`)
- [ ] Logado como Atendente: botão "Cancelar" visível, mas não clicável (`disabled`)
- [ ] Logado como Administrador: todos os botões funcionam normalmente

### Confirmação
- [ ] Clicar em "Pago" (admin) exibe: *"Confirmar pagamento do Pedido #N?"*
- [ ] Clicar em "Cancelar" (admin) exibe: *"Cancelar o Pedido #N? Esta ação não pode ser desfeita."*
- [ ] Ao clicar em "Cancelar" no confirm, o status não é alterado

### Rastreabilidade — lista
- [ ] Pedido com status "Em preparo" exibe o nome do responsável abaixo do badge na lista

### Rastreabilidade — detalhe
- [ ] Expandir um pedido pago exibe: "✓ Pago por [Nome] às HH:MM"
- [ ] Expandir um pedido em preparo exibe: "✓ Em preparo por [Nome] às HH:MM"
- [ ] Expandir um pedido cancelado exibe: "✗ Cancelado por [Nome] às HH:MM"
- [ ] Se um usuário for desativado após executar a ação, o nome registrado permanece correto

---

## Histórico

| Data | Evento |
|------|--------|
| 2026-05-22 | SPEC criado (v1.0) — substitui regra de cancelamento do SPEC-005 |
