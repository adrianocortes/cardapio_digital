<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/helpers.php';
$pageTitle = 'Acesso negado';
require_once __DIR__ . '/header.php';
?>

<div class="card" style="text-align:center; margin-top: var(--spacing-xl);">
  <h2>Acesso negado</h2>
  <p style="color: var(--color-text-muted); margin-top: var(--spacing-md);">
    Você não tem permissão para acessar esta página.
  </p>
  <a href="/" class="btn btn-primary" style="margin-top: var(--spacing-lg);">Voltar ao início</a>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
