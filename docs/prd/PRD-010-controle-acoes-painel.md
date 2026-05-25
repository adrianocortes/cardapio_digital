# PRD-010 — Controle de Ações no Painel

- **Status:** Pronto para implementação ✓
- **Versão:** 1.0
- **Data:** 2026-05-22
- **Autor:** Produto
- **Depende de:** PRD-005 (Painel de Atendimento)
- **Objetivo da entrega:** Três ações do painel ganham controle de acesso, confirmação obrigatória e registro de responsável: **Pago**, **Em preparo** e **Cancelar**.

---

## Contexto

O painel já existe com os botões funcionando. Esta feature não cria novos botões — ela adiciona regras sobre **quem pode usar**, **o que acontece antes de executar** e **o que fica registrado depois**.

---

## As três ações e suas novas regras

---

### Ação 1 — Pago

| Atributo | Definição |
|----------|-----------|
| Quem pode executar | **Somente Administrador** |
| Exige confirmação | Sim |
| O que é registrado | Usuário que aprovou o pagamento + horário |

**Comportamento para o atendente:**
O botão "Pago" é visível na tela, mas **desabilitado** para perfil Atendente. O atendente vê que existe a ação, mas não consegue executá-la. Somente o admin clica.

**Onde o registro aparece:**
O nome do administrador que aprovou o pagamento fica visível no detalhe do pedido, junto ao histórico de ações.

---

### Ação 2 — Em preparo

| Atributo | Definição |
|----------|-----------|
| Quem pode executar | Administrador e Atendente |
| Exige confirmação | Não — é uma ação operacional rápida |
| O que é registrado | Usuário que marcou como Em preparo + horário |

**Comportamento na lista de pedidos:**
Quando um pedido está com status **Em preparo**, a lista exibe o nome do usuário responsável logo abaixo do badge de status. Exemplo:

```
[ Em preparo ]
  João Silva
```

Isso permite que a equipe saiba quem está cuidando de cada pedido sem precisar abrir o detalhe.

**Onde o registro aparece:**
- Na lista de pedidos (abaixo do badge "Em preparo")
- No detalhe do pedido, no histórico de ações

---

### Ação 3 — Cancelar

| Atributo | Definição |
|----------|-----------|
| Quem pode executar | **Somente Administrador** |
| Exige confirmação | Sim |
| O que é registrado | Usuário que cancelou + horário |

**Comportamento para o atendente:**
O botão "Cancelar" é visível, mas **desabilitado** para perfil Atendente. Mesma lógica do botão Pago.

**Onde o registro aparece:**
Nome do administrador que cancelou fica visível no detalhe do pedido, no histórico de ações.

> **Atenção — mudança em relação ao PRD-005:** o PRD-005 permitia que atendentes cancelassem pedidos. Esta feature revoga essa permissão. Cancelamento passa a ser exclusivo do Administrador.

---

## Resumo de permissões (visão consolidada do painel)

| Ação | Atendente | Administrador |
|------|-----------|---------------|
| Pago | Vê (desabilitado) | Executa |
| Em preparo | Executa | Executa |
| Pronto | Executa | Executa |
| Entregue | Executa | Executa |
| Cancelar | Vê (desabilitado) | Executa |

---

## Confirmação obrigatória

As ações **Pago** e **Cancelar** exigem confirmação simples antes de executar.

- A mensagem de confirmação deve ser direta e específica para cada ação:
  - Pago: *"Confirmar pagamento do Pedido #N?"*
  - Cancelar: *"Cancelar o Pedido #N? Esta ação não pode ser desfeita."*
- Sem campo de motivo — confirmação simples de sim/não.

---

## O que é registrado e onde aparece

| Ação | Registra | Aparece na lista | Aparece no detalhe |
|------|----------|-----------------|-------------------|
| Pago | Usuário + horário | Não | Sim |
| Em preparo | Usuário + horário | **Sim** — nome abaixo do badge | Sim |
| Cancelar | Usuário + horário | Não | Sim |

---

## Critérios de Aceite

### Controle de acesso

- [ ] Atendente vê o botão "Pago" mas não consegue clicá-lo.
- [ ] Atendente vê o botão "Cancelar" mas não consegue clicá-lo.
- [ ] Admin consegue executar as cinco ações sem restrição.

### Confirmação

- [ ] Clicar em "Pago" exibe confirmação com o número do pedido antes de executar.
- [ ] Clicar em "Cancelar" exibe confirmação com o número do pedido antes de executar.
- [ ] Ao recusar a confirmação, nada é alterado.

### Rastreabilidade

- [ ] Após marcar "Pago", o detalhe do pedido exibe quem aprovou e quando.
- [ ] Após marcar "Em preparo", a lista exibe o nome do usuário abaixo do badge de status.
- [ ] Após marcar "Em preparo", o detalhe do pedido exibe quem marcou e quando.
- [ ] Após cancelar, o detalhe do pedido exibe quem cancelou e quando.
- [ ] Se o usuário que executou a ação for desativado depois, o nome registrado permanece correto no histórico.

---

## Fora do Escopo desta Feature

| Item | Observação |
|------|------------|
| Motivo de cancelamento | Não solicitado — confirmação simples |
| Motivo de recusa de pagamento | Não previsto |
| Notificação ao cliente sobre status do pagamento | Não previsto na v1 |
| Relatório de ações por usuário | Backlog futuro |

---

## Questões abertas para Arquitetura

- [ ] **Armazenamento do responsável por ação:** os campos de usuário (quem pagou, quem preparou, quem cancelou) ficam como colunas na tabela de pedidos ou numa tabela de histórico de ações já existente (se o PRD-005 já criou uma)? O arquiteto avalia a estrutura existente antes de decidir.
- [ ] **Botão desabilitado vs. oculto:** produto definiu que o atendente *vê* o botão desabilitado (para saber que a ação existe, mas não tem permissão). O arquiteto confirma se há implicação de segurança em apenas desabilitar no frontend — pode ser necessário proteger também no backend.

---

## Decisões Arquiteturais

| Questão | Decisão |
|---------|---------|
| Armazenamento do responsável | 6 colunas na tabela `pedidos`: `pago_por`, `pago_em`, `preparado_por`, `preparado_em`, `cancelado_por`, `cancelado_em` |
| Tipo do campo nome | `VARCHAR(100)` com nome do usuário copiado na hora da ação — não ID. Sobrevive a desativações. |
| Controle de acesso | Somente frontend — botão com `:disabled` via Alpine.js verificando `$store.painel.perfil` |
| Perfil no frontend | Injetado via PHP no `x-init` do painel: `$store.painel.perfil = '<?= $perfil ?>'` |
| Confirmação | `confirm()` nativo do browser no `@click` dos botões Pago e Cancelar |

## Histórico

| Data | Evento |
|------|--------|
| 2026-05-22 | PRD criado (v1.0) — inclui revisão da regra de cancelamento do PRD-005 |
| 2026-05-22 | Decisões arquiteturais definidas — SPEC-010 escrito |
