#!/usr/bin/env bash
# =============================================================================
# instances/divino-strogonoff.sh — Configuração de deploy: Divino Strogonoff
# =============================================================================
# ATENÇÃO: Este arquivo contém credenciais. NÃO commitar no Git.
# =============================================================================

# ── Conexão SSH ───────────────────────────────────────────────────────────────
REMOTE_HOST="cpanel-jbv"

# ── Usuário do cPanel ─────────────────────────────────────────────────────────
REMOTE_USER="divinostrogonoff"

# ── Caminhos no servidor ──────────────────────────────────────────────────────
REMOTE_PUBLIC="/home/${REMOTE_USER}/public_html"
REMOTE_DB="/home/${REMOTE_USER}/db"

# ── Identidade visual ─────────────────────────────────────────────────────────
THEME_NAME="divino-strogonoff"

APP_NAME="Divino Strogonoff"
APP_TAGLINE="O sabor que você merece"
PIX_CIDADE="Sao Paulo"

# ── Banco de dados ────────────────────────────────────────────────────────────
DB_HOST="localhost"
DB_NAME="divinostrogonoff_vendas"
DB_USER="divinostrogonoff_vendas"
DB_PASS="Hi238rifweu8iuy"
DB_CHARSET="utf8mb4"
