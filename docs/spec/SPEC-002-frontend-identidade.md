# SPEC-002 — Frontend e Identidade Visual

- **Status:** Definido
- **Data:** 2026-05-17
- **Autor:** Equipe Ponto Árabe
- **Depende de:** ADR-001 (stack), ADR-002 (PHP puro), SPEC-001 (estrutura de pastas)

---

## Objetivo

Definir como a identidade visual da aplicação é estruturada de forma que:

- Alterar o **nome da empresa** exija mudança em um único lugar.
- Alterar as **cores e tipografia** exija mudança em um único arquivo CSS.
- Substituir a **logo** não exija nenhuma mudança de código.
- Todo HTML da aplicação siga um **layout base consistente**.

---

## 1. Configuração Centralizada — `src/config/app.php`

Arquivo PHP com constantes globais da aplicação. Deve ser incluído pelo `header.php` (e portanto disponível em toda tela automaticamente).

```php
<?php
// Nome e identidade da empresa
define('APP_NAME',    'Ponto Árabe');
define('APP_TAGLINE', 'Peça pelo celular, retire na hora');

// Versão da aplicação
define('APP_VERSION', '1.0.0');
```

### Onde `APP_NAME` é usado automaticamente

| Elemento | Via |
|---|---|
| `<title>` da página | `header.php` |
| `alt` da logo | `header.php` |
| Nome no cabeçalho | `header.php` |
| Rodapé de copyright | `footer.php` |

### Como usar em telas individuais

```php
// Definir título específico antes de incluir o header:
$pageTitle = 'Login — ' . APP_NAME;
require_once __DIR__ . '/../templates/header.php';
```

Se `$pageTitle` não for definido, o `<title>` usa `APP_NAME` como padrão.

---

## 2. Identidade Visual — CSS

### Filosofia

A aplicação usa dois arquivos CSS com responsabilidades distintas:

| Arquivo | Responsabilidade | Frequência de mudança |
|---|---|---|
| `theme.css` | Cores, tipografia, espaçamentos base | Alta (muda por cliente) |
| `app.css` | Estilos de componentes e layout | Baixa (muda com features) |

O `app.css` **nunca usa valores de cor, fonte ou espaçamento diretos** — sempre referencia variáveis definidas no `theme.css`. Isso garante que trocar o `theme.css` reaplica a identidade visual inteira.

---

### `src/assets/css/theme.css`

Este é o único arquivo a ser editado para mudar a identidade visual:

```css
/* ============================================================
   theme.css — Identidade Visual do Ponto Árabe
   Para personalizar: editar apenas as variáveis abaixo.
   ============================================================ */

:root {
  /* Paleta de cores */
  --color-primary:        #8B4513;   /* marrom árabe — botões, links ativos */
  --color-primary-hover:  #6B3410;   /* versão escura para hover */
  --color-secondary:      #D2691E;   /* laranja terroso — destaques */
  --color-accent:         #F5DEB3;   /* trigo — fundos de cards, badges */
  --color-bg:             #FFFAF0;   /* branco floral — fundo geral */
  --color-bg-card:        #FFFFFF;   /* branco puro — cards e painéis */
  --color-text:           #2C1810;   /* marrom escuro — texto principal */
  --color-text-muted:     #7A5C45;   /* marrom médio — texto secundário */
  --color-border:         #DDD0C0;   /* bege — bordas e divisores */
  --color-success:        #2E7D32;   /* verde — status "pronto/entregue" */
  --color-warning:        #F57F17;   /* âmbar — status "em preparo" */
  --color-danger:         #C62828;   /* vermelho — erros e alertas */

  /* Tipografia */
  --font-base:            'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
  --font-size-base:       16px;
  --font-size-sm:         14px;
  --font-size-lg:         18px;
  --font-size-xl:         24px;
  --font-weight-normal:   400;
  --font-weight-bold:     600;
  --line-height-base:     1.5;

  /* Espaçamentos */
  --spacing-xs:           4px;
  --spacing-sm:           8px;
  --spacing-md:           16px;
  --spacing-lg:           24px;
  --spacing-xl:           40px;

  /* Bordas e sombras */
  --border-radius-sm:     4px;
  --border-radius:        8px;
  --border-radius-lg:     16px;
  --shadow-sm:            0 1px 3px rgba(0,0,0,0.12);
  --shadow:               0 2px 8px rgba(0,0,0,0.15);

  /* Largura máxima do conteúdo */
  --max-width:            800px;
}
```

---

### `src/assets/css/app.css`

Estilos gerais que **sempre referenciam variáveis** do `theme.css`. Exemplo de estrutura inicial:

```css
/* ============================================================
   app.css — Estilos gerais da aplicação
   NÃO usar valores de cor ou fonte diretos aqui.
   Usar sempre var(--nome-da-variavel).
   ============================================================ */

/* Reset e base */
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

body {
  font-family:   var(--font-base);
  font-size:     var(--font-size-base);
  line-height:   var(--line-height-base);
  background:    var(--color-bg);
  color:         var(--color-text);
}

/* Layout */
.container {
  width: 100%;
  max-width: var(--max-width);
  margin: 0 auto;
  padding: 0 var(--spacing-md);
}

/* Cabeçalho */
.site-header {
  background:   var(--color-primary);
  color:        #fff;
  padding:      var(--spacing-md);
  display:      flex;
  align-items:  center;
  gap:          var(--spacing-sm);
}
.site-header img   { height: 40px; }
.site-header .name { font-size: var(--font-size-lg); font-weight: var(--font-weight-bold); }

/* Botões */
.btn {
  display:       inline-block;
  padding:       var(--spacing-sm) var(--spacing-md);
  border:        none;
  border-radius: var(--border-radius);
  font-size:     var(--font-size-base);
  font-weight:   var(--font-weight-bold);
  cursor:        pointer;
  text-decoration: none;
  text-align:    center;
}
.btn-primary  { background: var(--color-primary);  color: #fff; }
.btn-primary:hover { background: var(--color-primary-hover); }
.btn-secondary { background: var(--color-accent); color: var(--color-text); }
.btn-danger   { background: var(--color-danger);   color: #fff; }

/* Formulários */
.form-group    { margin-bottom: var(--spacing-md); }
.form-label    { display: block; margin-bottom: var(--spacing-xs); font-weight: var(--font-weight-bold); }
.form-input {
  width:         100%;
  padding:       var(--spacing-sm) var(--spacing-md);
  border:        1px solid var(--color-border);
  border-radius: var(--border-radius-sm);
  font-size:     var(--font-size-base);
  font-family:   var(--font-base);
}
.form-input:focus { outline: 2px solid var(--color-primary); border-color: var(--color-primary); }

/* Cards */
.card {
  background:    var(--color-bg-card);
  border:        1px solid var(--color-border);
  border-radius: var(--border-radius);
  padding:       var(--spacing-lg);
  box-shadow:    var(--shadow-sm);
}

/* Alertas */
.alert         { padding: var(--spacing-sm) var(--spacing-md); border-radius: var(--border-radius-sm); margin-bottom: var(--spacing-md); }
.alert-danger  { background: #FFEBEE; color: var(--color-danger); border: 1px solid var(--color-danger); }
.alert-success { background: #E8F5E9; color: var(--color-success); border: 1px solid var(--color-success); }

/* Tabelas */
.table         { width: 100%; border-collapse: collapse; }
.table th, .table td { padding: var(--spacing-sm) var(--spacing-md); text-align: left; border-bottom: 1px solid var(--color-border); }
.table th      { font-weight: var(--font-weight-bold); color: var(--color-text-muted); font-size: var(--font-size-sm); text-transform: uppercase; }

/* Rodapé */
.site-footer {
  margin-top:  var(--spacing-xl);
  padding:     var(--spacing-md);
  text-align:  center;
  color:       var(--color-text-muted);
  font-size:   var(--font-size-sm);
  border-top:  1px solid var(--color-border);
}
```

---

## 3. Logo — `src/assets/images/logo.png`

- Caminho no servidor: `src/assets/images/logo.png`
- URL pública: `/assets/images/logo.png`
- Formato recomendado: PNG com fundo transparente
- Tamanho recomendado: mínimo 200×200px (o CSS controla a exibição)

**Para trocar a logo:** substituir o arquivo `logo.png` pelo novo, mantendo o mesmo nome. Nenhuma linha de código precisa ser alterada.

Se no futuro forem necessários formatos alternativos (ex: `.svg`, versão escura), adicionar a variável `APP_LOGO` no `app.php`:

```php
define('APP_LOGO', '/assets/images/logo.png');
```

Por ora, o caminho fica hardcoded no `header.php` para simplicidade.

---

## 4. Template Base PHP

### `src/templates/header.php`

```php
<?php
require_once __DIR__ . '/../config/app.php';

// Garante que $pageTitle existe
$pageTitle = $pageTitle ?? APP_NAME;
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($pageTitle) ?></title>
  <link rel="stylesheet" href="/assets/css/theme.css">
  <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body>

<header class="site-header">
  <img src="/assets/images/logo.png" alt="<?= htmlspecialchars(APP_NAME) ?>">
  <span class="name"><?= htmlspecialchars(APP_NAME) ?></span>
</header>

<main class="container" style="padding-top: var(--spacing-lg);">
```

### `src/templates/footer.php`

```php
</main>

<footer class="site-footer">
  <p><?= htmlspecialchars(APP_NAME) ?> &copy; <?= date('Y') ?></p>
</footer>

<script src="/assets/js/app.js"></script>
</body>
</html>
```

### Uso em uma tela

```php
<?php
require_once __DIR__ . '/../../includes/auth.php';
requer_perfil('administrador');

$pageTitle = 'Usuários — ' . APP_NAME;
require_once __DIR__ . '/../../templates/header.php';
?>

<h2>Usuários</h2>
<!-- conteúdo da tela -->

<?php require_once __DIR__ . '/../../templates/footer.php'; ?>
```

> **Nota sobre caminhos:** o `require_once` do `header.php` e `footer.php` usa caminho relativo ao arquivo que está incluindo. Telas em `src/` usam `'../templates/header.php'`; telas em `src/admin/usuarios/` usam `'../../templates/header.php'`, e assim por diante.

---

## 5. Ordem de Carregamento dos Arquivos CSS

O `header.php` sempre carrega os CSS nesta ordem:

```html
<link rel="stylesheet" href="/assets/css/theme.css">   <!-- 1. variáveis -->
<link rel="stylesheet" href="/assets/css/app.css">     <!-- 2. estilos que usam as variáveis -->
```

Telas que precisarem de estilos específicos adicionam um terceiro link **após** o `header.php` ser incluído (sobrescreve o `app.css` apenas naquela tela):

```php
<?php require_once '../../templates/header.php'; ?>
<link rel="stylesheet" href="/assets/css/painel.css">
```

---

## 6. Como Personalizar para um Novo Cliente

Para adaptar o site para outro evento ou cliente, as únicas mudanças necessárias são:

| O que mudar | Onde mudar |
|---|---|
| Nome da empresa | `src/config/app.php` — constante `APP_NAME` |
| Slogan | `src/config/app.php` — constante `APP_TAGLINE` |
| Cores e tipografia | `src/assets/css/theme.css` — variáveis CSS |
| Logo | Substituir `src/assets/images/logo.png` |

Nenhuma outra mudança é necessária — todo o restante da aplicação usa essas fontes de verdade.

---

## Referências

- ADR-001 — Stack (HTML + CSS + JS puro, sem build step)
- ADR-002 — PHP puro sem framework
- SPEC-001 — Estrutura de Pastas
- PRD-001 — Escopo v1
