<?php

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

sessao_iniciar();

// Só aceita POST com sessão de carrinho válida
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

// ── Re-validar disponibilidade dos itens ──────────────────────
// Segunda barreira: cobre o intervalo entre confirmar.php e pedido.php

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
    $_SESSION['carrinho_pendente'] = array_values($itens_validos);
    redirecionar('/indisponivel');
}

$itens = $itens_validos;
$total = round(array_sum(array_column($itens, 'subtotal')), 2);
// ──────────────────────────────────────────────────────────────

// ── Insere pedido em transação ───────────────────────────────

$pdo = db();
$pdo->beginTransaction();

try {
    $stmt = $pdo->prepare(
        "INSERT INTO pedidos (nome_cliente, total, status) VALUES (?, ?, 'aberto')"
    );
    $stmt->execute([$nome, $total]);
    $pedido_id = (int)$pdo->lastInsertId();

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

    unset($_SESSION['carrinho_pendente']);
    unset($_SESSION['carrinho_indisponiveis']);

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
