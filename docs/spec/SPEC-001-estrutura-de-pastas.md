# SPEC-001 — Estrutura de Pastas do Projeto

- **Status:** Definido
- **Data:** 2026-05-17
- **Autor:** Equipe Ponto Árabe
- **Depende de:** ADR-002 (PHP puro), ADR-003 (banco de dados), PRD-002 (Sprint 1)

---

## Visão Geral

Este documento define a estrutura de diretórios e arquivos do projeto, com a responsabilidade de cada item. É a referência canônica para o DEV ao criar novos arquivos — qualquer adição deve seguir a organização aqui documentada.

---

## Árvore Completa

```
pontoarabe/                        ← raiz do repositório
├── db/                            ← scripts de banco de dados (fora do src/)
│   ├── migrations/                ← SQL versionado por funcionalidade
│   │   ├── 001_create_usuarios.sql
│   │   ├── 002_create_produtos.sql
│   │   └── 003_create_pedidos.sql
│   └── seed/                      ← dados iniciais obrigatórios
│       └── 001_admin_user.sql     ← usuário administrador padrão
│
├── src/                           ← raiz do código da aplicação
│   │                                 (Apache serve este diretório como DocumentRoot)
│   ├── .htaccess                  ← regras Apache: URLs limpas, segurança básica
│   ├── index.php                  ← ponto de entrada público; redireciona para /pedido
│   ├── login.php                  ← tela de login (F1)
│   ├── logout.php                 ← encerra sessão e redireciona para /login (F2)
│   │
│   ├── config/
│   │   └── app.php                ← constantes globais da aplicação (ver SPEC-002)
│   │
│   ├── includes/                  ← bibliotecas internas reutilizáveis
│   │   ├── db.php                 ← conexão PDO (padrão singleton simples)
│   │   ├── auth.php               ← funções de sessão e verificação de acesso
│   │   └── helpers.php            ← funções utilitárias: sanitização, redirect, etc.
│   │
│   ├── templates/                 ← layout base HTML compartilhado por todas as telas
│   │   ├── header.php             ← abre HTML, carrega CSS, exibe cabeçalho e nav
│   │   └── footer.php             ← fecha HTML, carrega JS
│   │
│   ├── admin/                     ← área administrativa (acesso: somente administrador)
│   │   └── usuarios/
│   │       ├── index.php          ← listagem de usuários (F3)
│   │       ├── novo.php           ← formulário de criação (F3)
│   │       └── editar.php         ← formulário de edição (F3)
│   │
│   ├── painel/                    ← painel de atendimento (acesso: admin + atendente)
│   │   └── index.php              ← listagem e gestão de pedidos (Sprint futura)
│   │
│   └── assets/                    ← arquivos estáticos servidos publicamente
│       ├── css/
│       │   ├── theme.css          ← variáveis CSS de cor, tipografia e identidade visual
│       │   └── app.css            ← estilos gerais (usa var(--...) do theme.css)
│       ├── js/
│       │   └── app.js             ← scripts gerais (polling, carrinho, etc.)
│       └── images/
│           └── logo.png           ← logo da empresa (placeholder; substituir pelo real)
│
├── infra/                         ← infraestrutura de desenvolvimento local (Docker)
│   ├── php/
│   │   ├── Dockerfile             ← imagem PHP 8.3 + Apache
│   │   └── vhost.conf             ← VirtualHost Apache apontando para src/
│   ├── mysql/
│   │   └── Dockerfile             ← imagem MariaDB 11.4
│   ├── docker-compose.yml         ← orquestração dos containers
│   └── .env.example               ← variáveis de ambiente (copiar para .env)
│
└── docs/                          ← documentação do projeto
    ├── adr/                       ← Architecture Decision Records
    │   ├── ADR-001-stack-tecnologica.md
    │   ├── ADR-002-php-puro-vs-framework.md
    │   └── ADR-003-estrategia-banco.md
    ├── prd/                       ← Product Requirements Documents
    │   ├── PRD-001-escopo-v1.md
    │   └── PRD-002-sprint1-autenticacao-usuarios.md
    ├── spec/                      ← Especificações técnicas
    │   ├── SPEC-001-estrutura-de-pastas.md    ← este arquivo
    │   └── SPEC-002-frontend-identidade.md
    └── context/
        └── README.md              ← contexto geral do projeto
```

---

## Responsabilidade de Cada Área

### `db/` — Scripts de Banco de Dados

Fica fora do `src/` intencionalmente: **não deve ser acessível pelo Apache**. Contém apenas arquivos SQL.

| Pasta | Conteúdo |
|---|---|
| `db/migrations/` | Um arquivo `.sql` por alteração de schema, numerado em ordem |
| `db/seed/` | Dados iniciais obrigatórios para o sistema funcionar (ex: usuário admin) |

Regra: nunca modificar um arquivo de migration já aplicado. Criar um arquivo novo para alterações.

---

### `src/config/` — Configuração da Aplicação

Arquivo único: `app.php`. Define constantes globais disponíveis em toda a aplicação após `require_once`.

Não contém lógica de negócio — apenas definições estáticas.

---

### `src/includes/` — Bibliotecas Internas

Funções reutilizáveis sem estado próprio (exceção: `db.php`, que mantém a conexão PDO).

| Arquivo | Responsabilidade |
|---|---|
| `db.php` | Cria e retorna a conexão PDO usando as variáveis de ambiente do servidor |
| `auth.php` | `session_start()`, `requer_login()`, `requer_perfil()`, `usuario_logado()` |
| `helpers.php` | `redirecionar()`, `sanitizar()`, `formatar_moeda()`, e outras utilitárias |

Regra: arquivos em `includes/` **não produzem saída HTML** — são incluídos no início dos scripts de tela.

---

### `src/templates/` — Layout Base

Dois arquivos que encapsulam o HTML externo (doctype, head, header, footer, tags de fechamento).

Toda tela PHP inclui `header.php` no início e `footer.php` no fim. Detalhes em SPEC-002.

---

### `src/admin/` e `src/painel/` — Áreas Protegidas

Cada subpasta corresponde a uma área funcional. Os arquivos PHP dentro delas verificam a sessão e o perfil antes de qualquer saída.

Estrutura de cada arquivo de tela:

```php
<?php
require_once __DIR__ . '/../../includes/auth.php';
requer_perfil('administrador');           // redireciona se não tiver permissão

$pageTitle = 'Usuários';
require_once __DIR__ . '/../../templates/header.php';
?>

<!-- conteúdo HTML da tela -->

<?php require_once __DIR__ . '/../../templates/footer.php'; ?>
```

---

### `src/assets/` — Arquivos Estáticos

Acessíveis publicamente via URL `/assets/...`. Subdivisão:

| Pasta | Conteúdo |
|---|---|
| `css/` | `theme.css` (variáveis) e `app.css` (estilos gerais) |
| `js/` | Scripts JavaScript da aplicação |
| `images/` | Logo e demais imagens (sem subpastas por enquanto) |

---

## URLs da Aplicação

| URL | Arquivo servido | Acesso |
|---|---|---|
| `/` | `src/index.php` | Público |
| `/login` | `src/login.php` | Público |
| `/logout` | `src/logout.php` | Autenticado |
| `/admin/usuarios` | `src/admin/usuarios/index.php` | Administrador |
| `/admin/usuarios/novo` | `src/admin/usuarios/novo.php` | Administrador |
| `/admin/usuarios/editar` | `src/admin/usuarios/editar.php` | Administrador |
| `/painel` | `src/painel/index.php` | Admin + Atendente |

O mapeamento de URL para arquivo é feito via `.htaccess` com `mod_rewrite` (Apache).

---

## Regras de Organização

1. **Novos módulos** criam subpastas dentro de `src/admin/` ou `src/painel/` conforme o perfil de acesso.
2. **Novas tabelas** criam um arquivo em `db/migrations/` com o próximo número disponível.
3. **Novos dados de seed** criam um arquivo em `db/seed/` com o próximo número disponível.
4. **Arquivos de include** novos vão para `src/includes/` — nunca produzem saída HTML.
5. **Imagens de conteúdo** (ex: fotos de produtos) vão para `src/assets/images/` (podendo criar subpastas como `images/produtos/` quando necessário).
6. Nenhum arquivo dentro de `db/` deve ser colocado dentro de `src/` — o Apache não deve servir SQL.

---

## Referências

- ADR-002 — PHP Puro vs Framework
- ADR-003 — Estratégia de Migração de Banco de Dados
- SPEC-002 — Frontend e Identidade Visual
- PRD-002 — Sprint 1: Autenticação e Usuários
