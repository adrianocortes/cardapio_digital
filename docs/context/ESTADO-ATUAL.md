# Estado Atual do Projeto — Handoff

- **Última atualização:** 2026-05-22
- **Sessão:** Multi-instância operacional (Ponto Árabe + Divino Strogonoff), PIX implementado, controle de ações especificado aguardando implementação + 3 novos PRDs de produto definidos (PRD-011, PRD-012 e atualização do PRD-010)

---

## Resumo Rápido

| Item | Situação |
|------|----------|
| Infraestrutura Docker (local) | Funcionando |
| Deploy para produção (cPanel) | Funcionando via `./deploy.sh <instancia>` |
| Banco de dados | 8 migrations criadas — 007 e 008 pendentes de execução em produção |
| Autenticação (login/logout/sessão) | Implementado ✓ |
| CRUD de Usuários | Implementado ✓ |
| Cadastro de Produtos (admin) | Implementado ✓ |
| Vitrine do Cardápio (pública) | Implementado ✓ |
| Carrinho JS + Confirmar + Sucesso | Implementado ✓ |
| Painel de Atendimento | Implementado ✓ |
| Revisar Carrinho | Implementado ✓ |
| Relatórios | Implementado ✓ |
| **Multi-instância (temas)** | Implementado ✓ — Ponto Árabe + Divino Strogonoff ativos |
| **PIX na tela de sucesso** | Implementado pelo dev ✓ — fix de QR code pendente de deploy |
| **Configurações (chave PIX)** | Implementado ✓ — `/admin/configuracoes` |
| **Controle de ações no painel** | Especificado (SPEC-010) — aguarda implementação pelo dev |
| **Validação de disponibilidade** | Especificado (SPEC-011) — aguarda implementação pelo dev |
| **Menu responsivo (mobile)** | Especificado (SPEC-012) — aguarda implementação pelo dev |
| **Fuso horário** | Corrigido em `db.php` — pendente de deploy |
| **Validação de disponibilidade ao fechar pedido** | Especificado (PRD-011) — aguarda implementação |
| **Menu responsivo mobile (hamburger)** | Especificado (PRD-012) — aguarda implementação |

---

## Multi-instância — Situação Atual

O projeto serve dois clientes a partir do mesmo código-fonte.

| | Ponto Árabe | Divino Strogonoff |
|--|--|--|
| SSH host | ver `instances/pontoarabe.sh` | ver `instances/divino-strogonoff.sh` |
| Usuário cPanel | ver `instances/pontoarabe.sh` | ver `instances/divino-strogonoff.sh` |
| Web root | `/home/<usuario>/public_html` | `/home/<usuario>/public_html` |
| Banco | ver `instances/pontoarabe.sh` | ver `instances/divino-strogonoff.sh` |
| Tema | `themes/pontoarabe/` | `themes/divino-strogonoff/` |
| Vars de deploy | `instances/pontoarabe.sh` | `instances/divino-strogonoff.sh` |

### Comandos de deploy
```bash
./deploy.sh pontoarabe
./deploy.sh divino-strogonoff
```

### Trocar tema ativo em dev
```bash
./setup.sh pontoarabe          # ativa Ponto Árabe
./setup.sh divino-strogonoff   # ativa Divino Strogonoff
```

---

## Pendências Imediatas (antes do próximo ciclo)

### 1. Deploy das correções recentes

Dois arquivos foram corrigidos localmente e precisam de deploy:

| Arquivo | Correção |
|---------|----------|
| `src/includes/db.php` | Timezone fixado para `America/Sao_Paulo` (PHP + MySQL) |
| `src/sucesso.php` | QR code: `correctLevel.M` → `correctLevel.L` |

```bash
./deploy.sh pontoarabe
./deploy.sh divino-strogonoff
```

### 2. Configurar chave PIX no Ponto Árabe

Após o deploy, acessar `/admin/configuracoes` no Ponto Árabe e preencher a chave PIX real.
A chave deve ser o identificador simples (telefone, CNPJ, e-mail ou UUID) — **não** o código "PIX Copia e Cola".

### 3. Implementar SPEC-010 — Controle de Ações no Painel

Ver checklist detalhado na seção abaixo.

---

## Feature Pendente — SPEC-010: Controle de Ações no Painel

Código completo em `docs/spec/SPEC-010-controle-acoes-painel.md`.

| # | Ação | Arquivo |
|---|------|---------|
| 1 | Criar migration | `db/migrations/008_alter_pedidos_responsaveis.sql` |
| 2 | Rodar migration | `php db/migrate.php` |
| 3 | Substituir endpoint de ações | `src/painel/acao.php` |
| 4 | Substituir endpoint JSON | `src/api/pedidos.php` |
| 5 | Adicionar `perfil: ''` ao store painel | `src/assets/js/app.js` |
| 6 | Atualizar método `cancelar()` no store | `src/assets/js/app.js` |
| 7 | Substituir painel completo | `src/painel/index.php` |
| 8 | Adicionar CSS de rastreabilidade | `src/assets/css/app.css` |

**O que muda visualmente:**
- Botões "Pago" e "Cancelar" ficam desabilitados para Atendente
- "Pago" e "Cancelar" exigem confirmação (`confirm()`)
- Badge "Em preparo" mostra o nome do responsável abaixo
- Histórico "quem fez o quê" aparece no detalhe expandido do pedido

> ⚠️ **Atenção ao dev:** o SPEC-010 revoga a permissão de cancelamento do SPEC-005. Atendentes não podem mais cancelar. Ver nota no topo do SPEC-010.

---

## Estrutura de Arquivos Atual

```
pontoarabe/
├── db/
│   ├── migrations/
│   │   ├── 001_create_usuarios.sql
│   │   ├── 002_seed_admin_user.sql
│   │   ├── 003_create_produtos.sql
│   │   ├── 004_create_pedidos.sql
│   │   ├── 005_create_pedido_itens.sql
│   │   ├── 006_alter_pedidos_status.sql
│   │   ├── 007_create_configuracoes.sql    ← PIX — aplicar se não rodou
│   │   └── 008_alter_pedidos_responsaveis.sql  ← SPEC-010 — criar e rodar
│   └── migrate.php
│
├── src/
│   ├── .htaccess
│   ├── index.php                  ← vitrine + carrinho Alpine.js
│   ├── confirmar.php
│   ├── pedido.php
│   ├── sucesso.php                ← bloco PIX com QR code
│   ├── carrinho.php               ← revisão do carrinho
│   ├── login.php / logout.php
│   ├── theme/                     ← symlink dev → ../themes/<ativo>
│   ├── config/
│   │   └── app.php                ← fallbacks de identidade (dev)
│   ├── includes/
│   │   ├── db.php                 ← PDO + timezone + carrega identity.php
│   │   ├── auth.php
│   │   ├── helpers.php
│   │   └── pix.php                ← gerador EMV BR Code + leitor de chave
│   ├── templates/
│   │   ├── header.php             ← usa /theme/theme.css e /theme/logo.png
│   │   ├── footer.php
│   │   └── 403.php
│   ├── admin/
│   │   ├── usuarios/
│   │   ├── produtos/
│   │   ├── relatorios/
│   │   │   ├── resumo.php
│   │   │   └── detalhe.php
│   │   └── configuracoes.php      ← editar chave PIX
│   ├── painel/
│   │   ├── index.php              ← painel com polling Alpine.js
│   │   └── acao.php               ← POST muda status
│   ├── api/
│   │   └── pedidos.php            ← JSON para polling do painel
│   └── assets/
│       ├── css/
│       │   └── app.css            ← estilos gerais (sem theme.css — está no tema)
│       ├── js/
│       │   └── app.js             ← Alpine stores: carrinho + painel
│       └── images/
│           ├── logo-cartao.png    ← LEGADO — usar theme/banner.png
│           ├── produto-placeholder.svg
│           └── produtos/          ← uploads (preservado pelo deploy)
│
├── themes/
│   ├── pontoarabe/
│   │   ├── identity.php           ← APP_NAME, APP_TAGLINE, _PIX_CIDADE
│   │   ├── theme.css              ← paleta verde-sálvia
│   │   ├── logo.png
│   │   └── banner.png
│   └── divino-strogonoff/
│       ├── identity.php           ← APP_NAME, APP_TAGLINE, _PIX_CIDADE
│       ├── theme.css              ← paleta terracota (#8B3000)
│       ├── logo.png
│       └── banner.png
│
├── instances/
│   ├── exemplo.sh                 ← template (commitado)
│   ├── pontoarabe.sh              ← credenciais reais (gitignored)
│   └── divino-strogonoff.sh       ← credenciais reais (gitignored)
│
├── deploy.sh                      ← parametrizado por instância (gitignored)
├── setup.sh                       ← setup dev: cria symlink src/theme
├── .gitignore
└── infra/
    ├── docker-compose.yml
    └── .env.example
```

---

## Banco de Dados

### Migrations e status

| Migration | O que cria/altera | Produção Ponto Árabe | Produção Divino Strogonoff |
|-----------|------------------|---------------------|--------------------------|
| 001 | Tabela `usuarios` | ✓ | ✓ |
| 002 | Seed usuário admin | ✓ | ✓ |
| 003 | Tabela `produtos` | ✓ | ✓ |
| 004 | Tabela `pedidos` | ✓ | ✓ |
| 005 | Tabela `pedido_itens` | ✓ | ✓ |
| 006 | Adiciona `pago`, `cancelado` ao ENUM status | ✓ | ✓ |
| 007 | Tabela `configuracoes` (chave PIX) | Verificar | Verificar |
| 008 | Colunas responsável em `pedidos` (SPEC-010) | ❌ Pendente | ❌ Pendente |

### Fluxo de status do pedido
```
Aberto → Pago → Em preparo → Pronto → Entregue
                                    ↘ Cancelado (somente Admin — PRD-010)
```

### Reset de numeração entre eventos
```sql
TRUNCATE TABLE pedido_itens;
TRUNCATE TABLE pedidos;
```

---

## URLs Completas

| URL | Descrição | Acesso |
|-----|-----------|--------|
| `/` | Vitrine + carrinho Alpine.js | Público |
| `/carrinho` | Revisar carrinho | Público |
| `/confirmar` | Revisão server-side | Público |
| `/pedido` | Grava pedido (POST) | Público |
| `/sucesso` | Confirmação + bloco PIX | Público |
| `/login` / `/logout` | Autenticação | — |
| `/painel` | Painel de atendimento (polling) | Autenticado |
| `/painel/acao` | Mudar status (POST) | Autenticado |
| `/api/pedidos` | JSON polling do painel | Autenticado |
| `/admin/usuarios` | CRUD usuários | Admin |
| `/admin/produtos` | CRUD produtos | Admin |
| `/admin/relatorios` | Relatório resumo | Admin |
| `/admin/relatorios/detalhe` | Relatório detalhe | Admin |
| `/admin/configuracoes` | Configurações (chave PIX) | Admin |

---

## Como Rodar Localmente

```bash
# Setup inicial (uma vez)
chmod +x setup.sh && ./setup.sh          # cria symlink src/theme
cd infra && cp .env.example .env         # preencher DB_PASS
docker compose up --build

# Trocar tema ativo
./setup.sh pontoarabe
./setup.sh divino-strogonoff

# Acessar
http://localhost:8080
```

**Credenciais padrão:** `admin` / `admin123`

---

## Identidade Visual — Como Funciona

Cada instância tem sua própria pasta em `themes/`. Em dev, `src/theme` é um symlink para o tema ativo. Em produção, o deploy copia os arquivos diretamente.

| O que muda por instância | Onde fica |
|--------------------------|-----------|
| Nome e slogan | `themes/<cliente>/identity.php` |
| Cores e tipografia | `themes/<cliente>/theme.css` |
| Logo (header) | `themes/<cliente>/logo.png` |
| Banner (homepage) | `themes/<cliente>/banner.png` |
| Cidade para QR code PIX | `themes/<cliente>/identity.php` → `_PIX_CIDADE` |
| Credenciais de banco + SSH | `instances/<cliente>.sh` (gitignored) |

> `_PIX_CIDADE` não pode ter acento — restrição do padrão EMV (ex: `'Sao Paulo'`).

---

## Decisões Arquiteturais

| ADR | Decisão |
|-----|---------|
| ADR-001 | Stack: PHP 8.3 + MariaDB + Apache/cPanel |
| ADR-002 | PHP puro — sem framework, sem Composer |
| ADR-003 | Migrations SQL numeradas + `db/migrate.php` |
| ADR-004 | Alpine.js v3 via CDN para reatividade |
| SPEC-008 | Multi-instância via `themes/` + symlink dev + deploy parametrizado |
| SPEC-009 | QR code PIX: EMV BR Code em PHP puro + `qrcodejs` via CDN |
| SPEC-010 | Controle de acesso: `disabled` no frontend + 6 colunas em `pedidos` |

---

## Regras de Negócio

| Tema | Decisão |
|------|---------|
| Acesso público | `/`, `/carrinho`, `/confirmar`, `/pedido`, `/sucesso` |
| Polling do painel | A cada 10 segundos via `fetch()` |
| Cancelamento | Somente **Administrador** (PRD-010 revogou permissão do Atendente) |
| Preço do pedido | Sempre snapshot do banco — nunca do cliente (JS) |
| Carrinho | `sessionStorage` — perde ao fechar o browser |
| Número do pedido | `AUTO_INCREMENT` — reset manual antes do evento |
| Pagamento | PIX — bloco na tela de sucesso com QR code dinâmico |
| QR code PIX | EMV BR Code com valor + chave + descrição — `correctLevel.L` |
| Chave PIX | Tabela `configuracoes` do banco — editável pelo admin |
| Fuso horário | `America/Sao_Paulo` fixado em `db.php` (PHP + MySQL) |
| Validação de produtos ao fechar pedido | Servidor valida status de todos os itens antes de criar o pedido — bloqueia se inativo (PRD-011) |
| Produto indisponível ao confirmar | Aviso ao cliente → remove item → volta ao carrinho ou cardápio se vazio (PRD-011) |
| Menu mobile | Hamburger no mobile; link Painel sempre visível no header; menu horizontal no desktop (PRD-012) |

---

## Segurança

- Senhas: `password_hash()` bcrypt
- CSRF: token em formulários POST + meta tag para fetch JS
- HTML: toda saída via `s()` → `htmlspecialchars()`
- Banco: PDO com prepared statements
- Perfil: `requer_perfil('administrador')` ou `requer_login()`
- Upload: MIME real via `finfo_file()`, filename via `uniqid()`
- Preço: lido do banco em `confirmar.php` — JS nunca define preço
- identity.php no servidor: `chmod 640` + bloqueado via `theme/.htaccess`

---

## Documentação de Referência

| Documento | Conteúdo |
|-----------|----------|
| `docs/prd/PRD-001` | Escopo geral v1 |
| `docs/prd/PRD-004` | Sprint 3 — Fazer Pedido |
| `docs/prd/PRD-005` | Painel de Atendimento (revisado pelo PRD-010) |
| `docs/prd/PRD-006` | Revisar Carrinho |
| `docs/prd/PRD-007` | Relatórios |
| `docs/prd/PRD-008` | Multi-instância |
| `docs/prd/PRD-009` | PIX na tela de sucesso |
| `docs/prd/PRD-010` | Controle de ações no painel |
| `docs/spec/SPEC-005` | Painel — código completo |
| `docs/spec/SPEC-006` | Revisar Carrinho — código completo |
| `docs/spec/SPEC-007` | Relatórios — código completo |
| `docs/spec/SPEC-008` | Multi-instância — estrutura e deploy |
| `docs/spec/SPEC-009` | PIX — EMV BR Code + tela de sucesso |
| `docs/spec/SPEC-010` | **Controle de ações — código completo (implementar)** |
| `docs/spec/SPEC-011` | **Validação de disponibilidade — código completo (implementar)** |
| `docs/spec/SPEC-012` | **Menu responsivo (mobile) — código completo (implementar)** |
| `docs/prd/PRD-011` | Validação de disponibilidade ao fechar pedido |
| `docs/prd/PRD-012` | Menu responsivo mobile (hamburger) |
