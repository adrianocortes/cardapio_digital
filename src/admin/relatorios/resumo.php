<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';

sessao_iniciar();
requer_perfil('administrador');

// ── Filtro de período ──────────────────────────────────────────────────────

$data_ini    = get('data_ini', date('Y-m-d'));
$data_fim    = get('data_fim', date('Y-m-d'));
$consultando = isset($_GET['data_ini']); // só processa se o form foi submetido

$itens  = [];
$totais = [];

// ── Queries (apenas quando o form for submetido) ───────────────────────────

if ($consultando) {

    $stmt = db()->prepare(
        "SELECT
            pi.nome_produto,
            COALESCE(pr.categoria, 'N/A')  AS categoria,
            SUM(pi.quantidade)             AS qty_total,
            SUM(pi.subtotal)               AS valor_total
         FROM pedido_itens pi
         INNER JOIN pedidos p   ON p.id  = pi.pedido_id
         LEFT  JOIN produtos pr ON pr.id = pi.produto_id
         WHERE p.status != 'cancelado'
           AND DATE(p.criado_em) BETWEEN ? AND ?
         GROUP BY pi.nome_produto, COALESCE(pr.categoria, 'N/A')
         ORDER BY pi.nome_produto ASC"
    );
    $stmt->execute([$data_ini, $data_fim]);
    $itens = $stmt->fetchAll();

    $stmt_totais = db()->prepare(
        "SELECT
            COUNT(DISTINCT p.id) AS total_pedidos,
            SUM(pi.quantidade)   AS total_itens,
            SUM(pi.subtotal)     AS total_valor
         FROM pedido_itens pi
         INNER JOIN pedidos p ON p.id = pi.pedido_id
         WHERE p.status != 'cancelado'
           AND DATE(p.criado_em) BETWEEN ? AND ?"
    );
    $stmt_totais->execute([$data_ini, $data_fim]);
    $totais = $stmt_totais->fetch();

    // ── Exportar CSV ──────────────────────────────────────────────────────

    if (get('exportar') === '1') {
        $nome_arquivo = 'relatorio-resumo-' . $data_ini . '-a-' . $data_fim . '.csv';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $nome_arquivo . '"');
        header('Cache-Control: no-store');

        echo "\xEF\xBB\xBF"; // BOM UTF-8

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

        fputcsv($out, [
            'TOTAL', '',
            $totais['total_itens'] ?? 0,
            formatar_moeda((float)($totais['total_valor'] ?? 0)),
        ]);

        fclose($out);
        exit;
    }
}

// ── Renderiza a página ─────────────────────────────────────────────────────

$pageTitle = 'Relatório — Resumo por Produto';
require_once __DIR__ . '/../../templates/header.php';
?>

<nav class="relatorio-nav">
  <a href="/admin/relatorios/resumo"
     class="relatorio-nav__link relatorio-nav__link--ativo">Resumo por Produto</a>
  <a href="/admin/relatorios/detalhe"
     class="relatorio-nav__link">Detalhe por Pedido</a>
</nav>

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

<?php if (!$consultando): ?>
  <div class="relatorio-vazio">
    <p>Selecione o período e clique em <strong>Consultar</strong>.</p>
  </div>

<?php elseif (empty($itens)): ?>
  <div class="relatorio-vazio">
    <p>Nenhuma venda no período selecionado.</p>
  </div>

<?php else: ?>

  <div style="display:flex; justify-content:flex-end; margin-bottom:var(--spacing-md);">
    <a href="/admin/relatorios/resumo?data_ini=<?= s($data_ini) ?>&data_fim=<?= s($data_fim) ?>&exportar=1"
       class="btn-csv">⬇ Baixar CSV</a>
  </div>

  <div style="overflow-x:auto;">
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
