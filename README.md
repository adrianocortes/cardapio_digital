# Sistema de Pedidos — Plataforma Multi-instância

Aplicação web de pedidos para eventos e estabelecimentos de pequeno porte. Desenvolvida em PHP puro com deploy em cPanel, serve múltiplos clientes a partir de um único repositório.

> **Origem:** projeto escolar de Empreendedorismo — 8º ano. O sistema foi construído de forma incremental por alunos, com arquitetura pensada para crescer junto com o projeto.

---

## O que o sistema faz

| Funcionalidade | Descrição |
|----------------|-----------|
| **Vitrine pública** | Cardápio com fotos, preços e carrinho Alpine.js (sem login) |
| **Fazer pedido** | Cliente informa o nome, confirma os itens e recebe número do pedido |
| **PIX na confirmação** | QR Code e chave PIX gerados dinamicamente na tela de sucesso |
| **Painel de atendimento** | Dashboard em tempo real com polling a cada 10s para a equipe |
| **Controle de status** | Aberto → Pago → Em preparo → Pronto → Entregue / Cancelado |
| **Relatórios** | Resumo por produto e detalhe por pedido, com exportação CSV |
| **Administração** | CRUD de usuários, produtos (com upload de foto) e configurações |
| **Multi-instância** | Mesmo código serve N clientes com identidade visual e banco separados |

---

## Stack

| Camada | Tecnologia | Observação |
|--------|-----------|------------|
| Backend | PHP 8.3 puro | Sem framework, sem Composer |
| Banco | MariaDB / MySQL | Migrations SQL versionadas |
| Frontend | HTML + CSS + Alpine.js v3 | Alpine via CDN, sem build step |
| Hosting | cPanel + Apache | Deploy incremental via rsync + SSH |
| Dev local | Docker Compose | PHP 8.3-Apache + MariaDB 11.4 |

---

## Estrutura do repositório

```
├── src/                    # Código-fonte PHP (raiz servida pelo Apache)
│   ├── .htaccess           # Roteamento limpo + segurança
│   ├── index.php           # Vitrine pública + carrinho Alpine.js
│   ├── config/app.php      # Constantes globais (fallback dev)
│   ├── includes/           # db.php · auth.php · helpers.php · pix.php
│   ├── templates/          # header.php + footer.php (compartilhados)
│   ├── admin/              # Produtos · Usuários · Relatórios · Configurações
│   ├── painel/             # Painel de atendimento
│   ├── api/                # Endpoints JSON (polling)
│   └── assets/             # CSS · JS · imagens
│
├── themes/                 # Identidade visual por cliente
│   ├── pontoarabe/         # identity.php · theme.css · logo.png · banner.png
│   └── divino-strogonoff/  # identity.php · theme.css · logo.png · banner.png
│
├── db/
│   ├── migrations/         # SQL numerado sequencialmente (001, 002 ...)
│   └── migrate.php         # Runner: aplica apenas migrations pendentes
│
├── instances/
│   └── exemplo.sh          # Template de configuração por instância (copiar e preencher)
│
├── infra/
│   ├── docker-compose.yml
│   └── .env.example        # Variáveis Docker para dev local
│
├── setup.sh                # Configura ambiente dev (cria symlink src/theme)
├── deploy.sh               # Deploy para cPanel (não commitado — contém credenciais)
└── docs/                   # Documentação completa (PRDs, SPECs, ADRs)
```

---

## Primeiros passos — desenvolvimento local

### Pré-requisitos
- Docker Desktop instalado
- Git

### 1. Clonar e configurar

```bash
git clone <url-do-repo>
cd pontoarabe

chmod +x setup.sh
./setup.sh pontoarabe          # ativa o tema "pontoarabe" (padrão)
```

O `setup.sh` cria o symlink `src/theme → themes/pontoarabe` e gera o arquivo `instances/pontoarabe.sh` a partir do template.

### 2. Subir o ambiente

```bash
cd infra
cp .env.example .env           # apenas na primeira vez
docker compose up -d
```

Acesse: [http://localhost:8080](http://localhost:8080)

### 3. Aplicar o banco de dados

```bash
# Dentro do container (uma vez após subir pela primeira vez)
docker exec -it pontoarabe-app php /var/www/pontoarabe/db/migrate.php
```

### 4. Credenciais padrão

| Campo | Valor |
|-------|-------|
| Usuário | `admin` |
| Senha | `admin123` |
| Perfil | Administrador |

> Troque a senha imediatamente após o primeiro acesso em produção.

### Trocar de tema em dev

```bash
./setup.sh divino-strogonoff   # ativa Divino Strogonoff
./setup.sh pontoarabe          # volta para Ponto Árabe
```

---

## Multi-instância — como funciona

Cada cliente tem:
- Uma pasta `themes/<cliente>/` com identidade visual (CSS, logo, banner)
- Um arquivo `instances/<cliente>.sh` com credenciais e parâmetros de deploy (**não commitado**)
- Um banco de dados próprio no servidor

Em **desenvolvimento**, `src/theme` é um symlink que aponta para o tema ativo — troque o symlink para alternar entre clientes.

Em **produção**, o script `deploy.sh` copia os arquivos do tema para `public_html/theme/` e gera o `identity.php` com as credenciais do banco diretamente no servidor.

### Para adicionar um novo cliente

1. Copie um tema existente: `cp -r themes/pontoarabe themes/novo-cliente`
2. Edite `themes/novo-cliente/identity.php` com nome e slogan
3. Substitua `logo.png` e `banner.png`
4. Ajuste as cores em `theme.css`
5. Execute `./setup.sh novo-cliente` para ativar em dev
6. Preencha `instances/novo-cliente.sh` com as credenciais do servidor
7. Execute `./deploy.sh novo-cliente` para subir em produção

---

## Deploy para produção (cPanel)

### Configuração única

```bash
# Copie o template e preencha os valores reais
cp instances/exemplo.sh instances/pontoarabe.sh
# editar: REMOTE_HOST, REMOTE_USER, DB_NAME, DB_USER, DB_PASS, APP_NAME ...
```

Configure o host SSH em `~/.ssh/config`:
```
Host cpanel-jbv
    HostName   servidor.cpanel.net
    User       pontoarabeapp
    IdentityFile ~/.ssh/id_rsa
```

### Executar deploy

```bash
chmod +x deploy.sh              # apenas na primeira vez
./deploy.sh pontoarabe          # deploy da instância Ponto Árabe
./deploy.sh divino-strogonoff   # deploy da instância Divino Strogonoff
```

O script:
1. Testa a conexão SSH
2. Garante a estrutura de pastas no servidor
3. Envia `src/` via rsync (incremental — só o que mudou)
4. Envia `themes/<instancia>/` para `public_html/theme/`
5. Gera `public_html/theme/identity.php` com todas as credenciais
6. Executa `migrate.php` no servidor (aplica migrations pendentes)
7. Ajusta permissões e ownership dos arquivos

> `deploy.sh` e `instances/*.sh` estão no `.gitignore` — nunca são commitados.

---

## Banco de dados

### Migrations

As migrations ficam em `db/migrations/` com numeração sequencial. O runner `db/migrate.php` registra quais já foram aplicadas e executa apenas as novas.

```bash
php db/migrate.php              # local (dentro do container) ou no servidor
```

| Migration | O que faz |
|-----------|-----------|
| 001 | Cria tabela `usuarios` |
| 002 | Seed do usuário admin padrão |
| 003 | Cria tabela `produtos` |
| 004 | Cria tabela `pedidos` |
| 005 | Cria tabela `pedido_itens` |
| 006 | Adiciona status `pago` e `cancelado` ao pedido |
| 007 | Cria tabela `configuracoes` (chave PIX e outros) |
| 008 | Adiciona colunas de rastreabilidade de ações ao pedido |

### Reset completo (dev)

```sql
TRUNCATE TABLE pedido_itens;
TRUNCATE TABLE pedidos;
```

---

## Segurança

| Item | Implementação |
|------|--------------|
| Senhas | `password_hash()` bcrypt |
| CSRF | Token em formulários POST + meta tag para `fetch()` JS |
| Saída HTML | Toda saída via `s()` → `htmlspecialchars()` |
| SQL | PDO com prepared statements (sem SQL injection) |
| Upload | Validação de MIME real via `finfo_file()` |
| Preço | Sempre lido do banco no servidor — JS nunca define valor |
| Credenciais | Fora do repositório (`instances/*.sh` no `.gitignore`) |
| Fuso horário | `America/Sao_Paulo` fixado em PHP + MySQL |

---

## Documentação

Toda a documentação técnica está em `docs/`:

| Pasta | Conteúdo |
|-------|----------|
| `docs/prd/` | Product Requirements Documents (PRD-001 a PRD-012) |
| `docs/spec/` | Especificações técnicas com código completo (SPEC-001 a SPEC-012) |
| `docs/adr/` | Architecture Decision Records |
| `docs/context/` | Estado atual do projeto e handoff entre sessões |

Para ver o estado atual de implementação, consulte [`docs/context/ESTADO-ATUAL.md`](docs/context/ESTADO-ATUAL.md).

---

## Convenções do projeto

- Saída HTML: sempre `s($valor)` — nunca `echo $var` direto
- Formulários POST: sempre `<?= campo_csrf() ?>` + `csrf_verificar()` no início
- Nova tabela: arquivo em `db/migrations/` com próximo número → rodar `migrate.php`
- Nova rota: linha em `src/.htaccess` com flag `[L]` ou `[QSA,L]`
- Cores e tipografia: `var(--nome)` no CSS — nunca valores fixos em `app.css`
- Sem framework, sem Composer, sem Node
