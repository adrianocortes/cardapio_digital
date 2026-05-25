<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

sessao_iniciar();
requer_login();

$usuario  = usuario_logado();
$perfil   = $usuario['perfil'];

$pageTitle = 'Painel de Atendimento';
require_once __DIR__ . '/../templates/header.php';
?>

<div
  class="painel-wrapper"
  x-data
  x-init="$store.painel.perfil = <?= json_encode($perfil) ?>; $store.painel.iniciar()"
>

  <div class="painel-header">
    <h1>Pedidos</h1>
    <label class="filtro-toggle">
      <input
        type="checkbox"
        x-model="$store.painel.somente_abertos"
        @change="$store.painel.carregar()"
      >
      Somente abertos
    </label>
  </div>

  <div class="painel-vazio" x-show="$store.painel.pedidos.length === 0" x-cloak>
    <p>Nenhum pedido encontrado.</p>
    <p style="font-size: var(--font-size-sm); margin-top: var(--spacing-xs);">
      Atualizando a cada 10 segundos...
    </p>
  </div>

  <div class="pedido-lista">
    <template x-for="pedido in $store.painel.pedidos" :key="pedido.id">
      <div
        class="pedido-card"
        :class="{ 'pedido-card--novo': $store.painel.eRecente(pedido.criado_em) }"
        x-data="{ expandido: false }"
      >

        <!-- Cabeçalho clicável -->
        <div class="pedido-card__header" @click="expandido = !expandido">
          <span class="pedido-card__num" x-text="'#' + pedido.id"></span>

          <div class="pedido-card__info">
            <span class="pedido-card__nome" x-text="pedido.nome_cliente"></span>
            <span class="pedido-card__hora"  x-text="pedido.criado_em_fmt"></span>
          </div>

          <div class="pedido-card__right">
            <div class="pedido-card__status-grupo">
              <span
                class="badge"
                :class="'badge--' + pedido.status"
                x-text="pedido.status_label"
              ></span>
              <span
                class="badge-responsavel"
                x-show="pedido.status === 'em_preparo' && pedido.preparado_por"
                x-text="pedido.preparado_por"
              ></span>
            </div>
            <span class="pedido-card__total"   x-text="pedido.total_fmt"></span>
            <span class="pedido-card__chevron" x-text="expandido ? '▲' : '▼'"></span>
          </div>
        </div>

        <!-- Detalhes (expandido) -->
        <div class="pedido-card__detalhes" x-show="expandido">

          <!-- Itens do pedido -->
          <div class="pedido-itens">
            <template x-for="(item, idx) in pedido.itens" :key="idx">
              <div class="pedido-item">
                <span class="pedido-item__nome" x-text="item.nome_produto"></span>
                <span class="pedido-item__qty"  x-text="'x' + item.quantidade"></span>
                <span class="pedido-item__sub"  x-text="item.subtotal_fmt"></span>
              </div>
            </template>
          </div>

          <!-- Histórico de rastreabilidade -->
          <div
            class="pedido-historico"
            x-show="pedido.pago_por || pedido.preparado_por || pedido.cancelado_por"
          >
            <p class="pedido-historico__titulo">Histórico</p>
            <template x-if="pedido.pago_por">
              <p class="pedido-historico__linha">
                ✓ Pago por <strong x-text="pedido.pago_por"></strong>
                <span x-text="pedido.pago_em_fmt ? ' às ' + pedido.pago_em_fmt : ''"></span>
              </p>
            </template>
            <template x-if="pedido.preparado_por">
              <p class="pedido-historico__linha">
                ✓ Em preparo por <strong x-text="pedido.preparado_por"></strong>
                <span x-text="pedido.preparado_em_fmt ? ' às ' + pedido.preparado_em_fmt : ''"></span>
              </p>
            </template>
            <template x-if="pedido.cancelado_por">
              <p class="pedido-historico__linha pedido-historico__linha--cancelado">
                ✗ Cancelado por <strong x-text="pedido.cancelado_por"></strong>
                <span x-text="pedido.cancelado_em_fmt ? ' às ' + pedido.cancelado_em_fmt : ''"></span>
              </p>
            </template>
          </div>

          <!-- Ações por status -->
          <div class="pedido-card__acoes">

            <template x-if="pedido.status === 'aberto'">
              <div class="acoes-grupo">
                <button
                  class="btn-status btn-pago"
                  :disabled="$store.painel.perfil === 'atendente'"
                  @click="confirm('Confirmar pagamento do Pedido #' + pedido.id + '?') && $store.painel.avancarStatus(pedido.id, 'pago')"
                >Pago</button>
                <button class="btn-status btn-preparo"
                  @click="$store.painel.avancarStatus(pedido.id, 'em_preparo')">Em preparo</button>
                <button class="btn-status btn-pronto"
                  @click="$store.painel.avancarStatus(pedido.id, 'pronto')">Pronto</button>
                <button class="btn-status btn-entregue"
                  @click="$store.painel.avancarStatus(pedido.id, 'entregue')">Entregue</button>
                <button
                  class="btn-cancelar"
                  :disabled="$store.painel.perfil === 'atendente'"
                  @click="$store.painel.cancelar(pedido.id, pedido.id)"
                >Cancelar</button>
              </div>
            </template>

            <template x-if="pedido.status === 'pago'">
              <div class="acoes-grupo">
                <button class="btn-status btn-preparo"
                  @click="$store.painel.avancarStatus(pedido.id, 'em_preparo')">Em preparo</button>
                <button class="btn-status btn-pronto"
                  @click="$store.painel.avancarStatus(pedido.id, 'pronto')">Pronto</button>
                <button class="btn-status btn-entregue"
                  @click="$store.painel.avancarStatus(pedido.id, 'entregue')">Entregue</button>
                <button
                  class="btn-cancelar"
                  :disabled="$store.painel.perfil === 'atendente'"
                  @click="$store.painel.cancelar(pedido.id, pedido.id)"
                >Cancelar</button>
              </div>
            </template>

            <template x-if="pedido.status === 'em_preparo'">
              <div class="acoes-grupo">
                <button class="btn-status btn-pronto"
                  @click="$store.painel.avancarStatus(pedido.id, 'pronto')">Pronto</button>
                <button class="btn-status btn-entregue"
                  @click="$store.painel.avancarStatus(pedido.id, 'entregue')">Entregue</button>
                <button
                  class="btn-cancelar"
                  :disabled="$store.painel.perfil === 'atendente'"
                  @click="$store.painel.cancelar(pedido.id, pedido.id)"
                >Cancelar</button>
              </div>
            </template>

            <template x-if="pedido.status === 'pronto'">
              <div class="acoes-grupo">
                <button class="btn-status btn-entregue"
                  @click="$store.painel.avancarStatus(pedido.id, 'entregue')">Entregue</button>
                <button
                  class="btn-cancelar"
                  :disabled="$store.painel.perfil === 'atendente'"
                  @click="$store.painel.cancelar(pedido.id, pedido.id)"
                >Cancelar</button>
              </div>
            </template>

            <template x-if="pedido.status === 'entregue'">
              <div class="acoes-concluido">✓ Pedido entregue</div>
            </template>

            <template x-if="pedido.status === 'cancelado'">
              <div class="acoes-concluido acoes-concluido--cancelado">✗ Pedido cancelado</div>
            </template>

          </div>
        </div>

      </div>
    </template>
  </div>

</div>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>
