<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';

requer_perfil('administrador');

$usuarios = db()->query(
    'SELECT id, nome, usuario, perfil, status, criado_em FROM usuarios ORDER BY nome'
)->fetchAll();

$pageTitle = 'Usuários';
require_once __DIR__ . '/../../templates/header.php';
?>

<div class="page-header">
  <h1>Usuários</h1>
  <a href="/admin/usuarios/novo" class="btn btn-primary">+ Novo usuário</a>
</div>

<div class="table-wrapper">
  <table class="table">
    <thead>
      <tr>
        <th>Nome</th>
        <th>Login</th>
        <th>Perfil</th>
        <th>Status</th>
        <th>Ações</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($usuarios as $u): ?>
      <tr>
        <td><?= s($u['nome']) ?></td>
        <td><?= s($u['usuario']) ?></td>
        <td>
          <span class="badge badge-<?= $u['perfil'] === 'administrador' ? 'admin' : 'atendente' ?>">
            <?= $u['perfil'] === 'administrador' ? 'Administrador' : 'Atendente' ?>
          </span>
        </td>
        <td>
          <span class="badge badge-<?= s($u['status']) ?>">
            <?= $u['status'] === 'ativo' ? 'Ativo' : 'Inativo' ?>
          </span>
        </td>
        <td>
          <a href="/admin/usuarios/editar?id=<?= (int)$u['id'] ?>" class="btn btn-secondary btn-sm">Editar</a>

          <?php
          $logado = usuario_logado();
          // Impede que o admin desative ou altere o próprio perfil
          if ((int)$u['id'] !== (int)$logado['id']):
          ?>
            <form method="post" action="/admin/usuarios/editar?id=<?= (int)$u['id'] ?>" style="display:inline;">
              <?= campo_csrf() ?>
              <input type="hidden" name="acao" value="toggle_status">
              <button
                type="submit"
                class="btn btn-sm <?= $u['status'] === 'ativo' ? 'btn-danger' : 'btn-secondary' ?>"
                onclick="return confirm('<?= $u['status'] === 'ativo' ? 'Desativar este usuário?' : 'Ativar este usuário?' ?>')"
              >
                <?= $u['status'] === 'ativo' ? 'Desativar' : 'Ativar' ?>
              </button>
            </form>
          <?php endif; ?>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php require_once __DIR__ . '/../../templates/footer.php'; ?>
