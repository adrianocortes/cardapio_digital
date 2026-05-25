<?php

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/pix.php';
require_once __DIR__ . '/config/app.php';

sessao_iniciar();

// Acessar sem pedido confirmado → volta ao cardápio
if (!isset($_SESSION['ultimo_pedido'])) {
    redirecionar('/');
}

$pedido = $_SESSION['ultimo_pedido'];
unset($_SESSION['ultimo_pedido']); // Consumido uma vez — recarregar redireciona para /

// ── PIX ───────────────────────────────────────────────────────────────────

$pix_chave     = pix_chave_instancia();
$pix_payload   = '';
$pix_descricao = 'Pedido No.' . (int)$pedido['numero'] . ' - ' . $pedido['nome_cliente'];

if ($pix_chave !== '') {
    $cidade      = defined('_PIX_CIDADE') ? _PIX_CIDADE : 'Brasil';
    $pix_payload = pix_gerar_payload(
        chave:     $pix_chave,
        valor:     (float) $pedido['total'],
        nome:      APP_NAME,
        cidade:    $cidade,
        descricao: $pix_descricao
    );
}

$pageTitle = 'Pedido Confirmado!';
require_once __DIR__ . '/templates/header.php';
?>
<script>
  // Limpa o carrinho do sessionStorage ao confirmar o pedido com sucesso
  sessionStorage.removeItem('carrinho_pontoarabe');
  if (window.Alpine && Alpine.store('carrinho')) {
    Alpine.store('carrinho').itens = [];
  }
</script>

<div class="sucesso-wrapper">

  <p class="sucesso-label">Número do seu pedido</p>
  <div class="sucesso-numero">#<?= (int)$pedido['numero'] ?></div>

  <p class="sucesso-msg">
    Olá, <strong><?= s($pedido['nome_cliente']) ?></strong>! 🎉<br>
    Seu pedido foi confirmado.
  </p>

  <p class="sucesso-detalhe">
    Total: <strong><?= s(formatar_moeda((float)$pedido['total'])) ?></strong><br>
    Aguarde ser chamado pelo número <strong>#<?= (int)$pedido['numero'] ?></strong>.
  </p>

<?php if ($pix_chave !== ''): ?>
  <!-- ── Bloco PIX ──────────────────────────────────────────────────────── -->
  <div class="pix-bloco">

    <h2 class="pix-titulo">Pague com PIX</h2>
    <p class="pix-instrucao">Escaneie o QR code ou copie a chave para concluir o pagamento.</p>

    <div class="pix-valor"><?= s(formatar_moeda((float)$pedido['total'])) ?></div>

    <!-- QR Code -->
    <div class="pix-qr-wrapper">
      <div id="pix-qr"></div>
    </div>

    <!-- Payload copiável (copia e cola PIX) -->
    <div class="pix-campo">
      <label class="pix-campo__label">Copia e cola PIX</label>
      <div class="pix-campo__row">
        <span class="pix-campo__valor pix-campo__valor--truncado"><?= s($pix_payload) ?></span>
        <button
          type="button"
          class="btn-copiar"
          onclick="pixCopiar(this, <?= s(json_encode($pix_payload)) ?>)"
        >Copiar código</button>
      </div>
    </div>

  </div>
  <!-- ── /Bloco PIX ─────────────────────────────────────────────────────── -->
<?php endif; ?>

  <a href="/" class="btn btn-primary" style="margin-top: var(--spacing-lg);">
    Fazer novo pedido
  </a>

</div>

<?php if ($pix_payload !== ''): ?>
<script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
<script>
(function () {
  var payload = <?= json_encode($pix_payload) ?>;
  var el = document.getElementById('pix-qr');
  if (!el) return;

  new QRCode(el, {
    text:         payload,
    width:        220,
    height:       220,
    colorDark:    '#000000',
    colorLight:   '#ffffff',
    correctLevel: QRCode.CorrectLevel.L
  });
}());

function pixCopiar(botao, texto) {
  if (!navigator.clipboard) {
    var ta = document.createElement('textarea');
    ta.value = texto;
    ta.style.position = 'fixed';
    ta.style.opacity  = '0';
    document.body.appendChild(ta);
    ta.focus();
    ta.select();
    document.execCommand('copy');
    document.body.removeChild(ta);
    pixFeedback(botao);
    return;
  }
  navigator.clipboard.writeText(texto).then(function () {
    pixFeedback(botao);
  });
}

function pixFeedback(botao) {
  var original = botao.textContent;
  botao.textContent = 'Copiado!';
  botao.classList.add('btn-copiar--ok');
  setTimeout(function () {
    botao.textContent = original;
    botao.classList.remove('btn-copiar--ok');
  }, 2000);
}
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/templates/footer.php'; ?>
