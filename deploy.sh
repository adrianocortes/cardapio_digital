#!/usr/bin/env bash
# =============================================================================
# deploy.sh — Deploy para cPanel via SSH/rsync (multi-instância)
# =============================================================================
#
# Uso:
#   chmod +x deploy.sh   (apenas na primeira vez)
#   ./deploy.sh <nome-da-instancia>
#
#   Exemplos:
#     ./deploy.sh pontoarabe
#     ./deploy.sh divino-strogonoff
#
# Pré-requisitos:
#   1. Arquivo instances/<nome>.sh preenchido (copiar de instances/exemplo.sh)
#   2. Host SSH configurado em ~/.ssh/config
#      Testar com: ssh <REMOTE_HOST> "echo ok"
#   3. rsync instalado (macOS: brew install rsync)
#
# ATENÇÃO: instances/<nome>.sh contém credenciais. NÃO commitar no Git.
#          O deploy.sh em si também está no .gitignore.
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
# VALIDAÇÕES LOCAIS
# ─────────────────────────────────────────────────────────────────────────────

sep
log "Instância : ${INSTANCE}"
log "Tema      : ${THEME_NAME}"
log "Verificando pré-requisitos..."

[ -d "src" ]    || err "Execute o script a partir da raiz do projeto."
[ -d "db"  ]    || err "Pasta db/ não encontrada."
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
    || err "Falha ao conectar em '${REMOTE_HOST}'. Verifique ~/.ssh/config e a conexão."

ok "Conexão SSH estabelecida."

# ─────────────────────────────────────────────────────────────────────────────
# 2. ESTRUTURA DE PASTAS NO SERVIDOR (idempotente — seguro rodar N vezes)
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
#    Exclui 'theme' pois é symlink local — será enviado na etapa 4.
# ─────────────────────────────────────────────────────────────────────────────

sep
log "Enviando src/ → ${REMOTE_HOST}:${REMOTE_PUBLIC}/ ..."
log "(apenas arquivos alterados serão transferidos)"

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

ok "src/ enviado (theme/ excluída — enviada separadamente)."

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

ok "Tema '${THEME_NAME}' enviado."

# ─────────────────────────────────────────────────────────────────────────────
# 5. GERAR theme/identity.php NO SERVIDOR
#    Sobrescreve o dev-only commitado, adicionando as credenciais de banco.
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
defined('_PIX_CIDADE') || define('_PIX_CIDADE', '${PIX_CIDADE}');

defined('_DB_HOST')    || define('_DB_HOST',    '${DB_HOST}');
defined('_DB_NAME')    || define('_DB_NAME',    '${DB_NAME}');
defined('_DB_USER')    || define('_DB_USER',    '${DB_USER}');
defined('_DB_PASS')    || define('_DB_PASS',    '${DB_PASS}');
defined('_DB_CHARSET') || define('_DB_CHARSET', '${DB_CHARSET}');
PHPEOF
    chmod 640 "${REMOTE_PUBLIC}/theme/identity.php"
SSHEOF

ok "theme/identity.php criado com credenciais."

# Proteger identity.php contra acesso HTTP direto
ssh "${REMOTE_HOST}" bash << SSHEOF
    cat > "${REMOTE_PUBLIC}/theme/.htaccess" << 'HTEOF'
<Files "identity.php">
    Deny from all
</Files>
HTEOF
SSHEOF

ok "theme/.htaccess de proteção atualizado."

# ─────────────────────────────────────────────────────────────────────────────
# 6. UPLOAD: db/ → ~/db/ (fora do public_html)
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
# 7. RODAR MIGRATIONS NO SERVIDOR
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
log "Ajustando permissões de arquivos..."

ssh "${REMOTE_HOST}" bash << SSHEOF
    find "${REMOTE_PUBLIC}" -type f -name "*.php"     -exec chmod 644 {} \;
    find "${REMOTE_PUBLIC}" -type f -name "*.css"     -exec chmod 644 {} \;
    find "${REMOTE_PUBLIC}" -type f -name "*.js"      -exec chmod 644 {} \;
    find "${REMOTE_PUBLIC}" -type f -name ".htaccess" -exec chmod 644 {} \;
    find "${REMOTE_PUBLIC}" -type f -name "*.png"     -exec chmod 644 {} \;
    find "${REMOTE_PUBLIC}" -type f -name "*.jpg"     -exec chmod 644 {} \;
    find "${REMOTE_PUBLIC}" -type f -name "*.svg"     -exec chmod 644 {} \;
    find "${REMOTE_PUBLIC}" -type d                   -exec chmod 755 {} \;

    # Upload de produtos: escrita pelo PHP
    chmod 755 "${REMOTE_PUBLIC}/assets/images/produtos" 2>/dev/null || true

    # identity.php: apenas leitura pelo dono
    chmod 640 "${REMOTE_PUBLIC}/theme/identity.php"

    # migrate.php: apenas CLI
    chmod 640 "${REMOTE_DB}/migrate.php" 2>/dev/null || true
SSHEOF

ok "Permissões OK."

# ─────────────────────────────────────────────────────────────────────────────
# 9. OWNER DOS ARQUIVOS
# ─────────────────────────────────────────────────────────────────────────────

sep
log "Garantindo ownership dos arquivos (${REMOTE_USER}:${REMOTE_USER})..."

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
