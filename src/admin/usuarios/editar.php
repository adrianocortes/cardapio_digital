<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';

requer_perfil('administrador');

$id     = (int)get('id');
$logado = usuario_logado();

if ($id <= 0) {
    redirecionar('/admin/usuarios');
}

// Busca o usuário a editar
$stmt = db()->prepare('SELECT id, nome, usuario, perfil, status FROM usuarios WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$usuario_alvo = $stmt->fetch();

if (!$usuario_alvo) {
    redirecionar('/admin/usuarios');
}

$erros   = [];
$sucesso = false;

// Ação: toggle de status (botão da listagem)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('acao') === 'toggle_status') {
    csrf_verificar();

    if ((int)$usuario_alvo['id'] === (int)$logado['id']) {
        redirecionar('/admin/usuarios');
    }

    $novo_status = $usuario_alvo['status'] === 'ativo' ? 'inativo' : 'ativo';
    $upd = db()->prepare('UPDATE usuarios SET status = ? WHERE id = ?');
    $upd->execute([$novo_status, $id]);
    redirecionar('/admin/usuarios');
}

// Ação: edição do formulário
$dados = [
    'nome'    => $usuario_alvo['nome'],
    'usuario' => $usuario_alvo['usuario'],
    'perfil'  => $usuario_alvo['perfil'],
    'status'  => $usuario_alvo['status'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();

    $dados['nome']    = post('nome');
    $dados['usuario'] = post('usuario');
    $dados['perfil']  = post('perfil');
    $dados['status']  = post('status');
    $senha_nova       = post('senha');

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

    if ($senha_nova !== '' && mb_strlen($senha_nova) < 6) {
        $erros[] = 'A nova senha deve ter no mínimo 6 caracteres.';
    }

    if (!in_array($dados['perfil'], ['administrador', 'atendente'], true)) {
        $erros[] = 'Perfil inválido.';
    }

    if (!in_array($dados['status'], ['ativo', 'inativo'], true)) {
        $erros[] = 'Status inválido.';
    }

    // Impede que o admin desative ou altere o próprio perfil
    if ((int)$id === (int)$logado['id']) {
        if ($dados['status'] === 'inativo') {
            $erros[] = 'Você não pode desativar a própria conta.';
            $dados['status'] = 'ativo';
        }
        if ($dados['perfil'] !== $logado['perfil']) {
            $erros[] = 'Você não pode alterar o próprio perfil.';
            $dados['perfil'] = $logado['perfil'];
        }
    }

    // Verifica unicidade do login (exceto o próprio usuário)
    if (empty($erros)) {
        $existe = db()->prepare('SELECT id FROM usuarios WHERE usuario = ? AND id != ? LIMIT 1');
        $existe->execute([$dados['usuario'], $id]);
        if ($existe->fetch()) {
            $erros[] = 'Este usuário (login) já está em uso.';
        }
    }

    // Salva
    if (empty($erros)) {
        if ($senha_nova !== '') {
            $stmt = db()->prepare(
                'UPDATE usuarios SET nome = ?, usuario = ?, senha_hash = ?, perfil = ?, status = ? WHERE id = ?'
            );
            $stmt->execute([
                $dados['nome'],
                $dados['usuario'],
                password_hash($senha_nova, PASSWORD_BCRYPT),
                $dados['perfil'],
                $dados['status'],
                $id,
            ]);
        } else {
            $stmt = db()->prepare(
                'UPDATE usuarios SET nome = ?, usuario = ?, perfil = ?, status = ? WHERE id = ?'
            );
            $stmt->execute([
                $dados['nome'],
                $dados['usuario'],
                $dados['perfil'],
                $dados['status'],
                $id,
            ]);
        }
        $sucesso = true;
    }
}

$pageTitle = 'Editar Usuário';
require_once __DIR__ . '/../../templates/header.php';
?>

<div class="page-header">
  <h1>Editar Usuário</h1>
  <a href="/admin/usuarios" class="btn btn-secondary">← Voltar</a>
</div>

<?php if ($erros): ?>
  <div class="alert alert-danger">
    <?php foreach ($erros as $e): ?>
      <div><?= s($e) ?></div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php if ($sucesso): ?>
  <div class="alert alert-success">Usuário atualizado com sucesso.</div>
<?php endif; ?>

<div class="card">
  <form method="post" action="/admin/usuarios/editar?id=<?= $id ?>" novalidate>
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
      <p class="form-hint">Sem espaços.</p>
    </div>

    <div class="form-group">
      <label class="form-label" for="senha">Nova senha</label>
      <input class="form-input" type="password" id="senha" name="senha"
             autocomplete="new-password" minlength="6">
      <p class="form-hint">Deixe em branco para manter a senha atual.</p>
    </div>

    <div class="form-group">
      <label class="form-label" for="perfil">Perfil</label>
      <select class="form-select" id="perfil" name="perfil"
              <?= (int)$id === (int)$logado['id'] ? 'disabled' : '' ?>>
        <option value="atendente"     <?= $dados['perfil'] === 'atendente'     ? 'selected' : '' ?>>Atendente</option>
        <option value="administrador" <?= $dados['perfil'] === 'administrador' ? 'selected' : '' ?>>Administrador</option>
      </select>
      <?php if ((int)$id === (int)$logado['id']): ?>
        <input type="hidden" name="perfil" value="<?= s($dados['perfil']) ?>">
        <p class="form-hint">Você não pode alterar o próprio perfil.</p>
      <?php endif; ?>
    </div>

    <div class="form-group">
      <label class="form-label" for="status">Status</label>
      <select class="form-select" id="status" name="status"
              <?= (int)$id === (int)$logado['id'] ? 'disabled' : '' ?>>
        <option value="ativo"   <?= $dados['status'] === 'ativo'   ? 'selected' : '' ?>>Ativo</option>
        <option value="inativo" <?= $dados['status'] === 'inativo' ? 'selected' : '' ?>>Inativo</option>
      </select>
      <?php if ((int)$id === (int)$logado['id']): ?>
        <input type="hidden" name="status" value="ativo">
        <p class="form-hint">Você não pode desativar a própria conta.</p>
      <?php endif; ?>
    </div>

    <div class="form-actions">
      <button type="submit" class="btn btn-primary">Salvar alterações</button>
      <a href="/admin/usuarios" class="btn btn-secondary">Cancelar</a>
    </div>
  </form>
</div>

<?php require_once __DIR__ . '/../../templates/footer.php'; ?>
