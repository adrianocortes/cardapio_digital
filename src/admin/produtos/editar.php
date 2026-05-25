<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';

requer_perfil('administrador');

$id = (int)get('id');
if ($id <= 0) redirecionar('/admin/produtos');

$stmt = db()->prepare('SELECT * FROM produtos WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$produto = $stmt->fetch();
if (!$produto) redirecionar('/admin/produtos');

$erros   = [];
$sucesso = false;

// ── Toggle de status (POST vindo da listagem) ─────────────────

if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('acao') === 'toggle_status') {
    csrf_verificar();
    $novo = $produto['status'] === 'ativo' ? 'inativo' : 'ativo';
    db()->prepare('UPDATE produtos SET status = ? WHERE id = ?')->execute([$novo, $id]);
    redirecionar('/admin/produtos');
}

// ── Salvar edição ─────────────────────────────────────────────

$dados = [
    'nome'      => $produto['nome'],
    'descricao' => $produto['descricao'] ?? '',
    'categoria' => $produto['categoria'],
    'preco'     => number_format((float)$produto['preco'], 2, '.', ''),
    'status'    => $produto['status'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();

    $dados['nome']      = post('nome');
    $dados['descricao'] = post('descricao');
    $dados['categoria'] = post('categoria');
    $dados['preco']     = post('preco');
    $dados['status']    = post('status');
    $remover_imagem     = isset($_POST['remover_imagem']);

    if ($dados['nome'] === '') {
        $erros[] = 'O nome é obrigatório.';
    } elseif (mb_strlen($dados['nome']) > 100) {
        $erros[] = 'O nome deve ter no máximo 100 caracteres.';
    }

    if (mb_strlen($dados['descricao']) > 300) {
        $erros[] = 'A descrição deve ter no máximo 300 caracteres.';
    }

    if (!in_array($dados['categoria'], ['comidas', 'bebidas'], true)) {
        $erros[] = 'Categoria inválida.';
    }

    $preco_float = filter_var(str_replace(',', '.', $dados['preco']), FILTER_VALIDATE_FLOAT);
    if ($preco_float === false || $preco_float <= 0) {
        $erros[] = 'O preço deve ser um valor maior que zero.';
    }

    if (!in_array($dados['status'], ['ativo', 'inativo'], true)) {
        $erros[] = 'Status inválido.';
    }

    $imagem_final = $produto['imagem_arquivo'];

    if (empty($erros)) {
        if ($remover_imagem) {
            remover_imagem_produto($produto['imagem_arquivo']);
            $imagem_final = null;
        } elseif (isset($_FILES['imagem']) && $_FILES['imagem']['error'] !== UPLOAD_ERR_NO_FILE) {
            try {
                $imagem_final = upload_imagem_produto('imagem', $produto['imagem_arquivo']);
            } catch (RuntimeException $e) {
                $erros[] = $e->getMessage();
            }
        }
    }

    if (empty($erros)) {
        db()->prepare(
            'UPDATE produtos SET nome = ?, descricao = ?, categoria = ?, preco = ?,
             imagem_arquivo = ?, status = ? WHERE id = ?'
        )->execute([
            $dados['nome'],
            $dados['descricao'] !== '' ? $dados['descricao'] : null,
            $dados['categoria'],
            $preco_float,
            $imagem_final,
            $dados['status'],
            $id,
        ]);
        $stmt->execute([$id]);
        $produto = $stmt->fetch();
        $sucesso = true;
    }
}

$pageTitle = 'Editar Produto';
require_once __DIR__ . '/../../templates/header.php';
?>

<div class="page-header">
  <h1>Editar Produto</h1>
  <a href="/admin/produtos" class="btn btn-secondary">← Voltar</a>
</div>

<?php if ($erros): ?>
  <div class="alert alert-danger">
    <?php foreach ($erros as $e): ?>
      <div><?= s($e) ?></div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php if ($sucesso): ?>
  <div class="alert alert-success">Produto atualizado com sucesso.</div>
<?php endif; ?>

<div class="card">
  <form method="post" action="/admin/produtos/editar?id=<?= $id ?>"
        enctype="multipart/form-data" novalidate>
    <?= campo_csrf() ?>

    <div class="form-group">
      <label class="form-label" for="nome">Nome</label>
      <input class="form-input" type="text" id="nome" name="nome"
             value="<?= s($dados['nome']) ?>" maxlength="100" required autofocus>
    </div>

    <div class="form-group">
      <label class="form-label" for="descricao">
        Descrição <span style="font-weight:normal; color:var(--color-text-muted)">(opcional)</span>
      </label>
      <textarea class="form-input" id="descricao" name="descricao"
                maxlength="300" rows="2" style="resize:vertical"><?= s($dados['descricao']) ?></textarea>
    </div>

    <div class="form-group">
      <label class="form-label" for="categoria">Categoria</label>
      <select class="form-select" id="categoria" name="categoria">
        <option value="comidas" <?= $dados['categoria'] === 'comidas' ? 'selected' : '' ?>>Comidas</option>
        <option value="bebidas" <?= $dados['categoria'] === 'bebidas' ? 'selected' : '' ?>>Bebidas</option>
      </select>
    </div>

    <div class="form-group">
      <label class="form-label" for="preco">Preço (R$)</label>
      <input class="form-input" type="text" id="preco" name="preco"
             value="<?= s($dados['preco']) ?>" inputmode="decimal" required>
    </div>

    <div class="form-group">
      <label class="form-label">Imagem</label>

      <?php if ($produto['imagem_arquivo']): ?>
        <div style="display:flex; align-items:center; gap:var(--spacing-md); margin-bottom:var(--spacing-sm);">
          <img
            src="<?= s(url_imagem_produto($produto['imagem_arquivo'])) ?>"
            alt="Imagem atual"
            style="width:80px; height:80px; object-fit:cover; border-radius:var(--border-radius);"
          >
          <div>
            <p class="form-hint" style="margin-bottom:var(--spacing-xs);">Imagem atual</p>
            <label style="display:flex; align-items:center; gap:var(--spacing-xs); cursor:pointer;">
              <input type="checkbox" name="remover_imagem" value="1">
              Remover imagem atual
            </label>
          </div>
        </div>
      <?php else: ?>
        <p class="form-hint" style="margin-bottom:var(--spacing-sm);">Nenhuma imagem cadastrada.</p>
      <?php endif; ?>

      <input class="form-input" type="file" id="imagem" name="imagem"
             accept="image/jpeg,image/png,image/webp,image/gif">
      <p class="form-hint">
        <?= $produto['imagem_arquivo'] ? 'Envie um novo arquivo para substituir.' : 'JPG, PNG, WebP ou GIF.' ?>
        Máximo 2 MB.
      </p>
    </div>

    <div class="form-group">
      <label class="form-label" for="status">Status</label>
      <select class="form-select" id="status" name="status">
        <option value="ativo"   <?= $dados['status'] === 'ativo'   ? 'selected' : '' ?>>Ativo</option>
        <option value="inativo" <?= $dados['status'] === 'inativo' ? 'selected' : '' ?>>Inativo</option>
      </select>
    </div>

    <div class="form-actions">
      <button type="submit" class="btn btn-primary">Salvar alterações</button>
      <a href="/admin/produtos" class="btn btn-secondary">Cancelar</a>
    </div>
  </form>
</div>

<?php require_once __DIR__ . '/../../templates/footer.php'; ?>
