<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/db.php';

sessao_iniciar();
requer_login();
requer_perfil('administrador');

$erro    = '';
$sucesso = '';

// ── Salvar ─────────────────────────────────────────────────────────────────

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();

    $pix_chave = trim(post('pix_chave'));

    try {
        db()->prepare(
            "INSERT INTO configuracoes (chave, valor) VALUES ('pix_chave', ?)
             ON DUPLICATE KEY UPDATE valor = VALUES(valor)"
        )->execute([$pix_chave]);

        $sucesso = 'Configurações salvas com sucesso.';
    } catch (PDOException $e) {
        $erro = 'Erro ao salvar. Tente novamente.';
    }
}

// ── Carregar valores atuais ────────────────────────────────────────────────

try {
    $stmt = db()->query("SELECT chave, valor FROM configuracoes");
    $config = [];
    foreach ($stmt->fetchAll() as $row) {
        $config[$row['chave']] = $row['valor'];
    }
} catch (PDOException) {
    $config = [];
}

$pix_chave_atual = $config['pix_chave'] ?? '';

$pageTitle = 'Configurações';
require_once __DIR__ . '/../templates/header.php';
?>

<div class="page-header">
  <h1 class="page-title">Configurações</h1>
</div>

<?php if ($erro): ?>
  <div class="alert alert-danger"><?= s($erro) ?></div>
<?php endif; ?>
<?php if ($sucesso): ?>
  <div class="alert alert-success"><?= s($sucesso) ?></div>
<?php endif; ?>

<div class="card" style="max-width: 540px;">
  <form method="POST" action="/admin/configuracoes">
    <?= campo_csrf() ?>

    <div class="form-group">
      <label class="form-label" for="pix_chave">Chave PIX</label>
      <input
        type="text"
        id="pix_chave"
        name="pix_chave"
        class="form-input"
        value="<?= s($pix_chave_atual) ?>"
        placeholder="CPF, CNPJ, e-mail, telefone ou chave aleatória"
        maxlength="77"
      >
      <p class="form-hint">
        Esta chave é exibida na tela de sucesso após cada pedido.<br>
        Deixe em branco para ocultar o bloco de pagamento PIX.<br><br>
        <strong>Atenção ao formato da chave:</strong><br>
        • CPF: somente 11 dígitos, sem pontos ou traço — ex: <code>69324255134</code><br>
        • CNPJ: somente 14 dígitos, sem formatação — ex: <code>12345678000199</code><br>
        • Telefone: com código do país — ex: <code>+5511999999999</code><br>
        • E-mail ou chave aleatória: inserir exatamente como cadastrado no banco.
      </p>
    </div>

    <div class="form-actions">
      <button type="submit" class="btn btn-primary">Salvar</button>
    </div>
  </form>
</div>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>
