<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';

requer_perfil('administrador');

$erros = [];
$dados = ['nome' => '', 'usuario' => '', 'perfil' => 'atendente', 'status' => 'ativo'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();

    $dados['nome']    = post('nome');
    $dados['usuario'] = post('usuario');
    $dados['perfil']  = post('perfil');
    $dados['status']  = post('status');
    $senha            = post('senha');

    // Validações
    if ($dados['nome'] === '') {
        $erros[] = 'O nome é obrigatório.';
    } elseif (mb_strlen($dados['nome']) > 100) {
        $erros[] = 'O nome deve ter no máximo 100 caracteres.';
    }

    if ($dados['usuario'] === '') {
        $erros[] = 'O usuário (login) é obrigatório.';
    } elseif (mb_strlen($dados['usuario']) > 50) {
        $erros[] = 'O usuário deve ter no máximo 50 caracteres.';
    } elseif (preg_match('/\s/', $dados['usuario'])) {
        $erros[] = 'O usuário não pode conter espaços.';
    }

    if ($senha === '') {
        $erros[] = 'A senha é obrigatória.';
    } elseif (mb_strlen($senha) < 6) {
        $erros[] = 'A senha deve ter no mínimo 6 caracteres.';
    }

    if (!in_array($dados['perfil'], ['administrador', 'atendente'], true)) {
        $erros[] = 'Perfil inválido.';
    }

    if (!in_array($dados['status'], ['ativo', 'inativo'], true)) {
        $erros[] = 'Status inválido.';
    }

    // Verifica unicidade do login
    if (empty($erros)) {
        $existe = db()->prepare('SELECT id FROM usuarios WHERE usuario = ? LIMIT 1');
        $existe->execute([$dados['usuario']]);
        if ($existe->fetch()) {
            $erros[] = 'Este usuário (login) já está em uso.';
        }
    }

    // Cria o usuário
    if (empty($erros)) {
        $stmt = db()->prepare(
            'INSERT INTO usuarios (nome, usuario, senha_hash, perfil, status)
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $dados['nome'],
            $dados['usuario'],
            password_hash($senha, PASSWORD_BCRYPT),
            $dados['perfil'],
            $dados['status'],
        ]);
        redirecionar('/admin/usuarios');
    }
}

$pageTitle = 'Novo Usuário';
require_once __DIR__ . '/../../templates/header.php';
?>

<div class="page-header">
  <h1>Novo Usuário</h1>
  <a href="/admin/usuarios" class="btn btn-secondary">← Voltar</a>
</div>

<?php if ($erros): ?>
  <div class="alert alert-danger">
    <?php foreach ($erros as $e): ?>
      <div><?= s($e) ?></div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<div class="card">
  <form method="post" action="/admin/usuarios/novo" novalidate>
    <?= campo_csrf() ?>

    <div class="form-group">
      <label class="form-label" for="nome">Nome</label>
      <input class="form-input" type="text" id="nome" name="nome"
             value="<?= s($dados['nome']) ?>" maxlength="100" required autofocus>
    </div>

    <div class="form-group">
      <label class="form-label" for="usuario">Usuário (login)</label>
      <input class="form-input" type="text" id="usuario" name="usuario"
             value="<?= s($dados['usuario']) ?>" maxlength="50" autocomplete="off" required>
      <p class="form-hint">Sem espaços. Será usado para entrar no sistema.</p>
    </div>

    <div class="form-group">
      <label class="form-label" for="senha">Senha</label>
      <input class="form-input" type="password" id="senha" name="senha"
             autocomplete="new-password" minlength="6" required>
      <p class="form-hint">Mínimo de 6 caracteres.</p>
    </div>

    <div class="form-group">
      <label class="form-label" for="perfil">Perfil</label>
      <select class="form-select" id="perfil" name="perfil">
        <option value="atendente"     <?= $dados['perfil'] === 'atendente'     ? 'selected' : '' ?>>Atendente</option>
        <option value="administrador" <?= $dados['perfil'] === 'administrador' ? 'selected' : '' ?>>Administrador</option>
      </select>
    </div>

    <div class="form-group">
      <label class="form-label" for="status">Status</label>
      <select class="form-select" id="status" name="status">
        <option value="ativo"   <?= $dados['status'] === 'ativo'   ? 'selected' : '' ?>>Ativo</option>
        <option value="inativo" <?= $dados['status'] === 'inativo' ? 'selected' : '' ?>>Inativo</option>
      </select>
    </div>

    <div class="form-actions">
      <button type="submit" class="btn btn-primary">Criar usuário</button>
      <a href="/admin/usuarios" class="btn btn-secondary">Cancelar</a>
    </div>
  </form>
</div>

<?php require_once __DIR__ . '/../../templates/footer.php'; ?>
