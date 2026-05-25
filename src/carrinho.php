<?php

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

sessao_iniciar();

$pageTitle = 'Meu Carrinho';
require_once __DIR__ . '/templates/header.php';
?>

<div
  class="revisao-wrapper"
  x-data="{ redirecionando: false }"
>

  <div class="page-header">
    <h1>Meu Carrinho</h1>
    <a href="/" class="btn btn-secondary btn-sm">← Voltar</a>
  </div>

  <!-- Estado vazio -->
  <div class="revisao-vazio" x-show="$store.carrinho.count === 0" x-cloak>
    <div class="revisao-vazio__icone">🛒</div>
    <p class="revisao-vazio__msg" x-text="redirecionando ? 'Voltando ao cardápio...' : 'Seu carrinho está vazio.'"></p>
    <a href="/" class="btn btn-primary" x-show="!redirecionando">Ver cardápio</a>
  </div>

  <!-- Lista de itens -->
  <div x-show="$store.carrinho.count > 0" x-cloak>

    <div class="card revisao-lista">
      <template x-for="item in $store.carrinho.itens" :key="item.id">
        <div class="revisao-item">

          <div class="revisao-item__info">
            <span class="revisao-item__nome"     x-text="item.nome"></span>
            <span class="revisao-item__unitario"
                  x-text="'R$ ' + item.preco.toFixed(2).replace('.', ',') + ' cada'">
            </span>
          </div>

          <div class="revisao-qty">
            <button
              class="revisao-qty__btn"
              :class="{ 'revisao-qty__btn--remover': item.qty === 1 }"
              :aria-label="item.qty === 1 ? 'Remover ' + item.nome : 'Diminuir quantidade'"
              @click="
                $store.carrinho.atualizarQty(item.id, item.qty - 1);
                if ($store.carrinho.count === 0) {
                  redirecionando = true;
                  setTimeout(() => window.location.href = '/', 2000);
                }
              "
            >−</button>

            <span class="revisao-qty__valor" x-text="item.qty" aria-live="polite"></span>

            <button
              class="revisao-qty__btn"
              :aria-label="'Aumentar quantidade de ' + item.nome"
              @click="$store.carrinho.atualizarQty(item.id, item.qty + 1)"
            >+</button>
          </div>

          <span
            class="revisao-item__subtotal"
            x-text="$store.carrinho.subtotalItem(item)"
          ></span>

        </div>
      </template>

      <div class="revisao-total">
        <span>Total</span>
        <span x-text="$store.carrinho.formatarTotal()"></span>
      </div>
    </div>

    <div class="revisao-acoes">
      <button class="btn btn-primary" @click="window.location.href = '/'">
        ✓ Confirmar alterações
      </button>
      <button class="btn btn-primary" @click="$store.carrinho.fazerPedido()">
        Fazer pedido →
      </button>
      <a href="/" class="btn btn-secondary">Cancelar</a>
    </div>

  </div>

</div>

<?php require_once __DIR__ . '/templates/footer.php'; ?>
