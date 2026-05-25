<?php

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

$stmt = db()->query(
    "SELECT id, nome, descricao, categoria, preco, imagem_arquivo
     FROM produtos
     WHERE status = 'ativo'
     ORDER BY categoria ASC, nome ASC"
);
$todos = $stmt->fetchAll();

$por_categoria = ['comidas' => [], 'bebidas' => []];
foreach ($todos as $p) {
    $por_categoria[$p['categoria']][] = $p;
}

$body_class = 'page-cardapio';
$pageTitle  = 'Cardápio';
require_once __DIR__ . '/templates/header.php';
?>

<div class="hero">
  <img src="/theme/banner.png" alt="<?= s(APP_NAME) ?>" class="hero__banner">
</div>

<div style="padding-top: var(--spacing-lg);">

<?php if (empty($todos)): ?>
  <div class="cardapio-vazio">
    <p style="font-size: var(--font-size-lg);">Em breve nosso cardápio!</p>
    <p style="margin-top: var(--spacing-sm);">Volte em instantes.</p>
  </div>

<?php else: ?>

  <?php
  $labels = ['comidas' => 'Comidas', 'bebidas' => 'Bebidas'];
  foreach ($por_categoria as $cat => $produtos):
    if (empty($produtos)) continue;
  ?>
  <section class="cardapio-secao">
    <h2 class="cardapio-secao__titulo"><?= s($labels[$cat]) ?></h2>

    <?php foreach ($produtos as $p): ?>
    <div class="produto-item" x-data="{ qty: 0 }">
      <img
        class="produto-item__img"
        src="<?= s(url_imagem_produto($p['imagem_arquivo'])) ?>"
        alt="<?= s($p['nome']) ?>"
        loading="lazy"
      >
      <div class="produto-item__info">
        <div class="produto-item__cabecalho">
          <span class="produto-item__nome"><?= s($p['nome']) ?></span>
          <span class="produto-item__preco"><?= s(formatar_moeda((float)$p['preco'])) ?></span>
        </div>

        <?php if ($p['descricao'] !== null && $p['descricao'] !== ''): ?>
          <p class="produto-item__desc"><?= s($p['descricao']) ?></p>
        <?php endif; ?>

        <div class="produto-item__acoes">
          <div class="qty-ctrl">
            <button class="qty-btn" @click="qty = Math.max(0, qty - 1)" aria-label="Diminuir">−</button>
            <span class="qty-valor" x-text="qty" aria-live="polite"></span>
            <button class="qty-btn" @click="qty++" aria-label="Aumentar">+</button>
          </div>
          <button
            class="btn btn-primary btn-sm btn-adicionar"
            @click="$store.carrinho.adicionar({
              id:    <?= (int)$p['id'] ?>,
              nome:  <?= s(json_encode($p['nome'])) ?>,
              preco: <?= number_format((float)$p['preco'], 2, '.', '') ?>,
              qty:   qty
            }); qty = 0"
            :disabled="qty === 0"
          >
            + Adicionar
          </button>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </section>
  <?php endforeach; ?>

<?php endif; ?>

</div>

<!-- Barra flutuante do carrinho -->
<div class="carrinho-bar" x-data x-show="$store.carrinho.count > 0" x-cloak>
  <div class="carrinho-bar__resumo">
    <span class="carrinho-bar__count"
          x-text="$store.carrinho.count + ($store.carrinho.count === 1 ? ' item' : ' itens')">
    </span>
    <span class="carrinho-bar__total" x-text="$store.carrinho.formatarTotal()"></span>
  </div>
  <div class="carrinho-bar__acoes">
    <a href="/carrinho" class="carrinho-bar__btn carrinho-bar__btn--outline">
      Ver carrinho
    </a>
    <button class="carrinho-bar__btn" @click="$store.carrinho.fazerPedido()">
      Fazer pedido →
    </button>
  </div>
</div>

<?php require_once __DIR__ . '/templates/footer.php'; ?>
