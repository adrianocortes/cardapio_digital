#!/usr/bin/env bash
# =============================================================================
# instances/exemplo.sh — Template de configuração por instância
# =============================================================================
# Copie este arquivo para instances/<nome-do-cliente>.sh e preencha os valores.
# O arquivo gerado NÃO deve ser commitado no Git (está no .gitignore).
#
# Uso: ./deploy.sh <nome-do-cliente>
#      exemplo: ./deploy.sh pontoarabe
# =============================================================================

# ── Conexão SSH ───────────────────────────────────────────────────────────────
# Host configurado em ~/.ssh/config (entry "Host <nome>")
REMOTE_HOST="TROCAR_HOST_SSH"

# ── Usuário do cPanel ─────────────────────────────────────────────────────────
# cPanel → Account Information → Username
REMOTE_USER="TROCAR_USUARIO_CPANEL"

# ── Caminhos no servidor ──────────────────────────────────────────────────────
REMOTE_PUBLIC="/home/${REMOTE_USER}/public_html"
REMOTE_DB="/home/${REMOTE_USER}/db"

# ── Identidade visual ─────────────────────────────────────────────────────────
# Nome da pasta dentro de themes/
THEME_NAME="TROCAR_NOME_TEMA"        # ex: pontoarabe | divino-strogonoff

APP_NAME="TROCAR_NOME_ESTABELECIMENTO"
APP_TAGLINE="TROCAR_SLOGAN"
PIX_CIDADE="TROCAR_CIDADE"    # sem acento — padrão EMV (ex: Sao Paulo, Brasilia)

# ── Banco de dados ────────────────────────────────────────────────────────────
# cPanel → MySQL® Databases
DB_HOST="localhost"
DB_NAME="TROCAR_DB_NAME"
DB_USER="TROCAR_DB_USER"
DB_PASS="TROCAR_DB_PASS"
DB_CHARSET="utf8mb4"
