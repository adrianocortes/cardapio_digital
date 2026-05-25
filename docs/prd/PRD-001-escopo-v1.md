# PRD-001 — Escopo da Versão 1 (v1)

- **Status:** Em definição
- **Data:** 2026-05-17
- **Autor:** Equipe Ponto Árabe

---

## Visão Geral

A v1 do Ponto Árabe cobre o ciclo completo de pedidos num evento escolar:
o cliente acessa o cardápio, monta o pedido e confirma; a equipe acompanha
e gerencia os pedidos num painel. A gestão de usuários e produtos também está
incluída nesta versão.

---

## Módulos da v1

### 1. Autenticação

| Atributo | Detalhe |
|----------|---------|
| Tela | Login simples (usuário + senha) |
| Proteção | Todas as telas de gestão exigem sessão autenticada |
| Sessão | PHP session nativa |

- Não há cadastro público — usuários são criados por administradores.
- Sem recuperação de senha na v1.

---

### 2. Cadastro de Produtos

| Atributo | Detalhe |
|----------|---------|
| Acesso | Somente administradores |
| Campos | Nome, descrição (opcional), categoria, preço, imagem (opcional), status |
| Categorias | **Comidas** e **Bebidas** (fixas na v1) |
| Status | **Ativo** (disponível) / **Inativo** (esgotado) |

- Produto inativo não aparece no cardápio de pedidos.
- Imagem é opcional; se ausente, exibe placeholder visual no cardápio.
- Operações: listar, criar, editar, ativar/desativar.

---

### 3. Cadastro de Usuários

| Atributo | Detalhe |
|----------|---------|
| Acesso | Somente administradores |
| Campos | Nome, usuário (login), senha, perfil |
| Perfis | **Administrador** (acesso total) / **Atendente** (somente painel de pedidos) |

- Operações: listar, criar, editar, ativar/desativar.

---

### 4. Tela de Pedidos (Painel de Atendimento)

| Atributo | Detalhe |
|----------|---------|
| Acesso | Administradores e atendentes |
| Listagem padrão | Pedidos **abertos**, ordem **crescente** por data de criação (mais antigos primeiro, respeitando a fila) |
| Filtro | Checkbox "Somente abertos" — **marcado por padrão** |
| Campos exibidos | Número do pedido, nome do cliente, itens, valor total, status, horário |
| Status possíveis | **Aberto** → **Em preparo** → **Pronto** → **Entregue** / **Cancelado** |

- Atualização via polling automático a cada **10 segundos**.
- Cada pedido pode ter seu status avançado manualmente pelo atendente.
- Somente atendentes/admins podem **cancelar** um pedido — a qualquer momento, a critério do atendente.
- Cliente **não pode** cancelar após confirmar o pedido.

---

### 5. Tela de Fazer Pedido (Cardápio)

| Atributo | Detalhe |
|----------|---------|
| Acesso | **Público** — endereço padrão da aplicação (`/`) |
| Autenticação | Não requerida |
| Fluxo | Ver cardápio → montar carrinho → informar nome → confirmar pedido |
| Cardápio | Produtos ativos agrupados por categoria (Comidas / Bebidas) |
| Identificação | Cliente informa apenas o **nome** para retirada |
| Confirmação | Exibe número do pedido gerado ao final |

- Sem conta de cliente — identificação apenas por nome.
- Sem pagamento online — pagamento presencial na retirada.

---

## Fluxo Geral

```
[Cliente] Acessa / → Vê cardápio → Monta carrinho → Informa nome → Confirma → Recebe número do pedido
[Atendente] Acessa /painel → Vê pedidos abertos → Avança status → Marca como entregue
[Admin] Acessa /admin → Gerencia produtos / usuários
```

---

## Fora do Escopo da v1

| Item | Observação |
|------|------------|
| Pagamento PIX/Mercado Pago | Previsto para v2 |
| Recuperação de senha | Não necessário no contexto de evento |
| Histórico/relatórios | Não necessário na v1 |
| Notificações push | Não necessário; polling resolve |
| Múltiplos eventos/tenants | Escopo de evento único |

---

## Regra de Acesso (Definida)

- **Somente a tela de fazer pedido (`/`)** é pública — não requer login.
- **Todas as demais telas** exigem sessão autenticada.
- Perfil **Atendente** acessa apenas o painel de pedidos.
- Perfil **Administrador** acessa todas as telas.

---

## Decisões Fechadas

| # | Decisão | Resolução | Data |
|---|---------|-----------|------|
| 1 | Intervalo de polling do painel | **10 segundos** — aceitável para o ritmo de evento escolar | 2026-05-17 |
| 2 | Foto dos produtos no cardápio | **Sim** — campo `imagem` opcional no produto; upload de arquivo pelo admin | 2026-05-17 |
| 3 | Cancelamento de pedido pelo cliente | **Não permitido** — somente atendentes podem cancelar, a critério deles após avaliação | 2026-05-17 |

---

## Histórico

| Data | Evento |
|------|--------|
| 2026-05-17 | Definição inicial do escopo da v1 |
