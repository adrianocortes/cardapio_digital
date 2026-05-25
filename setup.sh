#!/usr/bin/env bash
# =============================================================================
# setup.sh — Configuração inicial do ambiente de desenvolvimento
# =============================================================================
# Executar uma vez após clonar o repositório:
#   chmod +x setup.sh && ./setup.sh [tema]
#
#   Exemplos:
#     ./setup.sh                   → ativa pontoarabe (padrão)
#     ./setup.sh divino-strogonoff → ativa divino-strogonoff
# =============================================================================

set -e

BOLD="\033[1m"
GREEN="\033[1;32m"
BLUE="\033[1;34m"
RESET="\033[0m"

DEFAULT_THEME="${1:-pontoarabe}"

echo -e "${BOLD}Setup do ambiente de desenvolvimento${RESET}"
echo -e "${BLUE}Tema:${RESET} ${DEFAULT_THEME}"
echo ""

# Garantir que está na raiz do projeto
[ -d "src" ] || { echo "Execute a partir da raiz do projeto."; exit 1; }
[ -d "themes/${DEFAULT_THEME}" ] || { echo "Tema não encontrado: themes/${DEFAULT_THEME}"; exit 1; }

# 1. Criar/atualizar symlink do tema ativo
ln -sfn "../themes/${DEFAULT_THEME}" src/theme
echo -e "${GREEN}[ok]${RESET}    src/theme → themes/${DEFAULT_THEME}"

# 2. Criar instances/<tema>.sh se não existir
INSTANCE_FILE="instances/${DEFAULT_THEME}.sh"
if [ ! -f "$INSTANCE_FILE" ]; then
    cp instances/exemplo.sh "$INSTANCE_FILE"
    echo -e "${GREEN}[ok]${RESET}    ${INSTANCE_FILE} criado a partir do exemplo."
    echo -e "         ${BOLD}Preencha as variáveis antes de rodar ./deploy.sh ${DEFAULT_THEME}${RESET}"
else
    echo -e "${GREEN}[ok]${RESET}    ${INSTANCE_FILE} já existe."
fi

# 3. Verificar Docker
if command -v docker >/dev/null 2>&1; then
    echo -e "${GREEN}[ok]${RESET}    Docker encontrado."
else
    echo -e "${BLUE}[info]${RESET}  Docker não encontrado — instale para rodar o banco localmente."
fi

echo ""
echo -e "${BOLD}Para trocar de tema:${RESET}"
echo "  ./setup.sh pontoarabe"
echo "  ./setup.sh divino-strogonoff"
echo ""
echo -e "${BOLD}Para subir o ambiente:${RESET}"
echo "  cd infra && docker compose up -d"
echo ""
echo -e "${GREEN}${BOLD}Setup concluído.${RESET}"
