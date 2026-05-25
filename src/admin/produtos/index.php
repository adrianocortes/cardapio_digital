<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';

requer_perfil('administrador');

$produtos = db()->query(
    'SELECT id, nome, categoria, preco, imagem_arquivo, status
     FROM produtos
     ORDER BY categoria ASC, nome ASC'
)->fetchAll();

$pageTitle = 'Produtos';
require_once __DIR__ . '/../../templates/header.php';
?>

<div class="page-header">
  <h1>Produtos</h1>
  <a href="/admin/produtos/novo" class="btn btn-primary">+ Novo produto</a>
</div>

<div class="table-wrapper">
  <table class="table">
    <thead>
      <tr>
        <th>Imagem</th>
        <th>Nome</th>
        <th>Categoria</th>
        <th>Preço</th>
        <th>Status</th>
        <th>Ações</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($produtos as $p): ?>
      <tr>
        <td>
          <img
            class="produto-thumb"
            src="<?= s(url_imagem_produto($p['imagem_arquivo'])) ?>"
            alt="<?= s($p['nome']) ?>"
          >
        </td>
        <td><?= s($p['nome']) ?></td>
        <td><?= $p['categoria'] === 'comidas' ? 'Comidas' : 'Bebidas' ?></td>
        <td><?= s(formatar_moeda((float)$p['preco'])) ?></td>
        <td>
          <span class="badge badge-<?= s($p['status']) ?>">
            <?= $p['status'] === 'ativo' ? 'Ativo' : 'Inativo' ?>
          </span>
        </td>
        <td>
          <a href="/admin/produtos/editar?id=<?= (int)$p['id'] ?>" class="btn btn-secondary btn-sm">Editar</a>

          <form method="post" action="/admin/produtos/editar?id=<?= (int)$p['id'] ?>" style="display:inline;">
            <?= campo_csrf() ?>
            <input type="hidden" name="acao" value="toggle_status">
            <button
              type="submit"
              class="btn btn-sm <?= $p['status'] === 'ativo' ? 'btn-danger' : 'btn-secondary' ?>"
              onclick="return confirm('<?= $p['status'] === 'ativo' ? 'Desativar este produto?' : 'Ativar este produto?' ?>')"
            >
              <?= $p['status'] === 'ativo' ? 'Desativar' : 'Ativar' ?>
            </button>
          </form>
        </td>
      </tr>
      <?php endforeach; ?>

      <?php if (empty($produtos)): ?>
      <tr>
        <td colspan="6" style="text-align:center; color: var(--color-text-muted); padding: var(--spacing-xl);">
          Nenhum produto cadastrado ainda.
        </td>
      </tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<?php require_once __DIR__ . '/../../templates/footer.php'; ?>
