#!/usr/bin/env bash
# =============================================================================
# instances/pontoarabe.sh — Configuração de deploy: Ponto Árabe
# =============================================================================
# ATENÇÃO: Este arquivo contém credenciais. NÃO commitar no Git.
# =============================================================================

# ── Conexão SSH ───────────────────────────────────────────────────────────────
REMOTE_HOST="cpanel-jbv"

# ── Usuário do cPanel ─────────────────────────────────────────────────────────
REMOTE_USER="pontoarabeapp"

# ── Caminhos no servidor ──────────────────────────────────────────────────────
REMOTE_PUBLIC="/home/${REMOTE_USER}/public_html"
REMOTE_DB="/home/${REMOTE_USER}/db"

# ── Identidade visual ─────────────────────────────────────────────────────────
THEME_NAME="pontoarabe"

APP_NAME="Ponto Árabe"
APP_TAGLINE="Peça pelo celular, retire na hora"
PIX_CIDADE="Sao Paulo"

# ── Banco de dados ────────────────────────────────────────────────────────────
DB_HOST="localhost"
DB_NAME="pontoarabeapp_vendas"
DB_USER="pontoarabeapp_vendas"
DB_PASS="klsjdf8ow7ru98ioey"
DB_CHARSET="utf8mb4"
