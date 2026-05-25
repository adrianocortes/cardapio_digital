# PRD-005 — Sprint 4: Painel de Atendimento

- **Status:** Pronto para implementação ✓
- **Versão:** 1.0
- **Data:** 2026-05-17
- **Autor:** Produto + Arquitetura
- **Depende de:** PRD-004 (Sprint 3 — pedidos implementados)
- **Objetivo da entrega:** Atendente consegue ver a fila de pedidos em tempo real, avançar o status e cancelar pedidos pelo celular, sem precisar recarregar a página.

---

## Personas

| Persona | Descrição |
|---------|-----------|
| **Atendente** | Aluno ou responsável operando o evento. Acessa o painel pelo celular, precisa ver novos pedidos rapidamente e atualizar o status enquanto prepara. |
| **Administrador** | Mesmo acesso que o atendente ao painel; também gerencia produtos e usuários. |

---

## Jornada do Atendente

```
Acessa /painel (após login)
    → Vê lista de pedidos abertos, ordem de chegada
    → Toca em um pedido para ver os itens
    → Marca como Pago (cliente pagou)
    → Marca como Em preparo (começou a fazer)
    → Marca como Pronto (chama o cliente pelo número)
    → Marca como Entregue (cliente retirou)
    → Novo pedido chega → borda animada destaca o card
```

---

## Funcionalidades

### F1 — Lista de pedidos com polling

- Listagem mobile-first, ordem crescente por horário de criação (fila — mais antigos primeiro)
- Filtro "Somente abertos" marcado por padrão
- Atualização automática via JavaScript a cada **10 segundos** sem recarregar a página
- Novos pedidos recebem destaque visual (borda animada) por ~3 segundos ao aparecer

### F2 — Detalhes do pedido

- Card resumido: número do pedido, nome do cliente, horário, badge de status, total
- Toque no card expande inline e exibe os itens (nome, quantidade, subtotal)
- Segundo toque recolhe

### F3 — Avançar status (botões explícitos, pode pular etapas)

Fluxo padrão: `Aberto → Pago → Em preparo → Pronto → Entregue`

O atendente pode pular etapas conforme a situação (ex: marcar diretamente como Entregue).

| Status atual | Ações disponíveis |
|---|---|
| Aberto | [Pago] [Em preparo] [Pronto] [Entregue] [Cancelar] |
| Pago | [Em preparo] [Pronto] [Entregue] [Cancelar] |
| Em preparo | [Pronto] [Entregue] [Cancelar] |
| Pronto | [Entregue] [Cancelar] |
| Entregue | — (terminal) |
| Cancelado | — (terminal) |

### F4 — Cancelamento

- Botão "Cancelar" disponível em qualquer status não-terminal
- Pede confirmação simples ("Cancelar o pedido de João?")
- Pedido cancelado some da lista com filtro "somente abertos" ativo

> ⚠️ **Revisado pelo PRD-010:** cancelamento passou a ser exclusivo do **Administrador**. Atendentes veem o botão desabilitado.

### F5 — Filtro de status

- Checkbox "Somente abertos" (aberto + pago + em preparo + pronto) — padrão
- Desmarcado: mostra todos os pedidos, incluindo entregues e cancelados

---

## Regras de Acesso

| Área | Quem acessa |
|------|-------------|
| `/painel` | Administradores e Atendentes (qualquer login) |
| `/api/pedidos` | Idem — requer sessão ativa |
| `/painel/acao` | Idem — requer sessão ativa |

---

## Critérios de Aceite

- [ ] Lista atualiza sem recarregar a página
- [ ] Novo pedido aparece em até 10 segundos com destaque visual
- [ ] Cards exibem resumo e expandem para mostrar itens
- [ ] Todos os botões de status funcionam conforme a tabela acima
- [ ] Pedido entregue/cancelado não pode ter status alterado
- [ ] Cancelamento exige confirmação
- [ ] Filtro alterna entre "somente abertos" e "todos"
- [ ] Painel inacessível sem login (redireciona para `/login`)

---

## Fora do Escopo desta Sprint

| Item | Observação |
|------|------------|
| Som de notificação | Somente visual |
| Histórico/relatórios | Fora do escopo da v1 |
| Cancelamento pelo cliente | Não permitido — somente atendente |
| Motivo do cancelamento | Não registrado na v1 |
| Notificação para o cliente | Presencial pelo número do pedido |

---

## Decisões Arquiteturais Resolvidas

| Tema | Decisão |
|------|---------|
| Polling | `fetch()` JavaScript — não reload (necessário para highlight de novos pedidos) |
| Detecção de novos pedidos | JS compara IDs recebidos com IDs já conhecidos |
| Endpoint de dados | `GET /api/pedidos` retorna JSON |
| Endpoint de ações | `POST /painel/acao` com CSRF |
| Banco | Migration `006_alter_pedidos_status.sql` adiciona `pago` e `cancelado` ao ENUM |

> Especificação completa e código em **SPEC-005**.

---

## Histórico

| Data | Evento |
|------|--------|
| 2026-05-17 | PRD criado com definições de produto e arquitetura finalizadas em sessão |
| 2026-05-17 | SPEC-005 escrito — pronto para implementação |
