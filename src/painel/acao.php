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
