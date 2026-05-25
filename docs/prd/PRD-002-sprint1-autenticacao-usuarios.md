# PRD-002 — Sprint 1: Fundação + Autenticação + Usuários

- **Status:** Implementado ✓
- **Data:** 2026-05-17
- **Implementado em:** 2026-05-17
- **Depende de:** PRD-001 (escopo geral)
- **Entregável:** Sistema funcional com login, sessão, controle de perfil e CRUD de usuários

---

## Objetivo da Sprint

Estabelecer a fundação técnica da aplicação: estrutura de pastas, banco de dados base,
mecanismo de autenticação e gerenciamento de usuários. Ao final desta sprint, é possível
fazer login, acessar áreas protegidas conforme o perfil e gerenciar os usuários do sistema.

---

## Regras de Acesso (contexto geral da aplicação)

| Rota | Acesso |
|------|--------|
| `/` | Público (sem login) |
| Todas as demais | Exige sessão autenticada |
| Painel de pedidos | Administrador + Atendente |
| Cadastro de produtos | Somente Administrador |
| Cadastro de usuários | Somente Administrador |

---

## Funcionalidades da Sprint 1

---

### F1 — Tela de Login

**Descrição:** Formulário simples de autenticação por usuário e senha.

**Comportamento:**

- Campo: usuário (texto) e senha (campo password).
- Ao submeter, valida credenciais contra o banco.
- Credenciais corretas: inicia sessão PHP e redireciona conforme perfil:
  - Administrador → `/admin/usuarios`
  - Atendente → `/painel`
- Credenciais incorretas: exibe mensagem de erro genérica ("Usuário ou senha inválidos") e permanece na tela de login.
- Usuário já autenticado que acessa `/login` é redirecionado para a tela correta do seu perfil.
- Senha armazenada com `password_hash()` (bcrypt), validada com `password_verify()`.

**Tela:**
- URL: `/login`
- Campos: `usuario`, `senha`
- Botão: "Entrar"
- Sem link de "esqueci a senha" (fora do escopo v1)

---

### F2 — Sessão e Logout

**Descrição:** Controle de sessão PHP para manter o usuário autenticado entre requisições.

**Comportamento:**

- Sessão iniciada no login, destruída no logout.
- Toda rota protegida verifica a sessão ativa; caso contrário, redireciona para `/login`.
- Toda rota protegida verifica o perfil do usuário; caso sem permissão, retorna erro 403.
- Logout encerra a sessão e redireciona para `/login`.

**Tela:**
- Botão/link "Sair" acessível em todas as telas autenticadas (ex: cabeçalho).

---

### F3 — Cadastro de Usuários

**Descrição:** CRUD completo de usuários, acessível somente por administradores.

**Campos do usuário:**

| Campo | Tipo | Obrigatório | Regras |
|-------|------|-------------|--------|
| Nome | texto | Sim | Máx. 100 caracteres |
| Usuário (login) | texto | Sim | Único, sem espaços, máx. 50 caracteres |
| Senha | password | Sim (na criação) | Mín. 6 caracteres |
| Perfil | enum | Sim | `administrador` ou `atendente` |
| Status | enum | Sim | `ativo` ou `inativo` |

**Operações:**

- **Listar:** tabela com todos os usuários, exibindo nome, login, perfil e status.
- **Criar:** formulário de novo usuário.
- **Editar:** formulário pré-preenchido; campo de senha opcional (em branco = sem alteração).
- **Ativar/Desativar:** alternar status sem excluir o registro.
- Não é possível desativar ou alterar o perfil do próprio usuário logado (proteção contra auto-bloqueio).
- Exclusão física **não existe** na v1 — apenas desativação.

**Telas:**
- URL listagem: `/admin/usuarios`
- URL criar: `/admin/usuarios/novo`
- URL editar: `/admin/usuarios/editar?id={id}`

---

## Schema do Banco de Dados (esta sprint)

### Tabela `usuarios`

| Coluna | Tipo | Descrição |
|--------|------|-----------|
| `id` | INT UNSIGNED AUTO_INCREMENT PK | Identificador |
| `nome` | VARCHAR(100) NOT NULL | Nome de exibição |
| `usuario` | VARCHAR(50) NOT NULL UNIQUE | Login |
| `senha_hash` | VARCHAR(255) NOT NULL | Hash bcrypt |
| `perfil` | ENUM('administrador','atendente') NOT NULL | Nível de acesso |
| `status` | ENUM('ativo','inativo') NOT NULL DEFAULT 'ativo' | Status |
| `criado_em` | DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP | Data de criação |
| `atualizado_em` | DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP | Última atualização |

> Deve existir ao menos um usuário administrador criado via script de seed para o primeiro acesso.

---

## Estrutura de Pastas Sugerida (para o arquiteto avaliar)

```
src/
├── index.php              # Roteador central (ou redireciona para /pedido)
├── login.php              # F1 — Tela de login
├── logout.php             # F2 — Encerra sessão
├── admin/
│   └── usuarios/
│       ├── index.php      # F3 — Listagem de usuários
│       ├── novo.php       # F3 — Criar usuário
│       └── editar.php     # F3 — Editar usuário
├── includes/
│   ├── db.php             # Conexão PDO (singleton simples)
│   ├── auth.php           # Funções de sessão e verificação de acesso
│   └── helpers.php        # Funções utilitárias (sanitização, redirect, etc.)
└── assets/
    ├── css/
    └── js/
```

---

## Critérios de Aceite

- [x] É possível fazer login com usuário e senha válidos.
- [x] Credenciais inválidas exibem mensagem de erro e não criam sessão.
- [x] Usuário autenticado é redirecionado conforme seu perfil.
- [x] Rota protegida sem sessão redireciona para `/login`.
- [x] Rota de admin acessada por atendente retorna erro 403.
- [x] Admin consegue criar um novo usuário com perfil e status.
- [x] Admin consegue editar um usuário (inclusive trocar senha).
- [x] Admin consegue desativar um usuário.
- [x] Usuário inativo não consegue fazer login.
- [x] Admin não consegue desativar a própria conta.
- [x] Logout encerra a sessão e redireciona para `/login`.
- [x] Senhas armazenadas como hash bcrypt (nunca em texto puro).

---

## Fora do Escopo desta Sprint

- Recuperação de senha
- Log de auditoria de ações
- Demais módulos (produtos, pedidos, cardápio)

---

## Notas de Implementação

- Estrutura real de pastas seguiu a sugestão do PRD com adição de `src/templates/` (layout base) e `src/config/` (constantes globais).
- Proteção CSRF implementada em todos os formulários via `campo_csrf()` / `csrf_verificar()` em `helpers.php`.
- Banco criado via `db/migrate.php` (runner PHP CLI) — ver ADR-003.
- Credenciais padrão do seed: usuário `admin`, senha `admin123`.
- Identidade visual usa cores extraídas da logo oficial dos alunos (verde-sálvia `#7C968F`).

---

## Histórico

| Data | Evento |
|------|--------|
| 2026-05-17 | PRD criado com escopo da Sprint 1 |
| 2026-05-17 | Sprint 1 implementada e funcional |
