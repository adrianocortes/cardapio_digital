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
