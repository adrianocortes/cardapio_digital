<?php

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

sessao_iniciar();

// Redireciona usuário já autenticado para a área correta
if (esta_logado()) {
    $usuario = usuario_logado();
    redirecionar(url_pos_login($usuario['perfil']));
}

$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();

    $login = post('usuario');
    $senha = post('senha');

    if ($login === '' || $senha === '') {
        $erro = 'Preencha usuário e senha.';
    } elseif (fazer_login($login, $senha)) {
        $usuario = usuario_logado();
        redirecionar(url_pos_login($usuario['perfil']));
    } else {
        $erro = 'Usuário ou senha inválidos.';
    }
}

$pageTitle = 'Login';
require_once __DIR__ . '/templates/header.php';
?>

<div class="login-wrapper">
  <div class="card login-card">
    <h1><?= s(APP_NAME) ?></h1>

    <?php if ($erro): ?>
      <div class="alert alert-danger"><?= s($erro) ?></div>
    <?php endif; ?>

    <form method="post" action="/login" novalidate>
      <?= campo_csrf() ?>

      <div class="form-group">
        <label class="form-label" for="usuario">Usuário</label>
        <input
          class="form-input"
          type="text"
          id="usuario"
          name="usuario"
          value="<?= s(post('usuario')) ?>"
          autocomplete="username"
          required
          autofocus
        >
      </div>

      <div class="form-group">
        <label class="form-label" for="senha">Senha</label>
        <input
          class="form-input"
          type="password"
          id="senha"
          name="senha"
          autocomplete="current-password"
          required
        >
      </div>

      <button type="submit" class="btn btn-primary" style="width:100%;">Entrar</button>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/templates/footer.php'; ?>
