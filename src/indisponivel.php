<?php

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

sessao_iniciar();

$indisponiveis = $_SESSION['indisponiveis'] ?? [];
unset($_SESSION['indisponiveis']);

// Acesso direto sem dados de sessão — volta ao cardápio
if (empty($indisponiveis)) {
    redirecionar('/');
}

$ids_json       = json_encode(array_column($indisponiveis, 'id'));
$tem_pendentes  = !empty($_SESSION['carrinho_pendente']);

$pageTitle = 'Pedido Incompleto';
require_once __DIR__ . '/templates/header.php';
?>

<div
  class="indisponivel-wrapper"
  x-data="{ ids: <?= $ids_json ?> }"
>

  <div class="indisponivel-icone" aria-hidden="true">⚠️</div>

  <h1 class="indisponivel-titulo">Alguns itens acabaram</h1>

  <p class="indisponivel-msg">
    Os itens abaixo não estão mais disponíveis e não puderam ser incluídos no seu pedido:
  </p>

  <ul class="indisponivel-lista">
    <?php foreach ($indisponiveis as $item): ?>
      <li><?= s($item['nome']) ?></li>
    <?php endforeach; ?>
  </ul>

  <p class="indisponivel-orientacao">
    Clique em <strong>Continuar</strong> para prosseguir sem esses itens.
    <?php if (!$tem_pendentes): ?>
      Você poderá escolher novamente no cardápio.
    <?php endif; ?>
  </p>

  <div class="indisponivel-acoes">
    <button
      class="btn btn-primary"
      @click="
        ids.forEach(id => $store.carrinho.remover(id));
        if ($store.carrinho.count > 0) {
          window.location.href = '/carrinho';
        } else {
          $store.carrinho.limpar();
          window.location.href = '/';
        }
      "
    >Continuar</button>
  </div>

</div>

<?php require_once __DIR__ . '/templates/footer.php'; ?>
