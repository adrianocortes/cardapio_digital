# SPEC-008 — Multi-instância: mesmo código, identidades separadas

- **Status:** Pronto para implementação ✓
- **PRD de origem:** PRD-008-multi-instancia.md
- **Versão:** 1.0
- **Data:** 2026-05-20
- **Depende de:** SPEC-004 (Alpine.js, estrutura base), deploy.sh existente

---

## Resumo

Separar tudo que é identidade visual (nome, cores, logo, tagline) do código funcional.
Cada cliente vive numa pasta `themes/<cliente>/`. Em dev, um symlink `src/theme` aponta para o tema ativo. No servidor, o deploy copia os arquivos do tema diretamente na pasta correta.

**Princípio:** o código PHP nunca muda. Só a pasta `theme/` é diferente entre instâncias.

---

## Estrutura de Pastas (antes → depois)

### Antes
```
pontoarabe/
├── src/
│   ├── assets/
│   │   ├── css/
│   │   │   ├── theme.css           ← cores hardcoded do Ponto Árabe
│   │   │   └── app.css
│   │   └── images/
│   │       └── logo.png            ← logo hardcoded
│   ├── config/
│   │   └── app.php                 ← APP_NAME hardcoded
│   └── ...
└── deploy.sh                       ← gera db.server.php no servidor
```

### Depois
```
pontoarabe/
├── src/
│   ├── theme -> ../themes/pontoarabe   ← symlink (dev apenas, gitignored)
│   ├── assets/
│   │   ├── css/
│   │   │   └── app.css             ← inalterado (estilos estruturais)
│   │   │   (theme.css REMOVIDO daqui — vai para themes/<cliente>/)
│   │   └── images/
│   │       └── logo.png            ← REMOVIDO daqui — vai para themes/<cliente>/
│   │       (produto-placeholder.svg e logo-cartao.png permanecem)
│   ├── config/
│   │   └── app.php                 ← APP_NAME vira fallback com !defined()
│   └── ...
│
├── themes/
│   ├── pontoarabe/
│   │   ├── identity.php            ← APP_NAME, APP_TAGLINE (dev defaults)
│   │   ├── theme.css               ← cores do Ponto Árabe
│   │   └── logo.png                ← logo do Ponto Árabe
│   └── divino-strogonoff/
│       ├── identity.php            ← APP_NAME, APP_TAGLINE (dev defaults)
│       ├── theme.css               ← cores do Divino Strogonoff
│       └── logo.png                ← logo do Divino Strogonoff
│
├── instances/
│   ├── exemplo.sh                  ← template (commitado no git)
│   └── pontoarabe.sh               ← vars reais (gitignored)
│   └── divino-strogonoff.sh        ← vars reais (gitignored)
│
├── setup.sh                        ← helper para novos devs
└── deploy.sh                       ← refatorado: aceita instância como argumento
```

**No servidor (produção):**
```
public_html/
├── theme/                          ← pasta real (não symlink)
│   ├── identity.php                ← gerado pelo deploy.sh (com DB credentials)
│   ├── theme.css
│   └── logo.png
└── ...
```

---

## Separação de responsabilidades

| O quê | Onde fica | Gitignore? |
|-------|-----------|------------|
| Código PHP, Alpine.js, app.css | `src/` | Não |
| Identidade visual (dev defaults) | `themes/<cliente>/` | Não |
| Symlink ativo em dev | `src/theme` | **Sim** |
| Variáveis de deploy por instância | `instances/<cliente>.sh` | **Sim** |
| identity.php com DB no servidor | Gerado pelo deploy | — |

---

## Novos Arquivos

### `themes/pontoarabe/identity.php`
Commitado no Git. Contém apenas a identidade (sem credenciais de banco — em dev, o banco vem de env vars via Docker).

```php
<?php
// Identidade visual — Ponto Árabe
// Arquivo commitado com valores de dev (sem credenciais de banco).
// Em produção, o deploy.sh sobrescreve este arquivo adicionando as credenciais.

defined('APP_NAME')    || define('APP_NAME',    'Ponto Árabe');
defined('APP_TAGLINE') || define('APP_TAGLINE', 'Peça pelo celular, retire na hora');
```

---

### `themes/pontoarabe/theme.css`
Conteúdo idêntico ao `src/assets/css/theme.css` atual — apenas movido de local.

```css
/* ============================================================
   theme.css — Identidade Visual do Ponto Árabe
   Para personalizar: editar apenas as variáveis abaixo.
   ============================================================ */

:root {
  /* Paleta de cores — verde-sálvia da logo */
  --color-primary:        #7C968F;
  --color-primary-hover:  #5E7872;
  --color-secondary:      #8C9E99;
  --color-accent:         #D6E8E4;
  --color-bg:             #F7FAFA;
  --color-bg-card:        #FFFFFF;
  --color-text:           #2C3B38;
  --color-text-muted:     #657A76;
  --color-border:         #C8DCDA;
  --color-success:        #3D7A5C;
  --color-warning:        #B07D2E;
  --color-danger:         #B84040;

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
  --shadow-sm:            0 1px 4px rgba(100,140,135,0.15);
  --shadow:               0 3px 12px rgba(100,140,135,0.20);

  /* Largura máxima do conteúdo */
  --max-width:            900px;
}
```

---

### `themes/pontoarabe/logo.png`
Logo pequena usada no cabeçalho — mover de `src/assets/images/logo.png`.

### `themes/pontoarabe/banner.png`
Imagem hero da página inicial — mover de `src/assets/images/logo-cartao.png`.

> `src/assets/images/logo.png` e `src/assets/images/logo-cartao.png` devem ser **deletados** após a movimentação.
> `src/assets/images/produto-placeholder.svg` permanece em `src/assets/images/` pois é asset funcional (não varia por instância).

---

### `themes/divino-strogonoff/identity.php`

```php
<?php
// Identidade visual — Divino Strogonoff
// Preencher com os valores corretos após receber os dados do cliente.

defined('APP_NAME')    || define('APP_NAME',    'Divino Strogonoff');
defined('APP_TAGLINE') || define('APP_TAGLINE', 'O sabor que você merece');
```

---

### `themes/divino-strogonoff/theme.css`
Placeholder — preencher com as cores reais do Divino Strogonoff após receber identidade visual.

```css
/* ============================================================
   theme.css — Identidade Visual do Divino Strogonoff
   PLACEHOLDER — substituir pelas cores reais do cliente.
   ============================================================ */

:root {
  /* Substituir com a paleta real do Divino Strogonoff */
  --color-primary:        #8B4513;   /* marrom — placeholder */
  --color-primary-hover:  #6B3410;
  --color-secondary:      #A0522D;
  --color-accent:         #F5E6D3;
  --color-bg:             #FFFAF5;
  --color-bg-card:        #FFFFFF;
  --color-text:           #2C1A0E;
  --color-text-muted:     #7A5C40;
  --color-border:         #E8D5BC;
  --color-success:        #3D7A5C;
  --color-warning:        #B07D2E;
  --color-danger:         #B84040;

  /* Tipografia (igual para todos — pode customizar por cliente) */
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
  --shadow-sm:            0 1px 4px rgba(139,69,19,0.15);
  --shadow:               0 3px 12px rgba(139,69,19,0.20);

  /* Largura máxima do conteúdo */
  --max-width:            900px;
}
```

> `themes/divino-strogonoff/logo.png` — colocar o arquivo da logo assim que receber do cliente.

---

### `instances/exemplo.sh`
Template commitado no git. Documenta todas as variáveis necessárias sem valores reais.

```bash
#!/usr/bin/env bash
# =============================================================================
# instances/exemplo.sh — Template de configuração por instância
# =============================================================================
# Copie este arquivo para instances/<nome-do-cliente>.sh e preencha os valores.
# O arquivo gerado NÃO deve ser commitado no Git (está no .gitignore).
#
# Uso: ./deploy.sh <nome-do-cliente>
#       exemplo: ./deploy.sh pontoarabe
# =============================================================================

# ── Conexão SSH ───────────────────────────────────────────────────────────────
# Host configurado em ~/.ssh/config (entry "Host <nome>")
REMOTE_HOST="TROCAR_HOST_SSH"

# ── Usuário do cPanel ─────────────────────────────────────────────────────────
# cPanel → Account Information → Username
REMOTE_USER="TROCAR_USUARIO_CPANEL"

# ── Caminhos no servidor ──────────────────────────────────────────────────────
# Web root (mapeado para o domínio)
REMOTE_PUBLIC="/home/${REMOTE_USER}/public_html"

# Pasta de migrations (fora do public_html por segurança)
REMOTE_DB="/home/${REMOTE_USER}/db"

# ── Identidade visual ─────────────────────────────────────────────────────────
# Pasta do tema local (dentro de themes/)
THEME_NAME="TROCAR_NOME_TEMA"   # ex: pontoarabe | divino-strogonoff

APP_NAME="TROCAR_NOME_ESTABELECIMENTO"
APP_TAGLINE="TROCAR_SLOGAN"

# ── Banco de dados ────────────────────────────────────────────────────────────
# cPanel → MySQL® Databases
DB_HOST="localhost"
DB_NAME="TROCAR_DB_NAME"
DB_USER="TROCAR_DB_USER"
DB_PASS="TROCAR_DB_PASS"
DB_CHARSET="utf8mb4"
```

---

### `setup.sh`
Helper para novos devs. Executar uma vez após clonar o repositório.

```bash
#!/usr/bin/env bash
# =============================================================================
# setup.sh — Configuração inicial do ambiente de desenvolvimento
# =============================================================================
# Executar uma vez após clonar o repositório:
#   chmod +x setup.sh && ./setup.sh
# =============================================================================

set -e

BOLD="\033[1m"
GREEN="\033[1;32m"
BLUE="\033[1;34m"
RESET="\033[0m"

echo -e "${BOLD}Setup do ambiente de desenvolvimento${RESET}"
echo ""

# 1. Criar symlink do tema ativo
DEFAULT_THEME="pontoarabe"

if [ -L "src/theme" ]; then
    echo -e "${GREEN}[ok]${RESET}    src/theme já existe → $(readlink src/theme)"
else
    ln -sfn "../themes/${DEFAULT_THEME}" src/theme
    echo -e "${GREEN}[ok]${RESET}    src/theme criado → themes/${DEFAULT_THEME}"
fi

# 2. Criar instances/pontoarabe.sh se não existir
if [ ! -f "instances/pontoarabe.sh" ]; then
    cp instances/exemplo.sh instances/pontoarabe.sh
    echo -e "${GREEN}[ok]${RESET}    instances/pontoarabe.sh criado a partir do exemplo."
    echo -e "         ${BOLD}Preencha as variáveis antes de rodar ./deploy.sh pontoarabe${RESET}"
else
    echo -e "${GREEN}[ok]${RESET}    instances/pontoarabe.sh já existe."
fi

# 3. Verificar Docker
if command -v docker >/dev/null 2>&1; then
    echo -e "${GREEN}[ok]${RESET}    Docker encontrado."
else
    echo -e "${BLUE}[info]${RESET}  Docker não encontrado — instale para rodar o banco localmente."
fi

echo ""
echo -e "${BOLD}Para trocar de tema em dev:${RESET}"
echo "  ln -sfn '../themes/divino-strogonoff' src/theme"
echo ""
echo -e "${BOLD}Para subir o ambiente:${RESET}"
echo "  cd infra && docker compose up -d"
echo ""
echo -e "${GREEN}${BOLD}Setup concluído.${RESET}"
```

---

## Arquivos Modificados

### `src/.htaccess`
Adicionar `Options +FollowSymLinks` para que o Apache siga o symlink `src/theme` em ambiente de desenvolvimento.

```
# Adicionar no início do .htaccess existente (antes de qualquer RewriteRule):
Options +FollowSymLinks
```

> **Produção (cPanel):** não é necessário — o deploy copia os arquivos reais diretamente para `public_html/theme/`. Não há symlink no servidor.

---

### `src/includes/db.php`
Trocar o carregamento de `config/db.server.php` pelo novo `theme/identity.php`.

**Trecho atual (linhas 3-10):**
```php
// Carrega credenciais do servidor de produção (cPanel).
// Este arquivo existe apenas no servidor — nunca no repositório git.
// Gerado automaticamente pelo deploy.sh via define().
$_db_server_cfg = __DIR__ . '/../config/db.server.php';
if (file_exists($_db_server_cfg)) {
    require_once $_db_server_cfg;
}
unset($_db_server_cfg);
```

**Substituir por:**
```php
// Carrega identidade e credenciais do tema ativo.
// Em dev: src/theme é um symlink para themes/<cliente>/ — sem credenciais de banco.
// Em produção: public_html/theme/identity.php gerado pelo deploy.sh com todas as vars.
$_theme_cfg = __DIR__ . '/../theme/identity.php';
if (file_exists($_theme_cfg)) {
    require_once $_theme_cfg;
}
unset($_theme_cfg);
```

O restante de `db.php` permanece igual — a cadeia de fallback (`constante → getenv() → padrão`) já funciona corretamente.

---

### `src/config/app.php`
Trocar `define()` diretos por guards com `!defined()` para não conflitar com `identity.php`.

**Substituir o conteúdo completo por:**
```php
<?php

// Fallbacks para ambiente local (quando src/theme não aponta para um tema com identity.php).
// Em produção, APP_NAME e APP_TAGLINE já estão definidos pelo theme/identity.php.
defined('APP_NAME')    || define('APP_NAME',    'Ponto Árabe');
defined('APP_TAGLINE') || define('APP_TAGLINE', 'Peça pelo celular, retire na hora');

define('APP_VERSION', '1.0.0');
```

---

### `src/templates/header.php`
Três mudanças:
1. Remover `require_once` do `app.php` na linha 2 (ainda carregado — **manter**). ✓ Não muda.
2. Alterar a tag `<link>` do CSS do tema.
3. Alterar o `<img>` da logo.

**Linha 15 — alterar:**
```php
// Antes:
<link rel="stylesheet" href="/assets/css/theme.css">

// Depois:
<link rel="stylesheet" href="/theme/theme.css">
```

**Linha 25 — alterar:**
```php
// Antes:
<img src="/assets/images/logo.png" alt="<?= s(APP_NAME) ?>" class="site-header__logo">

// Depois:
<img src="/theme/logo.png" alt="<?= s(APP_NAME) ?>" class="site-header__logo">
```

**Arquivo completo após as alterações:**
```php
<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

$pageTitle = isset($pageTitle) ? $pageTitle . ' — ' . APP_NAME : APP_NAME;
$usuario   = usuario_logado();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= s($pageTitle) ?></title>
  <link rel="stylesheet" href="/theme/theme.css">
  <link rel="stylesheet" href="/assets/css/app.css">
  <meta name="csrf-token" content="<?= s(csrf_token()) ?>">
  <script src="/assets/js/app.js"></script>
  <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3/dist/cdn.min.js"></script>
</head>
<body class="<?= isset($body_class) ? s($body_class) : '' ?>">

<header class="site-header">
  <a href="/" class="site-header__brand">
    <img src="/theme/logo.png" alt="<?= s(APP_NAME) ?>" class="site-header__logo">
    <span class="site-header__name"><?= s(APP_NAME) ?></span>
  </a>

  <?php if ($usuario): ?>
  <nav class="site-header__nav">
    <?php if ($usuario['perfil'] === 'administrador'): ?>
      <a href="/admin/usuarios">Usuários</a>
      <a href="/admin/produtos">Produtos</a>
      <a href="/admin/relatorios">Relatórios</a>
    <?php endif; ?>
    <a href="/painel">Painel</a>
    <a href="/logout" class="btn-logout">Sair</a>
  </nav>
  <?php endif; ?>
</header>

<main class="container">
```

---

### `.gitignore`
Adicionar as novas entradas e remover a entrada obsoleta de `db.server.php`.

**Remover:**
```
src/config/db.server.php         # Gerado pelo deploy.sh no servidor — NUNCA commitar
```

**Adicionar na seção "Credenciais e configuração local":**
```
src/theme                        # Symlink local de dev — cada dev aponta para seu tema ativo
instances/*.sh                   # Configurações por instância com credenciais reais
!instances/exemplo.sh            # O template é seguro commitar
```

**Seção "Credenciais e configuração local" após a atualização:**
```
# ── Credenciais e configuração local ─────────────────────────────────────────
deploy.sh                        # Contém credenciais de banco e SSH — NUNCA commitar
infra/.env                       # Variáveis de ambiente Docker local
.env
.env.*
!.env.example
src/theme                        # Symlink local de dev — cada dev aponta para seu tema ativo
instances/*.sh                   # Configurações por instância com credenciais reais
!instances/exemplo.sh            # O template é seguro commitar
```

---

## Arquivos Removidos

| Arquivo | Motivo |
|---------|--------|
| `src/assets/css/theme.css` | Movido para `themes/pontoarabe/theme.css` |
| `src/assets/images/logo.png` | Movido para `themes/pontoarabe/logo.png` |
| `src/config/db.server.php` (no servidor) | Substituído por `theme/identity.php` |

> `src/assets/images/logo-cartao.png` e `src/assets/images/produto-placeholder.svg` **permanecem** — são assets funcionais, não de identidade.

---

## `deploy.sh` Refatorado

O script passa a ser parametrizado por instância. Todo o bloco de configuração foi removido do topo do arquivo — as variáveis agora vêm de `instances/<nome>.sh`.

**Uso:**
```bash
./deploy.sh pontoarabe
./deploy.sh divino-strogonoff
```

**Script completo:**

```bash
#!/usr/bin/env bash
# =============================================================================
# deploy.sh — Deploy para cPanel via SSH/rsync (multi-instância)
# =============================================================================
#
# Uso:
#   ./deploy.sh <nome-da-instancia>
#   Exemplo: ./deploy.sh pontoarabe
#
# Pré-requisito:
#   1. Arquivo instances/<nome>.sh preenchido (copiar de instances/exemplo.sh)
#   2. Host SSH configurado em ~/.ssh/config
#   3. rsync instalado (macOS: brew install rsync)
#
# ATENÇÃO: instances/<nome>.sh contém credenciais. NÃO commitar no Git.
# =============================================================================

set -euo pipefail

BOLD="\033[1m"
BLUE="\033[1;34m"
GREEN="\033[1;32m"
RED="\033[1;31m"
YELLOW="\033[1;33m"
RESET="\033[0m"

log()  { echo -e "${BLUE}[deploy]${RESET} $1"; }
ok()   { echo -e "${GREEN}[ok]${RESET}    $1"; }
warn() { echo -e "${YELLOW}[aviso]${RESET} $1"; }
err()  { echo -e "${RED}[erro]${RESET}  $1" >&2; exit 1; }
sep()  { echo -e "${BOLD}────────────────────────────────────────────────${RESET}"; }

# ─────────────────────────────────────────────────────────────────────────────
# 0. ARGUMENTO: nome da instância
# ─────────────────────────────────────────────────────────────────────────────

INSTANCE="${1:-}"
[ -z "$INSTANCE" ] && err "Informe a instância. Uso: ./deploy.sh <nome-da-instancia>"

INSTANCE_FILE="instances/${INSTANCE}.sh"
[ -f "$INSTANCE_FILE" ] || err "Arquivo não encontrado: ${INSTANCE_FILE}. Copie instances/exemplo.sh e preencha."

# Carrega variáveis da instância
# shellcheck source=/dev/null
source "$INSTANCE_FILE"

# ─────────────────────────────────────────────────────────────────────────────
# VALIDAÇÕES
# ─────────────────────────────────────────────────────────────────────────────

sep
log "Instância: ${INSTANCE}"
log "Verificando pré-requisitos..."

[ -d "src" ]    || err "Execute o script a partir da raiz do projeto."
[ -d "db" ]     || err "Pasta db/ não encontrada."
[ -d "themes/${THEME_NAME}" ] || err "Tema não encontrado: themes/${THEME_NAME}"

command -v rsync >/dev/null 2>&1 || err "rsync não encontrado. macOS: brew install rsync"

if [[ "${DB_NAME}" == TROCAR* || "${DB_USER}" == TROCAR* || "${DB_PASS}" == TROCAR* ]]; then
    err "Preencha as credenciais do banco em ${INSTANCE_FILE} antes de executar."
fi

ok "Pré-requisitos OK."

# ─────────────────────────────────────────────────────────────────────────────
# 1. TESTE DE CONEXÃO SSH
# ─────────────────────────────────────────────────────────────────────────────

sep
log "Testando conexão com '${REMOTE_HOST}'..."
ssh -q -o ConnectTimeout=10 "${REMOTE_HOST}" "echo ok" \
    || err "Falha ao conectar em '${REMOTE_HOST}'. Verifique ~/.ssh/config."
ok "Conexão SSH estabelecida."

# ─────────────────────────────────────────────────────────────────────────────
# 2. ESTRUTURA DE PASTAS NO SERVIDOR
# ─────────────────────────────────────────────────────────────────────────────

sep
log "Garantindo estrutura de pastas no servidor..."

ssh "${REMOTE_HOST}" bash << SSHEOF
    set -e
    mkdir -p "${REMOTE_PUBLIC}/assets/images/produtos"
    mkdir -p "${REMOTE_PUBLIC}/theme"
    mkdir -p "${REMOTE_DB}/migrations"
SSHEOF

ok "Estrutura de pastas OK."

# ─────────────────────────────────────────────────────────────────────────────
# 3. UPLOAD: src/ → public_html/
# ─────────────────────────────────────────────────────────────────────────────

sep
log "Enviando src/ → ${REMOTE_HOST}:${REMOTE_PUBLIC}/ ..."

rsync \
    --archive \
    --compress \
    --human-readable \
    --progress \
    --delete \
    --exclude='.git' \
    --exclude='.DS_Store' \
    --exclude='*.log' \
    --exclude='assets/images/produtos/' \
    --exclude='theme' \
    --filter='protect assets/images/produtos/' \
    -e ssh \
    src/ "${REMOTE_HOST}:${REMOTE_PUBLIC}/"

ok "src/ enviado (pasta theme/ excluída — enviada separadamente)."

# ─────────────────────────────────────────────────────────────────────────────
# 4. UPLOAD: themes/<instancia>/ → public_html/theme/
# ─────────────────────────────────────────────────────────────────────────────

sep
log "Enviando tema '${THEME_NAME}' → ${REMOTE_HOST}:${REMOTE_PUBLIC}/theme/ ..."

rsync \
    --archive \
    --compress \
    --human-readable \
    --progress \
    --exclude='.DS_Store' \
    -e ssh \
    "themes/${THEME_NAME}/" "${REMOTE_HOST}:${REMOTE_PUBLIC}/theme/"

ok "Tema enviado."

# ─────────────────────────────────────────────────────────────────────────────
# 5. GERAR theme/identity.php NO SERVIDOR (sobrescreve o dev-only commitado)
#    Adiciona credenciais de banco ao identity.php — nunca commitadas no git.
# ─────────────────────────────────────────────────────────────────────────────

sep
log "Gerando theme/identity.php com credenciais no servidor..."

ssh "${REMOTE_HOST}" bash << SSHEOF
    set -e
    cat > "${REMOTE_PUBLIC}/theme/identity.php" << PHPEOF
<?php
// Identidade e credenciais — gerado pelo deploy.sh — NÃO editar manualmente.
// Para atualizar, edite instances/${INSTANCE}.sh e rode ./deploy.sh ${INSTANCE}.

defined('APP_NAME')    || define('APP_NAME',    '${APP_NAME}');
defined('APP_TAGLINE') || define('APP_TAGLINE', '${APP_TAGLINE}');

defined('_DB_HOST')    || define('_DB_HOST',    '${DB_HOST}');
defined('_DB_NAME')    || define('_DB_NAME',    '${DB_NAME}');
defined('_DB_USER')    || define('_DB_USER',    '${DB_USER}');
defined('_DB_PASS')    || define('_DB_PASS',    '${DB_PASS}');
defined('_DB_CHARSET') || define('_DB_CHARSET', '${DB_CHARSET}');
PHPEOF
    chmod 640 "${REMOTE_PUBLIC}/theme/identity.php"
SSHEOF

ok "theme/identity.php criado com credenciais."

# Proteger pasta theme/ contra listagem HTTP
ssh "${REMOTE_HOST}" bash << SSHEOF
    if [ ! -f "${REMOTE_PUBLIC}/theme/.htaccess" ]; then
        cat > "${REMOTE_PUBLIC}/theme/.htaccess" << 'HTEOF'
# Nega acesso direto ao identity.php via HTTP
<Files "identity.php">
    Deny from all
</Files>
HTEOF
    fi
SSHEOF

ok "theme/.htaccess de proteção criado."

# ─────────────────────────────────────────────────────────────────────────────
# 6. UPLOAD: db/ → ~/db/
# ─────────────────────────────────────────────────────────────────────────────

sep
log "Enviando db/ → ${REMOTE_HOST}:${REMOTE_DB}/ ..."

rsync \
    --archive \
    --compress \
    --human-readable \
    --progress \
    --exclude='.git' \
    --exclude='.DS_Store' \
    -e ssh \
    db/ "${REMOTE_HOST}:${REMOTE_DB}/"

ok "db/ enviado."

# ─────────────────────────────────────────────────────────────────────────────
# 7. RODAR MIGRATIONS
# ─────────────────────────────────────────────────────────────────────────────

sep
log "Rodando migrate.php no servidor (instância: ${INSTANCE})..."

ssh "${REMOTE_HOST}" bash << SSHEOF
    set -e
    export DB_HOST="${DB_HOST}"
    export DB_NAME="${DB_NAME}"
    export DB_USER="${DB_USER}"
    export DB_PASS="${DB_PASS}"
    export DB_CHARSET="${DB_CHARSET}"
    php "${REMOTE_DB}/migrate.php"
SSHEOF

ok "Migrations concluídas."

# ─────────────────────────────────────────────────────────────────────────────
# 8. PERMISSÕES
# ─────────────────────────────────────────────────────────────────────────────

sep
log "Ajustando permissões..."

ssh "${REMOTE_HOST}" bash << SSHEOF
    find "${REMOTE_PUBLIC}" -type f -name "*.php"      -exec chmod 644 {} \;
    find "${REMOTE_PUBLIC}" -type f -name "*.css"      -exec chmod 644 {} \;
    find "${REMOTE_PUBLIC}" -type f -name "*.js"       -exec chmod 644 {} \;
    find "${REMOTE_PUBLIC}" -type f -name ".htaccess"  -exec chmod 644 {} \;
    find "${REMOTE_PUBLIC}" -type f -name "*.png"      -exec chmod 644 {} \;
    find "${REMOTE_PUBLIC}" -type f -name "*.jpg"      -exec chmod 644 {} \;
    find "${REMOTE_PUBLIC}" -type d                    -exec chmod 755 {} \;
    chmod 755 "${REMOTE_PUBLIC}/assets/images/produtos" 2>/dev/null || true
    chmod 640 "${REMOTE_PUBLIC}/theme/identity.php"
    chmod 640 "${REMOTE_DB}/migrate.php"              2>/dev/null || true
SSHEOF

ok "Permissões OK."

# ─────────────────────────────────────────────────────────────────────────────
# 9. OWNER DOS ARQUIVOS
# ─────────────────────────────────────────────────────────────────────────────

sep
log "Garantindo ownership (${REMOTE_USER}:${REMOTE_USER})..."

ssh "${REMOTE_HOST}" bash << SSHEOF
    chown -R "${REMOTE_USER}:${REMOTE_USER}" "${REMOTE_PUBLIC}" 2>/dev/null || \
    chown -R "${REMOTE_USER}"                "${REMOTE_PUBLIC}" 2>/dev/null || \
    true
    chown -R "${REMOTE_USER}" "${REMOTE_DB}" 2>/dev/null || true
SSHEOF

ok "Ownership OK."

# ─────────────────────────────────────────────────────────────────────────────
# CONCLUÍDO
# ─────────────────────────────────────────────────────────────────────────────

sep
echo ""
echo -e "${GREEN}${BOLD}Deploy concluído — instância: ${INSTANCE}${RESET}"
echo ""
echo "  Host remoto : ${REMOTE_HOST}"
echo "  Web root    : ${REMOTE_PUBLIC}"
echo "  Tema        : themes/${THEME_NAME}/"
echo "  DB folder   : ${REMOTE_DB}"
echo ""
sep
```

---

## Workflow de Desenvolvimento (guia para o dev)

### Setup inicial (uma vez por máquina)
```bash
git clone <repo>
cd pontoarabe
chmod +x setup.sh && ./setup.sh
# → Cria src/theme -> themes/pontoarabe
# → Cria instances/pontoarabe.sh para preencher

cd infra && docker compose up -d
```

### Trocar de tema para validar
```bash
# Ativar Ponto Árabe
ln -sfn "../themes/pontoarabe" src/theme

# Ativar Divino Strogonoff
ln -sfn "../themes/divino-strogonoff" src/theme
```
Recarregar o browser — CSS, logo e nome mudam imediatamente.

### Fazer deploy de uma instância
```bash
# Garantir que instances/pontoarabe.sh está preenchido
./deploy.sh pontoarabe

# Fazer deploy do segundo cliente
./deploy.sh divino-strogonoff
```

### Adicionar um terceiro cliente no futuro
1. Criar `themes/<novo-cliente>/` com `identity.php`, `theme.css`, `logo.png`
2. Copiar `instances/exemplo.sh` para `instances/<novo-cliente>.sh` e preencher
3. `./deploy.sh <novo-cliente>`

---

## Checklist de Implementação

### Fase 1 — Estrutura e tema ativo
- [ ] Criar pasta `themes/`
- [ ] Criar `themes/pontoarabe/identity.php`
- [ ] Mover `src/assets/css/theme.css` → `themes/pontoarabe/theme.css`
- [ ] Mover `src/assets/images/logo.png` → `themes/pontoarabe/logo.png`
- [ ] Deletar `src/assets/css/theme.css` e `src/assets/images/logo.png` do local original
- [ ] Criar `themes/divino-strogonoff/identity.php` (placeholder)
- [ ] Criar `themes/divino-strogonoff/theme.css` (placeholder)
- [ ] Colocar logo do Divino Strogonoff em `themes/divino-strogonoff/logo.png`

### Fase 2 — Código
- [ ] Atualizar `src/includes/db.php` (carregar `theme/identity.php`)
- [ ] Atualizar `src/config/app.php` (usar `!defined()` guards)
- [ ] Atualizar `src/templates/header.php` (novas paths para CSS e logo)
- [ ] Adicionar `Options +FollowSymLinks` em `src/.htaccess`

### Fase 3 — Infraestrutura local
- [ ] Criar `instances/exemplo.sh`
- [ ] Criar `setup.sh`
- [ ] Criar `instances/pontoarabe.sh` (gitignored, preenchido)
- [ ] Atualizar `.gitignore`
- [ ] Rodar `./setup.sh` para criar symlink `src/theme`
- [ ] Testar no browser: nome, logo e cores carregam do tema ativo

### Fase 4 — Deploy refatorado
- [ ] Substituir `deploy.sh` pela versão refatorada acima
- [ ] Testar `./deploy.sh pontoarabe` no servidor existente
- [ ] Confirmar que `public_html/theme/identity.php` é criado com credenciais
- [ ] Confirmar que o site Ponto Árabe continua funcionando
- [ ] (Quando disponível) Criar `instances/divino-strogonoff.sh` e testar `./deploy.sh divino-strogonoff`

### Fase 5 — Limpeza pós-deploy
- [ ] Remover `src/config/db.server.php` do servidor (obsoleto)
- [ ] Remover `src/config/db.server.php` do `.gitignore` (entrada obsoleta)

---

## Critérios de Aceite

- [ ] `./setup.sh` configura o ambiente local sem erros
- [ ] Trocar o symlink `src/theme` muda nome, logo e cores no browser sem reiniciar servidor
- [ ] O código PHP em `src/` não contém nenhuma referência hardcoded ao nome "Ponto Árabe" (exceto como fallback em `app.php`)
- [ ] `./deploy.sh pontoarabe` e `./deploy.sh divino-strogonoff` deployam para servidores diferentes sem conflito
- [ ] `theme/identity.php` no servidor tem `chmod 640` (não acessível via HTTP)
- [ ] Uma correção de bug em `src/` pode ser deployada para ambas as instâncias rodando o script duas vezes
- [ ] O banco de dados de cada instância permanece completamente isolado

---

## Histórico

| Data | Evento |
|------|--------|
| 2026-05-20 | SPEC criado (v1.0) |
