# Contexto do Projeto — Ponto Árabe

## Visão Geral

O **Ponto Árabe** é um projeto escolar de empreendedorismo desenvolvido por alunos do 8º ano. O objetivo é montar um pequeno negócio de comida árabe durante um evento escolar, vendendo produtos típicos como kibe e esfirras, além de bebidas.

Para tornar a experiência mais moderna e prática, os alunos desenvolverão um **aplicativo de pedidos digital**, permitindo que os clientes façam seus pedidos diretamente pelo celular, sem necessidade de atendimento presencial na fila.

---

## Contexto do Negócio

| Item               | Detalhe                                                      |
|--------------------|--------------------------------------------------------------|
| **Nome**           | Ponto Árabe                                                  |
| **Origem**         | Projeto escolar — disciplina de Empreendedorismo             |
| **Série**          | 8º ano                                                       |
| **Produtos**       | Kibe, Esfirras, Bebidas                                      |
| **Canal de venda** | Aplicativo digital de pedidos (mobile-first)                 |
| **Público-alvo**   | Alunos, professores e demais participantes do evento         |

---

## Problema a Resolver

Filas e confusão no atendimento são comuns em eventos escolares. O aplicativo resolve isso permitindo:

- Que o cliente monte seu pedido digitalmente.
- Que o pedido chegue organizado à equipe de produção/entrega.
- Que o controle seja feito de forma simples e visual.

---

## Solução Proposta

Um aplicativo web simples, acessado via QR Code, onde o cliente:

1. Visualiza o cardápio com fotos e preços.
2. Adiciona itens ao carrinho.
3. Confirma o pedido e informa o nome para retirada.
4. Recebe um número de pedido para acompanhar.

A equipe de atendimento terá uma tela de painel (dashboard) para ver os pedidos em tempo real e marcá-los como prontos ou entregues.

---

## Restrições e Premissas

- O aplicativo deve ser **simples de usar** — o público inclui crianças e professores.
- Deve funcionar bem em **dispositivos móveis** (celulares), pois será acessado via QR Code.
- A solução deve ser **rápida de desenvolver**, dado o contexto escolar.
- Não é necessário sistema de pagamento integrado — o pagamento será feito presencialmente na retirada.
- O ambiente de uso é controlado (evento escolar, rede local ou internet disponível).

---

## Stack Tecnológica

| Camada      | Tecnologia        | Justificativa                                          |
|-------------|-------------------|--------------------------------------------------------|
| Backend     | PHP 8.3 (puro)    | Suporte nativo em cPanel, sem framework para reduzir complexidade |
| Banco       | MySQL / MariaDB   | Padrão em planos cPanel, gerenciado via phpMyAdmin     |
| Frontend    | HTML + CSS + JS   | Sem build step — upload direto no servidor             |
| Deploy      | cPanel            | Plano com SSH disponível                               |

- Ver **ADR-001** para a decisão de stack (PHP + MySQL + cPanel).
- Ver **ADR-002** para a decisão de PHP puro vs framework.

---

## Backlog (fora do escopo da v1)

- **Pagamento via PIX (Mercado Pago):** o responsável pelo projeto possui maquininha e conta no Mercado Pago. A integração será feita na v2, somente via PIX. Não há necessidade de cartão ou outros meios.

---

## Ambiente de Desenvolvimento Local

O desenvolvimento é feito localmente com Docker, com os arquivos do projeto mapeados como volume dentro dos containers. Qualquer alteração feita no Mac reflete imediatamente dentro do container, e vice-versa.

### Estrutura dos containers

| Container           | Imagem               | Porta  | Função                    |
|---------------------|----------------------|--------|---------------------------|
| `pontoarabe-app`    | `php:8.3-apache`     | 8080   | Servidor PHP + Apache     |
| `pontoarabe-db`     | `mariadb:11.4`       | 3306   | Banco de dados MariaDB    |

### Mapeamento de volume

O projeto inteiro é montado dentro do container de aplicação:

```
/Users/.../pontoarabe/  →  /var/www/pontoarabe/  (dentro do container)
```

O Apache serve a partir de `/var/www/pontoarabe/src`.

### Como subir o ambiente

```bash
cd infra
cp .env.example .env   # apenas na primeira vez
docker compose up --build
```

Acesse: `http://localhost:8080`

### Banco de dados na primeira subida

As migrations e seed são executados automaticamente pelo MariaDB na primeira inicialização do container (quando o volume de dados está vazio). Ver **ADR-003** para detalhes completos.

Para resetar o banco local e reaplicar todas as migrations do zero:

```bash
cd infra
docker compose down -v   # remove o volume de dados
docker compose up        # recria e aplica todas as migrations automaticamente
```

### Conectar no Cursor via Dev Container

Para abrir o Cursor conectado dentro do container `pontoarabe-app`:

1. Com os containers rodando, abrir a paleta de comandos no Cursor.
2. Buscar **"Attach to Running Container"**.
3. Selecionar `pontoarabe-app`.
4. O workspace dentro do container estará em `/var/www/pontoarabe`.

---

## Estrutura do Projeto

```
pontoarabe/
├── db/                        # Scripts de banco de dados (fora do src/)
│   ├── migrations/            # SQL versionado — um arquivo por alteração
│   └── seed/                  # Dados iniciais (usuário admin, etc.)
├── src/                       # Código-fonte da aplicação PHP
│   ├── .htaccess              # Roteamento Apache e regras de segurança
│   ├── index.php              # Ponto de entrada público
│   ├── login.php              # Tela de login
│   ├── logout.php             # Encerra sessão
│   ├── config/
│   │   └── app.php            # Constantes globais (APP_NAME, APP_TAGLINE...)
│   ├── includes/              # Funções reutilizáveis (db, auth, helpers)
│   ├── templates/             # Layout base HTML (header.php + footer.php)
│   ├── admin/                 # Área administrativa (somente administrador)
│   ├── painel/                # Painel de atendimento (admin + atendente)
│   └── assets/
│       ├── css/
│       │   ├── theme.css      # Variáveis de cor e tipografia (editar para mudar o visual)
│       │   └── app.css        # Estilos gerais (usa variáveis do theme.css)
│       ├── js/
│       └── images/
│           └── logo.png       # Logo da empresa
├── infra/                     # Infraestrutura de desenvolvimento
│   ├── php/                   # Dockerfile PHP 8.3 + Apache + vhost.conf
│   ├── mysql/                 # Dockerfile MariaDB 11.4
│   ├── docker-compose.yml
│   └── .env.example
└── docs/                      # Documentação do projeto
    ├── adr/                   # Architecture Decision Records
    ├── prd/                   # Product Requirements Documents
    ├── spec/                  # Especificações técnicas
    └── context/               # Este arquivo
```

Ver **SPEC-001** para a estrutura de pastas completa com responsabilidade de cada arquivo.

---

## Identidade Visual

A identidade visual do projeto é gerenciada em dois pontos:

- **Nome da empresa:** constante `APP_NAME` em `src/config/app.php` — usada em todo o HTML automaticamente via `templates/header.php` e `templates/footer.php`.
- **Cores e tipografia:** variáveis CSS em `src/assets/css/theme.css` — alterar esse arquivo muda o visual do site inteiro.
- **Logo:** arquivo `src/assets/images/logo.png` — substituir o arquivo pela logo real sem alterar código.

Ver **SPEC-002** para detalhes completos de frontend e identidade visual.

---

## Estado Atual

**Próxima sprint:** Sprint 3 — Carrinho JS + Confirmar Pedido

| Sprint | Conteúdo | Status |
|--------|----------|--------|
| Sprint 1 | Fundação + Autenticação + Usuários | Implementado ✓ |
| Sprint 2 | Cadastro de Produtos + Vitrine | Implementado ✓ |
| Sprint 3 | Carrinho JS + Confirmar Pedido + Número do Pedido | Próxima |
| Sprint 4 | Painel de Atendimento + Polling | Pendente |

Para detalhes completos de handoff, ver **`docs/context/ESTADO-ATUAL.md`**.

---

## Decisões Arquiteturais

| ADR | Decisão | Status |
|-----|---------|--------|
| ADR-001 | Stack: PHP + MySQL + cPanel | Aceito |
| ADR-002 | PHP puro, sem framework | Aceito |
| ADR-003 | Migrations SQL versionadas + runner `db/migrate.php` | Aceito (atualizado) |

## Especificações Técnicas

| SPEC | Conteúdo | Status |
|------|---------|--------|
| SPEC-001 | Estrutura de pastas completa | Definido |
| SPEC-002 | Frontend, CSS, template base e identidade visual | Definido |
| SPEC-003 | Sprint 2 — Cadastro de Produtos + Vitrine | Implementado ✓ |

---

## Histórico

| Data       | Evento                                                                          |
|------------|---------------------------------------------------------------------------------|
| 2026-05-16 | Início do projeto. Definição do escopo, estrutura e contexto inicial.           |
| 2026-05-16 | Decisão de stack: PHP + MySQL com deploy via cPanel (ADR-001).                  |
| 2026-05-16 | Decisão de PHP puro, sem framework (ADR-002).                                   |
| 2026-05-16 | Infraestrutura local criada: Docker com PHP 8.3-Apache + MariaDB 11-Alpine.     |
| 2026-05-16 | Backlog registrado: integração PIX via Mercado Pago prevista para v2.           |
| 2026-05-17 | PRD-001 (escopo v1) e PRD-002 (Sprint 1) definidos.                             |
| 2026-05-17 | ADR-003: estratégia de migrations SQL versionadas.                              |
| 2026-05-17 | SPEC-001: estrutura de pastas definitiva do projeto.                            |
| 2026-05-17 | SPEC-002: sistema de frontend com theme.css e template base PHP.                |
| 2026-05-17 | Sprint 1 implementada: autenticação, sessão, CRUD de usuários, identidade visual. |
| 2026-05-17 | Logo dos alunos integrada; tema atualizado para verde-sálvia (#7C968F).         |
| 2026-05-17 | PRD-003 criado: escopo da Sprint 2 (Cadastro de Produtos).                      |
| 2026-05-17 | Sprint 2 arquitetada: decisões de upload, armazenamento, vitrine mobile-first.   |
| 2026-05-17 | SPEC-003 escrita com código completo — Sprint 2 pronta para implementação.       |
| 2026-05-17 | Sprint 2 implementada: cadastro de produtos, upload de imagem, vitrine pública.  |
