<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';

requer_perfil('administrador');

$erros = [];
$dados = [
    'nome'      => '',
    'descricao' => '',
    'categoria' => 'comidas',
    'preco'     => '',
    'status'    => 'ativo',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();

    $dados['nome']      = post('nome');
    $dados['descricao'] = post('descricao');
    $dados['categoria'] = post('categoria');
    $dados['preco']     = post('preco');
    $dados['status']    = post('status');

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
        $erros[] = 'O preço deve ser um valor maior que zero (ex: 5.00 ou 5,00).';
    }

    if (!in_array($dados['status'], ['ativo', 'inativo'], true)) {
        $erros[] = 'Status inválido.';
    }

    $imagem_arquivo = null;
    if (empty($erros)) {
        try {
            $imagem_arquivo = upload_imagem_produto('imagem');
        } catch (RuntimeException $e) {
            $erros[] = $e->getMessage();
        }
    }

    if (empty($erros)) {
        $stmt = db()->prepare(
            'INSERT INTO produtos (nome, descricao, categoria, preco, imagem_arquivo, status)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $dados['nome'],
            $dados['descricao'] !== '' ? $dados['descricao'] : null,
            $dados['categoria'],
            $preco_float,
            $imagem_arquivo,
            $dados['status'],
        ]);
        redirecionar('/admin/produtos');
    }
}

$pageTitle = 'Novo Produto';
require_once __DIR__ . '/../../templates/header.php';
?>

<div class="page-header">
  <h1>Novo Produto</h1>
  <a href="/admin/produtos" class="btn btn-secondary">← Voltar</a>
</div>

<?php if ($erros): ?>
  <div class="alert alert-danger">
    <?php foreach ($erros as $e): ?>
      <div><?= s($e) ?></div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<div class="card">
  <form method="post" action="/admin/produtos/novo" enctype="multipart/form-data" novalidate>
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
                maxlength="300" rows="2"
                style="resize:vertical"><?= s($dados['descricao']) ?></textarea>
      <p class="form-hint">Máximo 300 caracteres. Exibida abaixo do nome no cardápio.</p>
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
             value="<?= s($dados['preco']) ?>" placeholder="Ex: 5.00"
             inputmode="decimal" required>
      <p class="form-hint">Use ponto ou vírgula como separador decimal.</p>
    </div>

    <div class="form-group">
      <label class="form-label" for="imagem">
        Imagem <span style="font-weight:normal; color:var(--color-text-muted)">(opcional)</span>
      </label>
      <input class="form-input" type="file" id="imagem" name="imagem"
             accept="image/jpeg,image/png,image/webp,image/gif">
      <p class="form-hint">JPG, PNG, WebP ou GIF. Máximo 2 MB.</p>
    </div>

    <div class="form-group">
      <label class="form-label" for="status">Status</label>
      <select class="form-select" id="status" name="status">
        <option value="ativo"   <?= $dados['status'] === 'ativo'   ? 'selected' : '' ?>>Ativo</option>
        <option value="inativo" <?= $dados['status'] === 'inativo' ? 'selected' : '' ?>>Inativo</option>
      </select>
    </div>

    <div class="form-actions">
      <button type="submit" class="btn btn-primary">Criar produto</button>
      <a href="/admin/produtos" class="btn btn-secondary">Cancelar</a>
    </div>
  </form>
</div>

<?php require_once __DIR__ . '/../../templates/footer.php'; ?>
