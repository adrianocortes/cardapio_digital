# SPEC-005 — Sprint 4: Painel de Atendimento

- **Status:** Pronto para implementação
- **Data:** 2026-05-17
- **Depende de:** SPEC-004 (Sprint 3 — pedidos implementados e tabelas criadas)
- **Entregável:** Atendente acompanha a fila de pedidos em tempo real, avança status e cancela pedidos pelo celular

---

## Decisões Arquiteturais desta Sprint

| Tema | Decisão |
|------|---------|
| Dispositivo do atendente | Mobile-first (celular) |
| Visualização dos itens | Card resumido → toque para expandir inline |
| Polling | `fetch()` JavaScript a cada 10s — **não** reload completo |
| Motivo do fetch (não reload) | Destaque visual de novos pedidos exige saber quais IDs são novos sem piscar a página |
| Detecção de novos pedidos | JS mantém lista de IDs já vistos; IDs novos no retorno do fetch recebem classe CSS por 3s |
| UX de status | Botões explícitos por destino; pode pular etapas |
| Cancelamento | `confirm()` nativo do browser; sem motivo |
| Endpoint de dados | `GET /api/pedidos` → retorna JSON (novidade: primeiro endpoint JSON do projeto) |
| Endpoint de ações | `POST /painel/acao` → recebe `pedido_id` + `novo_status` + CSRF |
| Reatividade do painel | Alpine.js store `painel` adicionado ao `app.js` existente |
| Fluxo de status | `Aberto → Pago → Em preparo → Pronto → Entregue` / `Cancelado` |

---

## Fluxo de Status

```
Aberto ──→ Pago ──→ Em preparo ──→ Pronto ──→ Entregue
   ↑          ↑          ↑            ↑
   └──────────┴──────────┴────────────┘  (pode pular etapas)
   
   Qualquer status não-finalizado pode ir para Cancelado
   Entregue e Cancelado são terminais (sem ações disponíveis)
```

---

## Pré-requisitos

- Sprint 3 implementada (tabelas `pedidos` e `pedido_itens` existem)
- `app.js` já tem o store `carrinho` do Alpine.js (ver SPEC-004)

---

## 1. Banco de Dados

### `db/migrations/006_alter_pedidos_status.sql`

A tabela `pedidos` da Sprint 3 não inclui os status `pago` e `cancelado`. Esta migration os adiciona:

```sql
-- Migration 006: Adiciona status 'pago' e 'cancelado' à tabela pedidos
-- Sprint 4 — Painel de Atendimento
-- Data: 2026-05-17

ALTER TABLE `pedidos`
  MODIFY COLUMN `status`
    ENUM('aberto','pago','em_preparo','pronto','entregue','cancelado')
    NOT NULL DEFAULT 'aberto';
```

> **Por que ALTER e não CREATE?** A tabela já existe desde a Sprint 3. Esta migration só altera o ENUM.
> MariaDB permite adicionar valores ao ENUM via ALTER sem recriar a tabela ou perder dados.

### Aplicar

```bash
php /var/www/pontoarabe/db/migrate.php
```

Saída esperada:
```
  [ok]  001_create_usuarios.sql
  [ok]  002_seed_admin_user.sql
  [ok]  003_create_produtos.sql
  [ok]  004_create_pedidos.sql
  [ok]  005_create_pedido_itens.sql
  [run] 006_alter_pedidos_status.sql ... aplicado.
```

---

## 2. Estrutura de Arquivos

```
db/migrations/
  006_alter_pedidos_status.sql        ← CRIAR

src/
  api/                                ← CRIAR PASTA
    pedidos.php                       ← CRIAR (endpoint JSON para polling)
  painel/
    index.php                         ← SUBSTITUIR (era placeholder)
    acao.php                          ← CRIAR (endpoint POST para mudar status)
  .htaccess                           ← MODIFICAR (2 novas rotas)
  assets/
    css/
      app.css                         ← MODIFICAR (estilos do painel)
    js/
      app.js                          ← MODIFICAR (adicionar store 'painel')
```

---

## 3. Modificações em Arquivos Existentes

### 3.1 `src/.htaccess` — Adicionar 2 novas rotas

Inserir **antes** da linha do `painel` existente:

```apache
RewriteRule ^api/pedidos$   api/pedidos.php [L]
RewriteRule ^painel/acao$   painel/acao.php [L]
```

O arquivo ficará com estas rotas na sequência:

```apache
RewriteRule ^api/pedidos$   api/pedidos.php [L]
RewriteRule ^painel/acao$   painel/acao.php [L]
RewriteRule ^painel$        painel/index.php [L]
```

### 3.2 `src/assets/js/app.js` — Adicionar store `painel`

**Não apagar o store `carrinho`.** Adicionar o bloco abaixo, **dentro** do mesmo `addEventListener('alpine:init', ...)`, após o `Alpine.store('carrinho', { ... })`:

```javascript
  // ── Store do Painel de Atendimento ───────────────────────
  // Usado somente em src/painel/index.php
  // Nas páginas públicas este store existe mas nunca é inicializado

  Alpine.store('painel', {

    pedidos:       [],
    somente_abertos: true,
    ids_novos:     [],       // IDs com destaque ativo (classe CSS de highlight)
    _ids_vistos:   [],       // Todos os IDs já recebidos — persiste entre polls

    // ── Detecção de novos pedidos ──────────────────────────

    eNovo(id) {
      return this.ids_novos.includes(id);
    },

    _registrarNovos(pedidos) {
      const novos = pedidos
        .filter(p => !this._ids_vistos.includes(p.id))
        .map(p => p.id);

      if (novos.length === 0) return;

      // Marca como vistos
      novos.forEach(id => this._ids_vistos.push(id));

      // Adiciona ao highlight
      this.ids_novos = [...this.ids_novos, ...novos];

      // Remove o highlight após 3 segundos
      setTimeout(() => {
        this.ids_novos = this.ids_novos.filter(id => !novos.includes(id));
      }, 3000);
    },

    // ── Polling ───────────────────────────────────────────

    async carregar() {
      try {
        const url = '/api/pedidos?somente_abertos=' + (this.somente_abertos ? '1' : '0');
        const resp = await fetch(url);
        if (!resp.ok) return;
        const data = await resp.json();
        this._registrarNovos(data);
        this.pedidos = data;
      } catch (_) {
        // Falha de rede — tenta no próximo intervalo
      }
    },

    iniciar() {
      this.carregar();
      setInterval(() => this.carregar(), 10000);
    },

    // ── Ações de status ───────────────────────────────────

    async avancarStatus(id, novo_status) {
      await this._postAcao(id, novo_status);
      await this.carregar();
    },

    async cancelar(id, nome_cliente) {
      if (!confirm('Cancelar o pedido de ' + nome_cliente + '?\nEsta ação não pode ser desfeita.')) return;
      await this._postAcao(id, 'cancelado');
      await this.carregar();
    },

    async _postAcao(id, novo_status) {
      const fd = new FormData();
      fd.append('pedido_id',   id);
      fd.append('novo_status', novo_status);
      fd.append('csrf_token',  document.querySelector('meta[name="csrf-token"]').content);
      try {
        await fetch('/painel/acao', { method: 'POST', body: fd });
      } catch (_) {
        // Silencia — o próximo poll vai mostrar o estado real
      }
    },

  });
```

O arquivo completo ficará assim:

```javascript
document.addEventListener('alpine:init', () => {

  Alpine.store('carrinho', {
    // ... (conteúdo completo do SPEC-004, não alterar)
  });

  Alpine.store('painel', {
    // ... (código acima)
  });

});
```

### 3.3 `src/assets/css/app.css` — Adicionar ao final

```css
/* ── Painel de Atendimento ────────────────────────────────── */

.painel-wrapper {
  padding-bottom: var(--spacing-xl);
}

.painel-header {
  display:         flex;
  justify-content: space-between;
  align-items:     center;
  margin-bottom:   var(--spacing-md);
  gap:             var(--spacing-md);
}

.painel-header h1 {
  margin: 0;
}

/* Filtro toggle */
.filtro-toggle {
  display:     flex;
  align-items: center;
  gap:         var(--spacing-xs);
  cursor:      pointer;
  font-size:   var(--font-size-sm);
  font-weight: var(--font-weight-bold);
  white-space: nowrap;
}

/* Estado vazio */
.painel-vazio {
  text-align:  center;
  padding:     var(--spacing-xl) var(--spacing-md);
  color:       var(--color-text-muted);
}

/* Card de pedido */
.pedido-card {
  background:    var(--color-bg-card);
  border:        2px solid var(--color-border);
  border-radius: var(--border-radius);
  margin-bottom: var(--spacing-sm);
  overflow:      hidden;
  transition:    border-color 0.5s, box-shadow 0.5s;
}

/* Destaque de novo pedido — pisca por 3s via animation */
@keyframes novo-pedido {
  0%   { border-color: var(--color-primary); box-shadow: 0 0 0 4px rgba(124,150,143,0.35); }
  70%  { border-color: var(--color-primary); box-shadow: 0 0 0 4px rgba(124,150,143,0.1); }
  100% { border-color: var(--color-border);  box-shadow: none; }
}

.pedido-card--novo {
  animation: novo-pedido 3s ease-out forwards;
}

/* Cabeçalho do card (clicável) */
.pedido-card__header {
  display:     flex;
  align-items: center;
  gap:         var(--spacing-sm);
  padding:     var(--spacing-md);
  cursor:      pointer;
  user-select: none;
}

.pedido-card__num {
  font-size:   var(--font-size-xl);
  font-weight: var(--font-weight-bold);
  color:       var(--color-primary);
  min-width:   3rem;
}

.pedido-card__info {
  flex:           1;
  display:        flex;
  flex-direction: column;
  gap:            2px;
}

.pedido-card__nome {
  font-weight: var(--font-weight-bold);
}

.pedido-card__hora {
  font-size: var(--font-size-sm);
  color:     var(--color-text-muted);
}

.pedido-card__right {
  display:         flex;
  flex-direction:  column;
  align-items:     flex-end;
  gap:             4px;
}

.pedido-card__total {
  font-weight: var(--font-weight-bold);
  font-size:   var(--font-size-sm);
}

.pedido-card__chevron {
  font-size: 10px;
  color:     var(--color-text-muted);
}

/* Detalhes (expand) */
.pedido-card__detalhes {
  border-top: 1px solid var(--color-border);
  padding:    var(--spacing-md);
}

/* Itens do pedido */
.pedido-itens {
  margin-bottom: var(--spacing-md);
}

.pedido-item {
  display:         flex;
  justify-content: space-between;
  align-items:     center;
  padding:         6px 0;
  border-bottom:   1px solid var(--color-border);
  gap:             var(--spacing-sm);
}

.pedido-item:last-child { border-bottom: none; }

.pedido-item__nome { flex: 1; }
.pedido-item__qty  { color: var(--color-text-muted); font-size: var(--font-size-sm); }
.pedido-item__sub  { font-weight: var(--font-weight-bold); white-space: nowrap; }

/* Botões de ação */
.pedido-card__acoes {
  border-top:  1px solid var(--color-border);
  padding-top: var(--spacing-sm);
}

.acoes-grupo {
  display:   flex;
  flex-wrap: wrap;
  gap:       var(--spacing-xs);
}

.btn-status {
  font-size:     var(--font-size-sm);
  padding:       6px 14px;
  border:        none;
  border-radius: var(--border-radius);
  cursor:        pointer;
  font-weight:   var(--font-weight-bold);
  color:         #fff;
  line-height:   1.2;
}

.btn-pago     { background: #3B82F6; }
.btn-pago:hover { background: #2563EB; }

.btn-preparo  { background: #F59E0B; }
.btn-preparo:hover { background: #D97706; }

.btn-pronto   { background: #10B981; }
.btn-pronto:hover { background: #059669; }

.btn-entregue { background: #065F46; }
.btn-entregue:hover { background: #064E3B; }

.btn-cancelar {
  background:    transparent;
  border:        1px solid #EF4444;
  color:         #EF4444;
  font-size:     var(--font-size-sm);
  padding:       6px 14px;
  border-radius: var(--border-radius);
  cursor:        pointer;
  font-weight:   var(--font-weight-bold);
  line-height:   1.2;
}

.btn-cancelar:hover {
  background: #FEF2F2;
}

.acoes-concluido {
  font-size: var(--font-size-sm);
  color:     var(--color-text-muted);
  padding:   var(--spacing-xs) 0;
  font-weight: var(--font-weight-bold);
}

.acoes-concluido--cancelado {
  color: #EF4444;
}

/* Badges de status — extensão dos badges globais */
.badge--aberto     { background: #F3F4F6; color: #374151; }
.badge--pago       { background: #DBEAFE; color: #1E40AF; }
.badge--em_preparo { background: #FEF3C7; color: #92400E; }
.badge--pronto     { background: #D1FAE5; color: #065F46; }
.badge--entregue   { background: #D1FAE5; color: #065F46; opacity: 0.7; }
.badge--cancelado  { background: #FEE2E2; color: #991B1B; }
```

---

## 4. Novos Arquivos

### 4.1 `src/api/pedidos.php` — Endpoint JSON para polling

Este é o primeiro endpoint que retorna JSON no projeto. O JavaScript do painel chama este endpoint a cada 10 segundos.

```php
<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/db.php';

sessao_iniciar();
requer_login();  // Sessão obrigatória — painel não é público

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');  // Garante que o browser não cacheia

$somente_abertos = (get('somente_abertos', '1') === '1');

// Status considerados "abertos" (em andamento)
$status_abertos = ['aberto', 'pago', 'em_preparo', 'pronto'];

if ($somente_abertos) {
    $marks = implode(',', array_fill(0, count($status_abertos), '?'));
    $stmt  = db()->prepare(
        "SELECT id, nome_cliente, total, status, criado_em
         FROM pedidos
         WHERE status IN ($marks)
         ORDER BY criado_em ASC"
    );
    $stmt->execute($status_abertos);
} else {
    $stmt = db()->query(
        'SELECT id, nome_cliente, total, status, criado_em
         FROM pedidos
         ORDER BY criado_em ASC'
    );
}

$pedidos = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Mapas de label legível para cada status
$labels = [
    'aberto'     => 'Aberto',
    'pago'       => 'Pago',
    'em_preparo' => 'Em preparo',
    'pronto'     => 'Pronto',
    'entregue'   => 'Entregue',
    'cancelado'  => 'Cancelado',
];

// Busca os itens de cada pedido em uma única query (mais eficiente que N+1)
$ids_pedidos = array_column($pedidos, 'id');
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

// Monta o array de resposta
$resultado = [];
foreach ($pedidos as $p) {
    $id = (int)$p['id'];
    $dt = new DateTime($p['criado_em']);

    $resultado[] = [
        'id'           => $id,
        'nome_cliente' => $p['nome_cliente'],
        'total'        => $p['total'],
        'total_fmt'    => 'R$ ' . number_format((float)$p['total'], 2, ',', '.'),
        'status'       => $p['status'],
        'status_label' => $labels[$p['status']] ?? $p['status'],
        'criado_em'    => $p['criado_em'],
        'criado_em_fmt'=> $dt->format('H:i'),   // ex: "21:42"
        'itens'        => $itens_por_pedido[$id] ?? [],
    ];
}

echo json_encode($resultado, JSON_UNESCAPED_UNICODE);
```

> **Nota N+1:** A query de itens usa `IN (id1, id2, ...)` buscando todos de uma vez — não faz uma query por pedido. Isso é importante para performance quando há muitos pedidos abertos.

---

### 4.2 `src/painel/acao.php` — Endpoint POST para mudança de status

```php
<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/db.php';

sessao_iniciar();
requer_login();

header('Content-Type: application/json; charset=utf-8');

// Só aceita POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['erro' => 'Método não permitido']);
    exit;
}

csrf_verificar();

$pedido_id   = (int)post('pedido_id');
$novo_status = post('novo_status');

// Validação de entrada
$status_validos = ['pago', 'em_preparo', 'pronto', 'entregue', 'cancelado'];

if ($pedido_id <= 0 || !in_array($novo_status, $status_validos, true)) {
    http_response_code(400);
    echo json_encode(['erro' => 'Dados inválidos']);
    exit;
}

// Verificar se o pedido existe e não está em status terminal
$stmt = db()->prepare('SELECT status FROM pedidos WHERE id = ? LIMIT 1');
$stmt->execute([$pedido_id]);
$pedido = $stmt->fetch();

if (!$pedido) {
    http_response_code(404);
    echo json_encode(['erro' => 'Pedido não encontrado']);
    exit;
}

// Impede alterar um pedido já finalizado
if (in_array($pedido['status'], ['entregue', 'cancelado'])) {
    http_response_code(409);
    echo json_encode(['erro' => 'Pedido já finalizado — não pode ser alterado']);
    exit;
}

// Atualiza
$stmt = db()->prepare('UPDATE pedidos SET status = ? WHERE id = ?');
$stmt->execute([$novo_status, $pedido_id]);

echo json_encode(['ok' => true, 'novo_status' => $novo_status]);
```

---

### 4.3 `src/painel/index.php` — Painel principal (substituir o placeholder)

```php
<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

sessao_iniciar();
requer_login();

$pageTitle = 'Painel de Atendimento';
require_once __DIR__ . '/../templates/header.php';
?>

<div class="painel-wrapper" x-data x-init="$store.painel.iniciar()">

  <!-- Cabeçalho -->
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

  <!-- Estado vazio -->
  <div class="painel-vazio" x-show="$store.painel.pedidos.length === 0" x-cloak>
    <p>Nenhum pedido encontrado.</p>
    <p style="font-size: var(--font-size-sm); margin-top: var(--spacing-xs);">
      Atualizando a cada 10 segundos...
    </p>
  </div>

  <!-- Lista de pedidos -->
  <div class="pedido-lista">
    <template x-for="pedido in $store.painel.pedidos" :key="pedido.id">
      <div
        class="pedido-card"
        :class="{ 'pedido-card--novo': $store.painel.eNovo(pedido.id) }"
        x-data="{ expandido: false }"
      >

        <!-- Cabeçalho clicável (resumo) -->
        <div class="pedido-card__header" @click="expandido = !expandido">

          <span class="pedido-card__num" x-text="'#' + pedido.id"></span>

          <div class="pedido-card__info">
            <span class="pedido-card__nome" x-text="pedido.nome_cliente"></span>
            <span class="pedido-card__hora"  x-text="pedido.criado_em_fmt"></span>
          </div>

          <div class="pedido-card__right">
            <span
              class="badge"
              :class="'badge--' + pedido.status"
              x-text="pedido.status_label"
            ></span>
            <span class="pedido-card__total"   x-text="pedido.total_fmt"></span>
            <span class="pedido-card__chevron" x-text="expandido ? '▲' : '▼'"></span>
          </div>

        </div>

        <!-- Detalhes do pedido (expandido) -->
        <div class="pedido-card__detalhes" x-show="expandido">

          <!-- Itens -->
          <div class="pedido-itens">
            <template x-for="(item, idx) in pedido.itens" :key="idx">
              <div class="pedido-item">
                <span class="pedido-item__nome" x-text="item.nome_produto"></span>
                <span class="pedido-item__qty"  x-text="'x' + item.quantidade"></span>
                <span class="pedido-item__sub"  x-text="item.subtotal_fmt"></span>
              </div>
            </template>
          </div>

          <!-- Ações de status -->
          <div class="pedido-card__acoes">

            <!-- ABERTO: pode ir para Pago, Em preparo, Pronto, Entregue ou Cancelar -->
            <template x-if="pedido.status === 'aberto'">
              <div class="acoes-grupo">
                <button class="btn-status btn-pago"
                  @click="$store.painel.avancarStatus(pedido.id, 'pago')">
                  Pago
                </button>
                <button class="btn-status btn-preparo"
                  @click="$store.painel.avancarStatus(pedido.id, 'em_preparo')">
                  Em preparo
                </button>
                <button class="btn-status btn-pronto"
                  @click="$store.painel.avancarStatus(pedido.id, 'pronto')">
                  Pronto
                </button>
                <button class="btn-status btn-entregue"
                  @click="$store.painel.avancarStatus(pedido.id, 'entregue')">
                  Entregue
                </button>
                <button class="btn-cancelar"
                  @click="$store.painel.cancelar(pedido.id, pedido.nome_cliente)">
                  Cancelar
                </button>
              </div>
            </template>

            <!-- PAGO: pode ir para Em preparo, Pronto, Entregue ou Cancelar -->
            <template x-if="pedido.status === 'pago'">
              <div class="acoes-grupo">
                <button class="btn-status btn-preparo"
                  @click="$store.painel.avancarStatus(pedido.id, 'em_preparo')">
                  Em preparo
                </button>
                <button class="btn-status btn-pronto"
                  @click="$store.painel.avancarStatus(pedido.id, 'pronto')">
                  Pronto
                </button>
                <button class="btn-status btn-entregue"
                  @click="$store.painel.avancarStatus(pedido.id, 'entregue')">
                  Entregue
                </button>
                <button class="btn-cancelar"
                  @click="$store.painel.cancelar(pedido.id, pedido.nome_cliente)">
                  Cancelar
                </button>
              </div>
            </template>

            <!-- EM PREPARO: pode ir para Pronto, Entregue ou Cancelar -->
            <template x-if="pedido.status === 'em_preparo'">
              <div class="acoes-grupo">
                <button class="btn-status btn-pronto"
                  @click="$store.painel.avancarStatus(pedido.id, 'pronto')">
                  Pronto
                </button>
                <button class="btn-status btn-entregue"
                  @click="$store.painel.avancarStatus(pedido.id, 'entregue')">
                  Entregue
                </button>
                <button class="btn-cancelar"
                  @click="$store.painel.cancelar(pedido.id, pedido.nome_cliente)">
                  Cancelar
                </button>
              </div>
            </template>

            <!-- PRONTO: pode ir para Entregue ou Cancelar -->
            <template x-if="pedido.status === 'pronto'">
              <div class="acoes-grupo">
                <button class="btn-status btn-entregue"
                  @click="$store.painel.avancarStatus(pedido.id, 'entregue')">
                  Entregue
                </button>
                <button class="btn-cancelar"
                  @click="$store.painel.cancelar(pedido.id, pedido.nome_cliente)">
                  Cancelar
                </button>
              </div>
            </template>

            <!-- ENTREGUE: status terminal -->
            <template x-if="pedido.status === 'entregue'">
              <div class="acoes-concluido">✓ Pedido entregue</div>
            </template>

            <!-- CANCELADO: status terminal -->
            <template x-if="pedido.status === 'cancelado'">
              <div class="acoes-concluido acoes-concluido--cancelado">✗ Pedido cancelado</div>
            </template>

          </div><!-- /acoes -->
        </div><!-- /detalhes -->

      </div><!-- /pedido-card -->
    </template>
  </div><!-- /pedido-lista -->

</div><!-- /painel-wrapper -->

<?php require_once __DIR__ . '/../templates/footer.php'; ?>
```

---

## 5. Ordem de Implementação

| # | Ação | Arquivo |
|---|------|---------|
| 1 | Criar migration | `db/migrations/006_alter_pedidos_status.sql` |
| 2 | Aplicar migration | `php db/migrate.php` |
| 3 | Criar pasta `api/` | `mkdir src/api` |
| 4 | Criar endpoint JSON | `src/api/pedidos.php` |
| 5 | Criar endpoint de ações | `src/painel/acao.php` |
| 6 | Adicionar rotas | `src/.htaccess` |
| 7 | Adicionar store `painel` ao `app.js` | `src/assets/js/app.js` |
| 8 | Adicionar CSS do painel | `src/assets/css/app.css` |
| 9 | Substituir painel principal | `src/painel/index.php` |

---

## 6. Verificação de Sintaxe

```bash
cd /var/www/pontoarabe/src && php -l api/pedidos.php && php -l painel/acao.php && php -l painel/index.php
```

---

## 7. Teste Manual do Endpoint JSON

```bash
# Dentro do container, após logar pelo browser (para ter sessão):
# O endpoint exige sessão — testar via browser ou com cookie de sessão

# Alternativa: chamar diretamente e verificar se retorna JSON válido
curl -s http://localhost/api/pedidos | php -r "echo json_decode(file_get_contents('php://stdin')) ? 'JSON válido' : 'ERRO';"
```

> **Nota:** Sem sessão válida, o endpoint retorna redirect para `/login` (comportamento do `requer_login()`). Para testar no browser: logar em `/login` e depois abrir `/api/pedidos` na mesma aba.

---

## 8. Critérios de Aceite

### F1 — Lista e Polling

- [ ] Atendente acessa `/painel` após login e vê a lista de pedidos
- [ ] Pedidos aparecem em ordem crescente de horário (fila: mais antigos primeiro)
- [ ] A lista atualiza automaticamente a cada 10 segundos sem reload da página
- [ ] Um novo pedido feito pelo cliente aparece no painel em no máximo 10 segundos
- [ ] Novos pedidos recebem destaque visual (borda animada) por ~3 segundos
- [ ] Pedidos já vistos anteriormente não recebem destaque no próximo poll
- [ ] Atendente sem sessão que acessa `/painel` é redirecionado para `/login`
- [ ] Atendente sem sessão que chama `/api/pedidos` recebe redirect para login (não JSON)

### F2 — Detalhes do pedido

- [ ] Card exibe: número (#42), nome do cliente, horário, badge de status, total
- [ ] Toque/clique no card expande inline e exibe os itens com quantidade e subtotal
- [ ] Segundo toque recolhe o card
- [ ] Múltiplos cards podem estar expandidos simultaneamente

### F3 — Avançar status

- [ ] Status `aberto` exibe botões: [Pago] [Em preparo] [Pronto] [Entregue] [Cancelar]
- [ ] Status `pago` exibe botões: [Em preparo] [Pronto] [Entregue] [Cancelar]
- [ ] Status `em_preparo` exibe botões: [Pronto] [Entregue] [Cancelar]
- [ ] Status `pronto` exibe botões: [Entregue] [Cancelar]
- [ ] Status `entregue` exibe apenas "✓ Pedido entregue" (sem botões)
- [ ] Status `cancelado` exibe apenas "✗ Pedido cancelado" (sem botões)
- [ ] Clicar em qualquer botão de status atualiza no banco e recarrega a lista
- [ ] O badge do card reflete o novo status imediatamente após a ação

### F4 — Cancelamento

- [ ] Botão "Cancelar" abre `confirm()` com o nome do cliente
- [ ] Clicar "OK" cancela o pedido e ele some da lista (filtro somente abertos)
- [ ] Clicar "Cancelar" no `confirm()` não faz nada
- [ ] Um pedido `entregue` não pode ser cancelado (servidor retorna 409)

### F5 — Filtro

- [ ] Filtro "Somente abertos" está marcado por padrão
- [ ] Desmarcado, mostra pedidos entregues e cancelados também
- [ ] Alternar o filtro dispara nova chamada ao endpoint imediatamente

---

## 9. Comportamento com Múltiplos Atendentes

Dois atendentes podem usar o painel simultaneamente em celulares diferentes. Cada um faz poll independente. Se um atendente muda o status de um pedido, o outro verá a mudança no próximo poll (em até 10 segundos). Não há lock de pedido — a regra de "não pode alterar pedido já finalizado" no servidor previne conflitos de dupla entrega.

---

## 10. Reset antes de cada Evento

Executar no phpMyAdmin antes de iniciar um novo evento:

```sql
-- Limpa pedidos e itens — reinicia contador
TRUNCATE TABLE pedido_itens;
TRUNCATE TABLE pedidos;
```

Ou, para preservar histórico e apenas reiniciar numeração:

```sql
ALTER TABLE pedidos AUTO_INCREMENT = 1;
```

---

## 11. Nota sobre Atendente vs Administrador

Ambos os perfis têm acesso ao painel (`requer_login()` — não `requer_perfil()`). O administrador acessa via `/admin` para gerenciar produtos/usuários, e também pode usar o painel. O atendente acessa **somente** o painel.

Se no futuro for necessário restringir ações (ex: somente admin pode cancelar), basta trocar o `requer_login()` em `painel/acao.php` por `requer_perfil('administrador')` para a ação de cancelamento.

---

## Referências

- PRD-001 — Regras de negócio da v1 (polling 10s, cancelamento somente pelo atendente)
- PRD-005 — Painel de Atendimento (requisitos de produto)
- SPEC-004 — Sprint 3 (store `carrinho` no `app.js`, formato da tabela `pedidos`)
- ADR-004 — Alpine.js
