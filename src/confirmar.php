<?php

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

sessao_iniciar();

// ── Recebe carrinho via POST (vindo do JS) ───────────────────

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();

    $carrinho_raw = post('carrinho');
    $carrinho     = json_decode($carrinho_raw, true);

    if (!is_array($carrinho) || empty($carrinho)) {
        redirecionar('/');
    }

    $itens_validados = [];
    $indisponiveis   = [];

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
    // Acesso direto sem sessão válida — volta ao cardápio
    redirecionar('/');
}

// ── Exibe tela de confirmação ────────────────────────────────

$itens  = $_SESSION['carrinho_pendente'];
$total  = array_sum(array_column($itens, 'subtotal'));
$avisos = $_SESSION['carrinho_indisponiveis'] ?? [];
$erro   = $_SESSION['erro_confirmar'] ?? '';
unset($_SESSION['erro_confirmar']);

$nome_preservado = $_SESSION['nome_cliente'] ?? '';
unset($_SESSION['nome_cliente']);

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

<div class="card">
  <form method="post" action="/pedido" novalidate>
    <?= campo_csrf() ?>

    <div class="form-group">
      <label class="form-label" for="nome_cliente">Seu nome para retirada</label>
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
      <p class="form-hint">A equipe vai te chamar pelo nome quando o pedido estiver pronto.</p>
    </div>

    <div class="form-actions">
      <button type="submit" class="btn btn-primary">Confirmar pedido</button>
      <a href="/" class="btn btn-secondary">Cancelar</a>
    </div>
  </form>
</div>

<?php require_once __DIR__ . '/templates/footer.php'; ?>
