<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';

sessao_iniciar();
requer_perfil('administrador');

// ── Filtro de período ──────────────────────────────────────────────────────

$data_ini    = get('data_ini', date('Y-m-d'));
$data_fim    = get('data_fim', date('Y-m-d'));
$consultando = isset($_GET['data_ini']); // só processa se o form foi submetido

$pedidos          = [];
$itens_por_pedido = [];
$total_pedidos    = 0;
$total_cancelados = 0;
$total_itens      = 0;
$total_valor      = 0.0;

$labels_status = [
    'aberto'     => 'Aberto',
    'pago'       => 'Pago',
    'em_preparo' => 'Em preparo',
    'pronto'     => 'Pronto',
    'entregue'   => 'Entregue',
    'cancelado'  => 'Cancelado',
];

// ── Queries (apenas quando o form for submetido) ───────────────────────────

if ($consultando) {

    $stmt = db()->prepare(
        "SELECT id, nome_cliente, total, status, criado_em
         FROM pedidos
         WHERE DATE(criado_em) BETWEEN ? AND ?
         ORDER BY criado_em ASC"
    );
    $stmt->execute([$data_ini, $data_fim]);
    $pedidos = $stmt->fetchAll();

    if (!empty($pedidos)) {
        $ids   = array_column($pedidos, 'id');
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

    $total_pedidos = count($pedidos);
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

    // ── Exportar CSV ──────────────────────────────────────────────────────

    if (get('exportar') === '1') {
        $nome_arquivo = 'relatorio-detalhe-' . $data_ini . '-a-' . $data_fim . '.csv';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $nome_arquivo . '"');
        header('Cache-Control: no-store');

        echo "\xEF\xBB\xBF"; // BOM UTF-8

        $out = fopen('php://output', 'w');
        fputcsv($out, ['Pedido', 'Cliente', 'Horário', 'Status', 'Produto', 'Quantidade', 'Subtotal', 'Total do Pedido']);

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

        fputcsv($out, []);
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
}

// ── Renderiza a página ─────────────────────────────────────────────────────

$pageTitle = 'Relatório — Detalhe por Pedido';
require_once __DIR__ . '/../../templates/header.php';
?>

<nav class="relatorio-nav">
  <a href="/admin/relatorios/resumo"
     class="relatorio-nav__link">Resumo por Produto</a>
  <a href="/admin/relatorios/detalhe"
     class="relatorio-nav__link relatorio-nav__link--ativo">Detalhe por Pedido</a>
</nav>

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

<?php if (!$consultando): ?>
  <div class="relatorio-vazio">
    <p>Selecione o período e clique em <strong>Consultar</strong>.</p>
  </div>

<?php elseif (empty($pedidos)): ?>
  <div class="relatorio-vazio">
    <p>Nenhum pedido no período selecionado.</p>
  </div>

<?php else: ?>

  <div style="display:flex; justify-content:flex-end; margin-bottom:var(--spacing-md);">
    <a href="/admin/relatorios/detalhe?data_ini=<?= s($data_ini) ?>&data_fim=<?= s($data_fim) ?>&exportar=1"
       class="btn-csv">⬇ Baixar CSV</a>
  </div>

  <?php foreach ($pedidos as $p):
    $dt        = new DateTime($p['criado_em']);
    $itens_p   = $itens_por_pedido[(int)$p['id']] ?? [];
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
      <span style="color:var(--color-text-muted); font-size:var(--font-size-sm);">Total do pedido</span>
      <span><?= s(formatar_moeda((float)$p['total'])) ?></span>
    </div>

  </div>
  <?php endforeach; ?>

  <div class="relatorio-totais">
    <div class="relatorio-totais__item">
      <span class="relatorio-totais__label">Pedidos no período</span>
      <span class="relatorio-totais__valor"><?= $total_pedidos ?></span>
    </div>
    <div class="relatorio-totais__item">
      <span class="relatorio-totais__label">Cancelados</span>
      <span class="relatorio-totais__valor" style="color:#EF4444;"><?= $total_cancelados ?></span>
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
