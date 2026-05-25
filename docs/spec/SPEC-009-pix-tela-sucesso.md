# SPEC-009 — PIX na Tela de Sucesso

- **Status:** Pronto para implementação ✓
- **PRD de origem:** PRD-009-pix-tela-sucesso.md
- **Versão:** 1.0
- **Data:** 2026-05-22
- **Depende de:** SPEC-004 (sucesso.php), SPEC-008 (identity.php por instância)

---

## Resumo

Após confirmar o pedido, o cliente vê um bloco de pagamento PIX na tela de sucesso:
chave copiável, descrição sugerida copiável e QR code gerado dinamicamente.

**Abordagem técnica:**
- Payload PIX gerado em PHP puro seguindo o padrão **EMV BR Code** do Banco Central — sem API externa, sem Composer.
- QR code renderizado no browser via **`qrcode.js`** (CDN, assim como o Alpine.js).
- Chave PIX armazenada na tabela `configuracoes` do banco — editável pelo admin no painel.
- Cidade do estabelecimento como constante `_PIX_CIDADE` no `identity.php` de cada tema.

---

## Novos Arquivos

### `db/migrations/007_create_configuracoes.sql`

```sql
-- Migration 007: Tabela de configurações da instância
-- PRD-009 — PIX na Tela de Sucesso
-- Data: 2026-05-22

CREATE TABLE IF NOT EXISTS `configuracoes` (
  `chave` VARCHAR(100) NOT NULL,
  `valor` TEXT        NOT NULL,
  PRIMARY KEY (`chave`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Chave PIX vazia por padrão — admin preenche pelo painel
INSERT IGNORE INTO `configuracoes` (`chave`, `valor`) VALUES ('pix_chave', '');
```

---

### `src/includes/pix.php`

Duas funções públicas:
- `pix_chave_instancia()` — lê a chave PIX da tabela `configuracoes`.
- `pix_gerar_payload()` — gera o payload EMV BR Code completo com CRC16.

```php
<?php

require_once __DIR__ . '/db.php';

/**
 * Retorna a chave PIX configurada para esta instância.
 * Retorna string vazia se não configurada.
 */
function pix_chave_instancia(): string
{
    try {
        $stmt = db()->prepare(
            "SELECT valor FROM configuracoes WHERE chave = 'pix_chave' LIMIT 1"
        );
        $stmt->execute();
        return (string) ($stmt->fetchColumn() ?? '');
    } catch (PDOException) {
        return '';
    }
}

/**
 * Gera o payload EMV BR Code (PIX estático com valor).
 * Segue a especificação do Banco Central do Brasil.
 *
 * @param string $chave        Chave PIX do recebedor
 * @param float  $valor        Valor da transação
 * @param string $nome         Nome do recebedor (máx. 25 caracteres)
 * @param string $cidade       Cidade do recebedor (máx. 15 caracteres)
 * @param string $descricao    Texto exibido no app do banco (máx. 50 caracteres)
 */
function pix_gerar_payload(
    string $chave,
    float  $valor,
    string $nome,
    string $cidade,
    string $descricao = ''
): string {
    // Trunca campos conforme limites da especificação EMV
    $nome      = mb_substr(trim($nome),      0, 25, 'UTF-8');
    $cidade    = mb_substr(trim($cidade),    0, 15, 'UTF-8');
    $descricao = mb_substr(trim($descricao), 0, 50, 'UTF-8');

    // Helper: monta campo EMV no formato ID + tamanho (2 dígitos) + valor
    $campo = static function (string $id, string $val): string {
        return $id . str_pad(strlen($val), 2, '0', STR_PAD_LEFT) . $val;
    };

    // Campo 26 — Merchant Account Information
    $gui = $campo('00', 'BR.GOV.BCB.PIX');
    $key = $campo('01', $chave);
    $desc = $descricao !== '' ? $campo('02', $descricao) : '';
    $mai = $campo('26', $gui . $key . $desc);

    // Campo 62 — Additional Data Field (txid = *** para QR estático)
    $adf = $campo('62', $campo('05', '***'));

    // Valor formatado sem separador de milhar
    $valor_fmt = number_format($valor, 2, '.', '');

    // Monta payload sem o CRC
    $payload =
        $campo('00', '01')          . // Payload Format Indicator
        $mai                        . // Merchant Account Information
        $campo('52', '0000')        . // Merchant Category Code
        $campo('53', '986')         . // Transaction Currency (BRL)
        $campo('54', $valor_fmt)    . // Transaction Amount
        $campo('58', 'BR')          . // Country Code
        $campo('59', $nome)         . // Merchant Name
        $campo('60', $cidade)       . // Merchant City
        $adf                        . // Additional Data
        '6304';                       // CRC16 placeholder (valor calculado abaixo)

    return $payload . _pix_crc16($payload);
}

/**
 * Calcula CRC16/CCITT-FALSE conforme especificação EMV.
 * @internal
 */
function _pix_crc16(string $str): string
{
    $crc = 0xFFFF;
    for ($i = 0, $len = strlen($str); $i < $len; $i++) {
        $crc ^= ord($str[$i]) << 8;
        for ($j = 0; $j < 8; $j++) {
            $crc = ($crc & 0x8000)
                ? (($crc << 1) ^ 0x1021) & 0xFFFF
                : ($crc << 1) & 0xFFFF;
        }
    }
    return strtoupper(str_pad(dechex($crc), 4, '0', STR_PAD_LEFT));
}
```

---

### `src/admin/configuracoes.php`

Tela do painel para o administrador editar a chave PIX.

```php
<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/db.php';

sessao_iniciar();
requer_login();
requer_perfil('administrador');

$erro  = '';
$sucesso = '';

// ── Salvar ────────────────────────────────────────────────────────────────────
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

// ── Carregar valores atuais ───────────────────────────────────────────────────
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
        class="form-control"
        value="<?= s($pix_chave_atual) ?>"
        placeholder="CPF, CNPJ, e-mail, telefone ou chave aleatória"
        maxlength="77"
      >
      <p class="form-hint">
        Esta chave é exibida na tela de sucesso após cada pedido.<br>
        Deixe em branco para ocultar o bloco de pagamento PIX.
      </p>
    </div>

    <div class="form-actions">
      <button type="submit" class="btn btn-primary">Salvar</button>
    </div>
  </form>
</div>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>
```

---

## Arquivos Modificados

### `src/sucesso.php`

Substituição completa do arquivo. Carrega a chave PIX, gera o payload EMV e exibe o bloco.

```php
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

// ── PIX ───────────────────────────────────────────────────────────────────────
$pix_chave   = pix_chave_instancia();
$pix_payload = '';
$pix_descricao = 'Pedido #' . (int)$pedido['numero'] . ' - ' . $pedido['nome_cliente'];

if ($pix_chave !== '') {
    $cidade = defined('_PIX_CIDADE') ? _PIX_CIDADE : 'Brasil';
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
  <!-- ── Bloco PIX ─────────────────────────────────────────────────────── -->
  <div class="pix-bloco">

    <h2 class="pix-titulo">Pague com PIX</h2>
    <p class="pix-instrucao">Escaneie o QR code ou copie a chave para concluir o pagamento.</p>

    <div class="pix-valor"><?= s(formatar_moeda((float)$pedido['total'])) ?></div>

    <!-- QR Code -->
    <div class="pix-qr-wrapper">
      <canvas id="pix-qr"></canvas>
    </div>

    <!-- Chave PIX copiável -->
    <div class="pix-campo">
      <label class="pix-campo__label">Chave PIX</label>
      <div class="pix-campo__row">
        <span class="pix-campo__valor"><?= s($pix_chave) ?></span>
        <button
          type="button"
          class="btn-copiar"
          onclick="pixCopiar(this, <?= json_encode($pix_chave) ?>)"
        >Copiar chave</button>
      </div>
    </div>

    <!-- Descrição sugerida copiável -->
    <div class="pix-campo">
      <label class="pix-campo__label">Descrição sugerida</label>
      <div class="pix-campo__row">
        <span class="pix-campo__valor"><?= s($pix_descricao) ?></span>
        <button
          type="button"
          class="btn-copiar"
          onclick="pixCopiar(this, <?= json_encode($pix_descricao) ?>)"
        >Copiar</button>
      </div>
    </div>

  </div>
  <!-- ── /Bloco PIX ────────────────────────────────────────────────────── -->
<?php endif; ?>

  <a href="/" class="btn btn-primary" style="margin-top: var(--spacing-lg);">
    Fazer novo pedido
  </a>

</div>

<?php if ($pix_payload !== ''): ?>
<script src="https://cdn.jsdelivr.net/npm/qrcode@1.5.3/build/qrcode.min.js"></script>
<script>
(function () {
  var payload = <?= json_encode($pix_payload) ?>;
  var canvas  = document.getElementById('pix-qr');
  if (!canvas) return;

  QRCode.toCanvas(canvas, payload, {
    width:  240,
    margin: 2,
    color:  { dark: '#000000', light: '#ffffff' }
  }, function (err) {
    if (err) console.error('PIX QR Code:', err);
  });
}());

function pixCopiar(botao, texto) {
  if (!navigator.clipboard) {
    // Fallback para dispositivos sem suporte a clipboard API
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
```

---

### `src/templates/header.php`

Adicionar link "Configurações" no menu do administrador.

**Trecho atual (linhas 32–34):**
```php
      <a href="/admin/usuarios">Usuários</a>
      <a href="/admin/produtos">Produtos</a>
      <a href="/admin/relatorios">Relatórios</a>
```

**Substituir por:**
```php
      <a href="/admin/usuarios">Usuários</a>
      <a href="/admin/produtos">Produtos</a>
      <a href="/admin/relatorios">Relatórios</a>
      <a href="/admin/configuracoes">Configurações</a>
```

---

### `src/.htaccess`

Adicionar rota para a nova página de configurações. Inserir **antes** do bloco de arquivos/diretórios reais (junto com as outras rotas de relatórios no topo):

```apache
RewriteRule ^admin/configuracoes$ admin/configuracoes.php [L]
```

**Posição correta — arquivo completo após a alteração:**
```apache
Options -Indexes +FollowSymLinks

RewriteEngine On

# Rotas com pasta física — vêm ANTES do bloco de arquivos/dirs reais
RewriteRule ^admin/relatorios/?$         admin/relatorios/resumo.php [QSA,L]
RewriteRule ^admin/relatorios/resumo/?$  admin/relatorios/resumo.php [QSA,L]
RewriteRule ^admin/relatorios/detalhe/?$ admin/relatorios/detalhe.php [QSA,L]
RewriteRule ^admin/configuracoes$        admin/configuracoes.php [L]

# Serve arquivos e diretórios reais diretamente (assets, etc.)
RewriteCond %{REQUEST_FILENAME} -f [OR]
RewriteCond %{REQUEST_FILENAME} -d
RewriteRule ^ - [L]

# Rotas limpas
RewriteRule ^login$                    login.php [L]
RewriteRule ^logout$                   logout.php [L]
RewriteRule ^admin/usuarios$           admin/usuarios/index.php [L]
RewriteRule ^admin/usuarios/novo$      admin/usuarios/novo.php [L]
RewriteRule ^admin/usuarios/editar$    admin/usuarios/editar.php [QSA,L]
RewriteRule ^admin/produtos$           admin/produtos/index.php [L]
RewriteRule ^admin/produtos/novo$      admin/produtos/novo.php [L]
RewriteRule ^admin/produtos/editar$    admin/produtos/editar.php [QSA,L]
RewriteRule ^painel$                   painel/index.php [L]

RewriteRule ^carrinho$      carrinho.php [L]
RewriteRule ^confirmar$     confirmar.php [L]
RewriteRule ^pedido$        pedido.php [L]
RewriteRule ^sucesso$       sucesso.php [L]
RewriteRule ^api/pedidos$   api/pedidos.php [L]
RewriteRule ^painel/acao$   painel/acao.php [L]
```

---

### `themes/pontoarabe/identity.php`

Adicionar a constante `_PIX_CIDADE`.

```php
<?php
// Identidade visual — Ponto Árabe

defined('APP_NAME')    || define('APP_NAME',    'Ponto Árabe');
defined('APP_TAGLINE') || define('APP_TAGLINE', 'Peça pelo celular, retire na hora');
defined('_PIX_CIDADE') || define('_PIX_CIDADE', 'Sao Paulo');
```

> Nota: a especificação EMV não aceita caracteres com acento no campo cidade. Use versão sem acento (ex: `'Sao Paulo'`, `'Brasilia'`).

---

### `themes/divino-strogonoff/identity.php`

Adicionar a constante `_PIX_CIDADE`.

```php
<?php
// Identidade visual — Divino Strogonoff

defined('APP_NAME')    || define('APP_NAME',    'Divino Strogonoff');
defined('APP_TAGLINE') || define('APP_TAGLINE', 'O sabor que você merece');
defined('_PIX_CIDADE') || define('_PIX_CIDADE', 'Sao Paulo');
```

> Atualizar com a cidade real do estabelecimento.

---

### `src/assets/css/app.css`

Adicionar ao final do arquivo os estilos do bloco PIX.

```css
/* ============================================================
   Bloco PIX — tela de sucesso (SPEC-009)
   ============================================================ */

.pix-bloco {
  margin-top:    var(--spacing-xl);
  padding:       var(--spacing-lg);
  background:    var(--color-bg-card);
  border:        2px solid var(--color-primary);
  border-radius: var(--border-radius-lg);
  text-align:    center;
  width:         100%;
  max-width:     420px;
}

.pix-titulo {
  font-size:   var(--font-size-lg);
  font-weight: var(--font-weight-bold);
  color:       var(--color-primary);
  margin:      0 0 var(--spacing-xs);
}

.pix-instrucao {
  font-size:  var(--font-size-sm);
  color:      var(--color-text-muted);
  margin:     0 0 var(--spacing-md);
}

.pix-valor {
  font-size:   var(--font-size-xl);
  font-weight: var(--font-weight-bold);
  color:       var(--color-text);
  margin-bottom: var(--spacing-md);
}

.pix-qr-wrapper {
  display:         flex;
  justify-content: center;
  margin-bottom:   var(--spacing-md);
}

.pix-qr-wrapper canvas {
  border:        1px solid var(--color-border);
  border-radius: var(--border-radius-sm);
  padding:       var(--spacing-sm);
  background:    #fff;
}

.pix-campo {
  text-align:   left;
  margin-top:   var(--spacing-md);
  padding-top:  var(--spacing-md);
  border-top:   1px solid var(--color-border);
}

.pix-campo__label {
  display:     block;
  font-size:   var(--font-size-sm);
  font-weight: var(--font-weight-bold);
  color:       var(--color-text-muted);
  margin-bottom: var(--spacing-xs);
}

.pix-campo__row {
  display:     flex;
  align-items: center;
  gap:         var(--spacing-sm);
}

.pix-campo__valor {
  flex:        1;
  font-size:   var(--font-size-sm);
  color:       var(--color-text);
  word-break:  break-all;
  font-family: monospace;
  background:  var(--color-bg);
  padding:     var(--spacing-xs) var(--spacing-sm);
  border-radius: var(--border-radius-sm);
  border:      1px solid var(--color-border);
}

.btn-copiar {
  flex-shrink:   0;
  padding:       var(--spacing-xs) var(--spacing-sm);
  background:    var(--color-primary);
  color:         #fff;
  border:        none;
  border-radius: var(--border-radius-sm);
  font-size:     var(--font-size-sm);
  cursor:        pointer;
  transition:    background 0.15s;
  white-space:   nowrap;
}

.btn-copiar:hover       { background: var(--color-primary-hover); }
.btn-copiar--ok         { background: var(--color-success); }
.btn-copiar--ok:hover   { background: var(--color-success); }
```

---

## Fluxo completo após a implementação

```
Cliente confirma pedido
  ↓
pedido.php salva na DB → grava $_SESSION['ultimo_pedido']
  ↓
Redireciona para sucesso.php
  ↓
sucesso.php lê a chave PIX da tabela configuracoes
  ├─ Chave vazia → exibe tela normal sem bloco PIX
  └─ Chave preenchida → gera payload EMV BR Code (PHP)
       ↓
     Renderiza HTML com canvas#pix-qr + dados
       ↓
     qrcode.js (CDN) renderiza o QR code no canvas
```

---

## Checklist de Implementação

### Banco de dados
- [ ] Criar `db/migrations/007_create_configuracoes.sql`
- [ ] Rodar migration em dev: `php db/migrate.php`

### Novos arquivos PHP
- [ ] Criar `src/includes/pix.php` (gerador EMV + leitor de chave)
- [ ] Criar `src/admin/configuracoes.php` (tela de settings)

### Arquivos modificados
- [ ] Substituir `src/sucesso.php` pela versão completa acima
- [ ] Adicionar link "Configurações" em `src/templates/header.php`
- [ ] Adicionar rota `admin/configuracoes` em `src/.htaccess`
- [ ] Adicionar `_PIX_CIDADE` em `themes/pontoarabe/identity.php`
- [ ] Adicionar `_PIX_CIDADE` em `themes/divino-strogonoff/identity.php`
- [ ] Adicionar estilos PIX em `src/assets/css/app.css`

### Validação
- [ ] Acessar `/admin/configuracoes` e salvar uma chave PIX de teste
- [ ] Fazer um pedido de ponta a ponta até chegar na tela de sucesso
- [ ] Confirmar que o QR code é exibido e pode ser escaneado
- [ ] Confirmar que "Copiar chave" copia o texto e muda para "Copiado!"
- [ ] Confirmar que "Copiar descrição" funciona igual
- [ ] Remover a chave no painel e confirmar que o bloco some sem quebrar a tela
- [ ] Testar com a chave PIX real do Ponto Árabe e do Divino Strogonoff
- [ ] Escanear o QR code com app de banco real e verificar valor e descrição preenchidos

---

## Critérios de Aceite

- [ ] Bloco PIX aparece na tela de sucesso quando há chave configurada
- [ ] Bloco PIX não aparece (e a tela não quebra) quando a chave está vazia
- [ ] QR code é gerado dinamicamente com o valor exato do pedido
- [ ] QR code pode ser escaneado por app de banco e preenche valor e descrição automaticamente
- [ ] Botão "Copiar chave" copia a chave PIX e exibe "Copiado!" por 2 segundos
- [ ] Botão de copiar descrição tem o mesmo comportamento
- [ ] Descrição sugerida contém o número e o nome do pedido corretos
- [ ] Cada instância exibe sua própria chave PIX (isolamento multi-instância via DB)
- [ ] Admin consegue alterar a chave PIX pelo painel sem precisar de deploy

---

## Histórico

| Data | Evento |
|------|--------|
| 2026-05-22 | SPEC criado (v1.0) |
