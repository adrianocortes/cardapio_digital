# SPEC-007 — Relatórios

- **Status:** Pronto para implementação
- **Data:** 2026-05-20
- **Depende de:** SPEC-004 (tabelas `pedidos` e `pedido_itens` criadas)
- **Entregável:** Administrador consulta resultados do evento por item e por pedido, com exportação CSV

---

## Decisões Arquiteturais desta Feature

| Tema | Decisão |
|------|---------|
| Estrutura de páginas | Duas páginas separadas: `/admin/relatorios/resumo` e `/admin/relatorios/detalhe` |
| Filtro inicial | Pré-preenchido com a **data de hoje** — admin vê imediatamente os pedidos do dia |
| CSV | Mesmo arquivo PHP com parâmetro `?exportar=1` — zero arquivo extra |
| Renderização | PHP puro — sem Alpine.js (dados estáticos, sem reatividade necessária) |
| Acesso | `requer_perfil('administrador')` — atendentes não veem relatórios |
| Preço no relatório | Snapshot do pedido (`pedido_itens.preco_unitario`) — não o preço atual do produto |
| Produto deletado | `produto_id` pode ser NULL — relatório agrupa por `nome_produto` (snapshot) e usa LEFT JOIN para categoria, exibindo "N/A" se produto foi removido |
| Performance | Sem paginação — volume de evento escolar é baixo (<500 pedidos) |
| Formato CSV Visão 2 | Uma linha por item (pedido repetido em cada linha) — mais útil em Excel/Sheets |

---

## 1. Estrutura de Arquivos

```
src/
  admin/
    relatorios/               ← CRIAR PASTA
      resumo.php              ← CRIAR (Visão 1: resumo por produto)
      detalhe.php             ← CRIAR (Visão 2: detalhe por pedido)
  templates/
    header.php                ← MODIFICAR (adicionar "Relatórios" ao nav admin)
  .htaccess                   ← MODIFICAR (4 novas rotas)
  assets/
    css/
      app.css                 ← MODIFICAR (estilos dos relatórios)
```

Nenhuma migration de banco. As tabelas `pedidos` e `pedido_itens` já têm todos os dados necessários.

---

## 2. Modificações em Arquivos Existentes

### 2.1 `src/.htaccess` — 4 novas rotas

Adicionar dentro do bloco de rotas admin:

```apache
RewriteRule ^admin/relatorios$          admin/relatorios/resumo.php [L]
RewriteRule ^admin/relatorios/resumo$   admin/relatorios/resumo.php [QSA,L]
RewriteRule ^admin/relatorios/detalhe$  admin/relatorios/detalhe.php [QSA,L]
```

> A flag `[QSA]` (Query String Append) é obrigatória para que os parâmetros do filtro
> (`?data_ini=...&data_fim=...&exportar=1`) sejam repassados ao arquivo PHP.

### 2.2 `src/templates/header.php` — Link "Relatórios" no nav admin

Localizar o bloco de navegação do administrador e adicionar o link:

```php
<?php if ($usuario && $usuario['perfil'] === 'administrador'): ?>
  <a href="/admin/produtos"     class="nav-link">Produtos</a>
  <a href="/admin/usuarios"     class="nav-link">Usuários</a>
  <a href="/admin/relatorios"   class="nav-link">Relatórios</a>  <!-- ADICIONAR -->
<?php endif; ?>
```

### 2.3 `src/assets/css/app.css` — Adicionar ao final

```css
/* ── Relatórios ───────────────────────────────────────────── */

/* Navegação entre visões do relatório */
.relatorio-nav {
  display:         flex;
  gap:             var(--spacing-xs);
  margin-bottom:   var(--spacing-lg);
  border-bottom:   2px solid var(--color-border);
  padding-bottom:  var(--spacing-sm);
}

.relatorio-nav__link {
  padding:         var(--spacing-sm) var(--spacing-md);
  border-radius:   var(--border-radius) var(--border-radius) 0 0;
  text-decoration: none;
  color:           var(--color-text-muted);
  font-weight:     var(--font-weight-bold);
  font-size:       var(--font-size-sm);
  border:          2px solid transparent;
  transition:      color 0.15s, border-color 0.15s;
}

.relatorio-nav__link:hover {
  color: var(--color-primary);
}

.relatorio-nav__link--ativo {
  color:           var(--color-primary);
  border-color:    var(--color-primary);
  background:      var(--color-bg-card);
  margin-bottom:   -2px;  /* Encosta na borda-bottom do container */
}

/* Formulário de filtro */
.relatorio-filtro {
  display:     flex;
  align-items: flex-end;
  gap:         var(--spacing-md);
  flex-wrap:   wrap;
  margin-bottom: var(--spacing-lg);
}

.relatorio-filtro .form-group {
  margin-bottom: 0;
  flex: 1;
  min-width: 140px;
}

/* Tabela de relatório */
.relatorio-tabela {
  width:           100%;
  border-collapse: collapse;
  font-size:       var(--font-size-sm);
}

.relatorio-tabela th {
  background:    var(--color-accent);
  color:         var(--color-text);
  font-weight:   var(--font-weight-bold);
  padding:       var(--spacing-sm) var(--spacing-md);
  text-align:    left;
  border-bottom: 2px solid var(--color-border);
  white-space:   nowrap;
}

.relatorio-tabela td {
  padding:       var(--spacing-sm) var(--spacing-md);
  border-bottom: 1px solid var(--color-border);
  vertical-align: top;
}

.relatorio-tabela tr:last-child td {
  border-bottom: none;
}

.relatorio-tabela .col-num  { text-align: right; }
.relatorio-tabela .col-moeda { text-align: right; font-weight: var(--font-weight-bold); }

/* Linha de totais */
.relatorio-tabela tfoot td {
  background:    var(--color-accent);
  font-weight:   var(--font-weight-bold);
  border-top:    2px solid var(--color-primary);
}

/* Card de pedido (Visão 2) */
.relatorio-pedido {
  background:    var(--color-bg-card);
  border:        1px solid var(--color-border);
  border-radius: var(--border-radius);
  margin-bottom: var(--spacing-md);
  overflow:      hidden;
}

.relatorio-pedido--cancelado {
  opacity:     0.7;
  border-color: #EF4444;
}

.relatorio-pedido__header {
  display:         flex;
  justify-content: space-between;
  align-items:     center;
  padding:         var(--spacing-sm) var(--spacing-md);
  background:      var(--color-accent);
  gap:             var(--spacing-sm);
  flex-wrap:       wrap;
}

.relatorio-pedido__num {
  font-weight: var(--font-weight-bold);
  color:       var(--color-primary);
}

.relatorio-pedido__cliente {
  font-weight: var(--font-weight-bold);
  flex:        1;
}

.relatorio-pedido__hora {
  color:     var(--color-text-muted);
  font-size: var(--font-size-sm);
}

.relatorio-pedido__body {
  padding: var(--spacing-md);
}

.relatorio-pedido__footer {
  display:         flex;
  justify-content: flex-end;
  align-items:     center;
  padding:         var(--spacing-sm) var(--spacing-md);
  border-top:      1px solid var(--color-border);
  gap:             var(--spacing-md);
  font-weight:     var(--font-weight-bold);
}

/* Bloco de totais finais */
.relatorio-totais {
  background:    var(--color-accent);
  border:        2px solid var(--color-primary);
  border-radius: var(--border-radius);
  padding:       var(--spacing-md) var(--spacing-lg);
  margin-top:    var(--spacing-xl);
  display:       flex;
  flex-wrap:     wrap;
  gap:           var(--spacing-lg);
}

.relatorio-totais__item {
  display:        flex;
  flex-direction: column;
  gap:            4px;
}

.relatorio-totais__label {
  font-size: var(--font-size-sm);
  color:     var(--color-text-muted);
}

.relatorio-totais__valor {
  font-size:   var(--font-size-xl);
  font-weight: var(--font-weight-bold);
  color:       var(--color-primary);
}

/* Estado vazio */
.relatorio-vazio {
  text-align: center;
  padding:    var(--spacing-xl);
  color:      var(--color-text-muted);
}

/* Botão de exportar CSV */
.btn-csv {
  background:    #16A34A;
  color:         #fff;
  border:        none;
  border-radius: var(--border-radius);
  padding:       var(--spacing-sm) var(--spacing-md);
  font-weight:   var(--font-weight-bold);
  font-size:     var(--font-size-sm);
  cursor:        pointer;
  text-decoration: none;
  display:       inline-flex;
  align-items:   center;
  gap:           var(--spacing-xs);
}

.btn-csv:hover { background: #15803D; }
```

---

## 3. Novos Arquivos

### 3.1 `src/admin/relatorios/resumo.php` — Visão 1: Resumo por Produto

```php
<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/db.php';

sessao_iniciar();
requer_perfil('administrador');

// ── Filtro de período ──────────────────────────────────────────────────────

$data_ini = get('data_ini', date('Y-m-d'));  // padrão: hoje
$data_fim = get('data_fim', date('Y-m-d'));  // padrão: hoje

// ── Query: agrupamento por produto ────────────────────────────────────────
// Agrupa por nome_produto (snapshot) — não por produto_id (pode ser NULL se deletado)
// LEFT JOIN com produtos para buscar a categoria atual

$stmt = db()->prepare(
    "SELECT
        pi.nome_produto,
        COALESCE(pr.categoria, 'N/A')       AS categoria,
        SUM(pi.quantidade)                  AS qty_total,
        SUM(pi.subtotal)                    AS valor_total
     FROM pedido_itens pi
     INNER JOIN pedidos p  ON p.id  = pi.pedido_id
     LEFT  JOIN produtos pr ON pr.id = pi.produto_id
     WHERE p.status != 'cancelado'
       AND DATE(p.criado_em) BETWEEN ? AND ?
     GROUP BY pi.nome_produto, COALESCE(pr.categoria, 'N/A')
     ORDER BY pi.nome_produto ASC"
);
$stmt->execute([$data_ini, $data_fim]);
$itens = $stmt->fetchAll();

// ── Totais do rodapé ───────────────────────────────────────────────────────

$stmt_totais = db()->prepare(
    "SELECT
        COUNT(DISTINCT p.id)   AS total_pedidos,
        SUM(pi.quantidade)     AS total_itens,
        SUM(pi.subtotal)       AS total_valor
     FROM pedido_itens pi
     INNER JOIN pedidos p ON p.id = pi.pedido_id
     WHERE p.status != 'cancelado'
       AND DATE(p.criado_em) BETWEEN ? AND ?"
);
$stmt_totais->execute([$data_ini, $data_fim]);
$totais = $stmt_totais->fetch();

// ── Exportar CSV ──────────────────────────────────────────────────────────

if (get('exportar') === '1') {
    $nome_arquivo = 'relatorio-resumo-' . $data_ini . '-a-' . $data_fim . '.csv';
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $nome_arquivo . '"');
    header('Cache-Control: no-store');

    echo "\xEF\xBB\xBF";  // BOM UTF-8 para Excel abrir com acentos corretos

    $out = fopen('php://output', 'w');

    fputcsv($out, ['Produto', 'Categoria', 'Qtd. Vendida', 'Valor Total']);

    foreach ($itens as $item) {
        fputcsv($out, [
            $item['nome_produto'],
            ucfirst($item['categoria']),
            $item['qty_total'],
            formatar_moeda((float)$item['valor_total']),
        ]);
    }

    // Linha de totais
    fputcsv($out, [
        'TOTAL',
        '',
        $totais['total_itens'] ?? 0,
        formatar_moeda((float)($totais['total_valor'] ?? 0)),
    ]);

    fclose($out);
    exit;
}

// ── Renderiza a página ─────────────────────────────────────────────────────

$pageTitle = 'Relatório — Resumo por Produto';
require_once __DIR__ . '/../../templates/header.php';
?>

<!-- Navegação entre visões -->
<nav class="relatorio-nav">
  <a
    href="/admin/relatorios/resumo?data_ini=<?= s($data_ini) ?>&data_fim=<?= s($data_fim) ?>"
    class="relatorio-nav__link relatorio-nav__link--ativo"
  >Resumo por Produto</a>
  <a
    href="/admin/relatorios/detalhe?data_ini=<?= s($data_ini) ?>&data_fim=<?= s($data_fim) ?>"
    class="relatorio-nav__link"
  >Detalhe por Pedido</a>
</nav>

<!-- Filtro de período -->
<form method="get" action="/admin/relatorios/resumo" class="relatorio-filtro">
  <div class="form-group">
    <label class="form-label" for="data_ini">De</label>
    <input class="form-input" type="date" id="data_ini" name="data_ini"
           value="<?= s($data_ini) ?>" required>
  </div>
  <div class="form-group">
    <label class="form-label" for="data_fim">Até</label>
    <input class="form-input" type="date" id="data_fim" name="data_fim"
           value="<?= s($data_fim) ?>" required>
  </div>
  <button type="submit" class="btn btn-primary">Consultar</button>
</form>

<?php if (empty($itens)): ?>
  <div class="relatorio-vazio">
    <p>Nenhuma venda no período selecionado.</p>
  </div>

<?php else: ?>

  <!-- Botão CSV -->
  <div style="display: flex; justify-content: flex-end; margin-bottom: var(--spacing-md);">
    <a
      href="/admin/relatorios/resumo?data_ini=<?= s($data_ini) ?>&data_fim=<?= s($data_fim) ?>&exportar=1"
      class="btn-csv"
    >⬇ Baixar CSV</a>
  </div>

  <!-- Tabela -->
  <div style="overflow-x: auto;">
    <table class="relatorio-tabela">
      <thead>
        <tr>
          <th>Produto</th>
          <th>Categoria</th>
          <th class="col-num">Qtd. Vendida</th>
          <th class="col-moeda">Valor Total</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($itens as $item): ?>
        <tr>
          <td><?= s($item['nome_produto']) ?></td>
          <td><?= s(ucfirst($item['categoria'])) ?></td>
          <td class="col-num"><?= (int)$item['qty_total'] ?></td>
          <td class="col-moeda"><?= s(formatar_moeda((float)$item['valor_total'])) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
      <tfoot>
        <tr>
          <td colspan="2"><strong>Total</strong></td>
          <td class="col-num"><?= (int)($totais['total_itens'] ?? 0) ?></td>
          <td class="col-moeda"><?= s(formatar_moeda((float)($totais['total_valor'] ?? 0))) ?></td>
        </tr>
      </tfoot>
    </table>
  </div>

  <!-- Bloco de totais -->
  <div class="relatorio-totais">
    <div class="relatorio-totais__item">
      <span class="relatorio-totais__label">Pedidos no período</span>
      <span class="relatorio-totais__valor"><?= (int)($totais['total_pedidos'] ?? 0) ?></span>
    </div>
    <div class="relatorio-totais__item">
      <span class="relatorio-totais__label">Itens vendidos</span>
      <span class="relatorio-totais__valor"><?= (int)($totais['total_itens'] ?? 0) ?></span>
    </div>
    <div class="relatorio-totais__item">
      <span class="relatorio-totais__label">Receita total</span>
      <span class="relatorio-totais__valor"><?= s(formatar_moeda((float)($totais['total_valor'] ?? 0))) ?></span>
    </div>
  </div>

<?php endif; ?>

<?php require_once __DIR__ . '/../../templates/footer.php'; ?>
```

---

### 3.2 `src/admin/relatorios/detalhe.php` — Visão 2: Detalhe por Pedido

```php
<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/db.php';

sessao_iniciar();
requer_perfil('administrador');

// ── Filtro de período ──────────────────────────────────────────────────────

$data_ini = get('data_ini', date('Y-m-d'));
$data_fim = get('data_fim', date('Y-m-d'));

// ── Query: todos os pedidos do período ────────────────────────────────────

$stmt = db()->prepare(
    "SELECT id, nome_cliente, total, status, criado_em
     FROM pedidos
     WHERE DATE(criado_em) BETWEEN ? AND ?
     ORDER BY criado_em ASC"
);
$stmt->execute([$data_ini, $data_fim]);
$pedidos = $stmt->fetchAll();

// ── Query: itens de todos os pedidos (sem N+1) ────────────────────────────

$itens_por_pedido = [];

if (!empty($pedidos)) {
    $ids = array_column($pedidos, 'id');
    $marks = implode(',', array_fill(0, count($ids), '?'));
    $stmt_itens = db()->prepare(
        "SELECT pedido_id, nome_produto, quantidade, subtotal
         FROM pedido_itens
         WHERE pedido_id IN ($marks)
         ORDER BY pedido_id ASC, id ASC"
    );
    $stmt_itens->execute($ids);
    foreach ($stmt_itens->fetchAll() as $item) {
        $itens_por_pedido[(int)$item['pedido_id']][] = $item;
    }
}

// ── Totais do rodapé ───────────────────────────────────────────────────────

$total_pedidos     = count($pedidos);
$total_cancelados  = 0;
$total_itens       = 0;
$total_valor       = 0.0;

foreach ($pedidos as $p) {
    if ($p['status'] === 'cancelado') {
        $total_cancelados++;
    } else {
        $total_valor += (float)$p['total'];
        foreach ($itens_por_pedido[(int)$p['id']] ?? [] as $item) {
            $total_itens += (int)$item['quantidade'];
        }
    }
}

// ── Labels de status ─────────────────────────────────────────────────────

$labels_status = [
    'aberto'     => 'Aberto',
    'pago'       => 'Pago',
    'em_preparo' => 'Em preparo',
    'pronto'     => 'Pronto',
    'entregue'   => 'Entregue',
    'cancelado'  => 'Cancelado',
];

// ── Exportar CSV ──────────────────────────────────────────────────────────

if (get('exportar') === '1') {
    $nome_arquivo = 'relatorio-detalhe-' . $data_ini . '-a-' . $data_fim . '.csv';
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $nome_arquivo . '"');
    header('Cache-Control: no-store');

    echo "\xEF\xBB\xBF";  // BOM UTF-8

    $out = fopen('php://output', 'w');

    // Uma linha por item — mais útil em planilhas
    fputcsv($out, [
        'Pedido', 'Cliente', 'Horário', 'Status',
        'Produto', 'Quantidade', 'Subtotal', 'Total do Pedido',
    ]);

    foreach ($pedidos as $p) {
        $dt      = new DateTime($p['criado_em']);
        $status  = $labels_status[$p['status']] ?? $p['status'];
        $itens_p = $itens_por_pedido[(int)$p['id']] ?? [];

        if (empty($itens_p)) {
            fputcsv($out, [
                '#' . $p['id'], $p['nome_cliente'], $dt->format('H:i'), $status,
                '', '', '', formatar_moeda((float)$p['total']),
            ]);
        } else {
            foreach ($itens_p as $item) {
                fputcsv($out, [
                    '#' . $p['id'],
                    $p['nome_cliente'],
                    $dt->format('H:i'),
                    $status,
                    $item['nome_produto'],
                    $item['quantidade'],
                    formatar_moeda((float)$item['subtotal']),
                    formatar_moeda((float)$p['total']),
                ]);
            }
        }
    }

    // Linha de totais
    fputcsv($out, []);  // linha em branco
    fputcsv($out, [
        'TOTAIS', '', '', '',
        'Itens vendidos: ' . $total_itens,
        '',
        'Receita: ' . formatar_moeda($total_valor),
        'Pedidos: ' . $total_pedidos . ' | Cancelados: ' . $total_cancelados,
    ]);

    fclose($out);
    exit;
}

// ── Renderiza a página ─────────────────────────────────────────────────────

$pageTitle = 'Relatório — Detalhe por Pedido';
require_once __DIR__ . '/../../templates/header.php';
?>

<!-- Navegação entre visões -->
<nav class="relatorio-nav">
  <a
    href="/admin/relatorios/resumo?data_ini=<?= s($data_ini) ?>&data_fim=<?= s($data_fim) ?>"
    class="relatorio-nav__link"
  >Resumo por Produto</a>
  <a
    href="/admin/relatorios/detalhe?data_ini=<?= s($data_ini) ?>&data_fim=<?= s($data_fim) ?>"
    class="relatorio-nav__link relatorio-nav__link--ativo"
  >Detalhe por Pedido</a>
</nav>

<!-- Filtro de período -->
<form method="get" action="/admin/relatorios/detalhe" class="relatorio-filtro">
  <div class="form-group">
    <label class="form-label" for="data_ini">De</label>
    <input class="form-input" type="date" id="data_ini" name="data_ini"
           value="<?= s($data_ini) ?>" required>
  </div>
  <div class="form-group">
    <label class="form-label" for="data_fim">Até</label>
    <input class="form-input" type="date" id="data_fim" name="data_fim"
           value="<?= s($data_fim) ?>" required>
  </div>
  <button type="submit" class="btn btn-primary">Consultar</button>
</form>

<?php if (empty($pedidos)): ?>
  <div class="relatorio-vazio">
    <p>Nenhum pedido no período selecionado.</p>
  </div>

<?php else: ?>

  <!-- Botão CSV -->
  <div style="display: flex; justify-content: flex-end; margin-bottom: var(--spacing-md);">
    <a
      href="/admin/relatorios/detalhe?data_ini=<?= s($data_ini) ?>&data_fim=<?= s($data_fim) ?>&exportar=1"
      class="btn-csv"
    >⬇ Baixar CSV</a>
  </div>

  <!-- Cards de pedido -->
  <?php foreach ($pedidos as $p):
    $dt     = new DateTime($p['criado_em']);
    $itens_p = $itens_por_pedido[(int)$p['id']] ?? [];
    $cancelado = ($p['status'] === 'cancelado');
  ?>
  <div class="relatorio-pedido <?= $cancelado ? 'relatorio-pedido--cancelado' : '' ?>">

    <div class="relatorio-pedido__header">
      <span class="relatorio-pedido__num">#<?= (int)$p['id'] ?></span>
      <span class="relatorio-pedido__cliente"><?= s($p['nome_cliente']) ?></span>
      <span class="relatorio-pedido__hora"><?= s($dt->format('H:i')) ?></span>
      <span class="badge badge--<?= s($p['status']) ?>">
        <?= s($labels_status[$p['status']] ?? $p['status']) ?>
      </span>
    </div>

    <div class="relatorio-pedido__body">
      <table class="relatorio-tabela">
        <thead>
          <tr>
            <th>Produto</th>
            <th class="col-num">Qtd.</th>
            <th class="col-moeda">Subtotal</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($itens_p as $item): ?>
          <tr>
            <td><?= s($item['nome_produto']) ?></td>
            <td class="col-num"><?= (int)$item['quantidade'] ?></td>
            <td class="col-moeda"><?= s(formatar_moeda((float)$item['subtotal'])) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <div class="relatorio-pedido__footer">
      <span style="color: var(--color-text-muted); font-size: var(--font-size-sm);">Total do pedido</span>
      <span><?= s(formatar_moeda((float)$p['total'])) ?></span>
    </div>

  </div>
  <?php endforeach; ?>

  <!-- Bloco de totais finais -->
  <div class="relatorio-totais">
    <div class="relatorio-totais__item">
      <span class="relatorio-totais__label">Pedidos no período</span>
      <span class="relatorio-totais__valor"><?= $total_pedidos ?></span>
    </div>
    <div class="relatorio-totais__item">
      <span class="relatorio-totais__label">Cancelados</span>
      <span class="relatorio-totais__valor" style="color: #EF4444;"><?= $total_cancelados ?></span>
    </div>
    <div class="relatorio-totais__item">
      <span class="relatorio-totais__label">Itens vendidos</span>
      <span class="relatorio-totais__valor"><?= $total_itens ?></span>
    </div>
    <div class="relatorio-totais__item">
      <span class="relatorio-totais__label">Receita total</span>
      <span class="relatorio-totais__valor"><?= s(formatar_moeda($total_valor)) ?></span>
    </div>
  </div>

<?php endif; ?>

<?php require_once __DIR__ . '/../../templates/footer.php'; ?>
```

---

## 4. Ordem de Implementação

| # | Ação | Arquivo |
|---|------|---------|
| 1 | Criar pasta de relatórios | `mkdir src/admin/relatorios` |
| 2 | Criar Visão 1 | `src/admin/relatorios/resumo.php` |
| 3 | Criar Visão 2 | `src/admin/relatorios/detalhe.php` |
| 4 | Adicionar rotas | `src/.htaccess` |
| 5 | Adicionar link no nav admin | `src/templates/header.php` |
| 6 | Adicionar CSS | `src/assets/css/app.css` |

Sem migration. Sem mudança no `app.js`.

---

## 5. Verificação de Sintaxe

```bash
php -l src/admin/relatorios/resumo.php
php -l src/admin/relatorios/detalhe.php
```

---

## 6. Queries SQL — Explicação

### Visão 1 — Por que GROUP BY `nome_produto`?

`produto_id` pode ser `NULL` se o produto foi deletado após o evento. Agrupar por `nome_produto` (snapshot do pedido) garante que itens de produtos deletados ainda apareçam no relatório — o dado histórico é preservado.

```sql
GROUP BY pi.nome_produto, COALESCE(pr.categoria, 'N/A')
```

Sem produto no banco, a categoria aparece como `N/A`. Isso é raro mas correto.

### Visão 2 — Por que carregar itens em uma única query?

```sql
SELECT pedido_id, ... FROM pedido_itens WHERE pedido_id IN (1, 2, 3, ...)
```

Em vez de uma query por pedido (N+1), carrega todos os itens de uma vez e os distribui em PHP. Com 50 pedidos, isso reduz 50 queries para 2.

### Por que `DATE(criado_em) BETWEEN ? AND ?`?

`criado_em` é `DATETIME`. Usar `DATE()` ignora o horário — um pedido de `2026-05-19 23:59:00` é incluído quando o filtro é `data_ini=2026-05-19`. Sem `DATE()`, precisaria de `>= '2026-05-19 00:00:00' AND <= '2026-05-19 23:59:59'`.

> Nota de performance: `DATE(criado_em)` impede o uso de índice na coluna `criado_em`. Para um evento escolar (<1000 pedidos) isso é irrelevante. Se no futuro o volume crescer, substituir por `criado_em >= CONCAT(?, ' 00:00:00') AND criado_em <= CONCAT(?, ' 23:59:59')`.

---

## 7. Formato do CSV — Visão 2

Uma linha por item (pedido repetido em cada linha) — mais útil em Excel/Google Sheets para filtrar e pivotar:

```
Pedido,Cliente,Horário,Status,Produto,Quantidade,Subtotal,Total do Pedido
#1,João Silva,21:30,Entregue,Kibe,2,"R$ 10,00","R$ 15,00"
#1,João Silva,21:30,Entregue,Suco de Laranja,1,"R$ 5,00","R$ 15,00"
#2,Maria,21:45,Cancelado,Esfiha,3,"R$ 12,00","R$ 12,00"
#3,Pedro,22:01,Entregue,Bebida,2,"R$ 8,00","R$ 8,00"
```

O BOM UTF-8 (`\xEF\xBB\xBF`) no início do arquivo garante que o Excel (Windows) abra os acentos corretamente.

---

## 8. Critérios de Aceite

### Filtro

- [ ] Ao abrir `/admin/relatorios`, os campos data já estão preenchidos com a data de hoje
- [ ] Alterar o período e clicar "Consultar" atualiza os dados
- [ ] Trocar de visão (Resumo ↔ Detalhe) preserva o período do filtro na URL

### Visão 1 — Resumo por Produto

- [ ] Tabela exibe produtos ordenados alfabeticamente
- [ ] Produtos sem vendas no período não aparecem
- [ ] Itens de pedidos cancelados não entram nos números
- [ ] Produto deletado aparece com categoria "N/A" (caso de borda)
- [ ] Rodapé exibe total de itens, total de pedidos e receita total
- [ ] "Baixar CSV" gera arquivo com os dados da tela e linha de totais
- [ ] CSV abre com acentos corretos no Excel (Windows)

### Visão 2 — Detalhe por Pedido

- [ ] Pedidos em ordem cronológica (mais antigo primeiro)
- [ ] Cada pedido exibe número, nome, horário, status, itens e total
- [ ] Pedidos cancelados aparecem com badge vermelho e opacidade reduzida
- [ ] Rodapé exibe: total de pedidos, cancelados, itens vendidos e receita
- [ ] Pedidos cancelados não somam em receita nem em itens vendidos
- [ ] "Baixar CSV" gera uma linha por item com dados do pedido repetidos
- [ ] Acesso sem login redireciona para `/login`
- [ ] Acesso com perfil Atendente redireciona para `/403`

---

## Referências

- PRD-007 — Relatórios
- SPEC-004 — Estrutura das tabelas `pedidos` e `pedido_itens`
- SPEC-005 — Padrão de query sem N+1 (mesmo padrão usado aqui)
