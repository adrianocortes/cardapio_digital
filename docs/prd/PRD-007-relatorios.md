# PRD-007 — Relatórios

- **Status:** Pronto para implementação ✓
- **Versão:** 1.0
- **Data:** 2026-05-19
- **Autor:** Produto
- **Depende de:** PRD-004 (pedidos implementados ✓)
- **Objetivo da entrega:** O administrador consegue consultar os resultados do evento por dois ângulos — resumo por item do cardápio e detalhe por pedido — com filtro de período e exportação em CSV.

---

## Problema que esta feature resolve

Ao final (ou durante) um evento, o administrador precisa saber o que foi vendido, quanto entrou e quantos pedidos foram feitos ou cancelados. Hoje não existe nenhuma forma de consultar esses dados. Esta feature entrega uma visão operacional simples e exportável.

---

## Persona

| Persona | Descrição |
|---------|-----------|
| **Administrador** | Único perfil com acesso aos relatórios. Consulta durante ou após o evento para acompanhar os resultados. |

---

## Estrutura Geral

A área de relatórios oferece **duas visualizações** dentro do mesmo espaço. O administrador escolhe qual visão quer usar.

Ambas compartilham o mesmo **filtro de período**: data inicial e data final. O filtro é aplicado antes de exibir qualquer dado.

---

## Filtro de Período

- Campos: **Data inicial** e **Data final**.
- Obrigatório informar as duas datas para aplicar o filtro.
- O filtro considera o horário do pedido dentro do intervalo selecionado.
- Ao acessar a página pela primeira vez, os campos podem estar em branco ou pré-preenchidos com a data atual — decisão do arquiteto.

---

## Visão 1 — Resumo por Item do Cardápio

Responde à pergunta: **"O que foi vendido e quanto rendeu cada item?"**

### Conteúdo da tabela

| Coluna | Descrição |
|--------|-----------|
| Produto | Nome do item do cardápio |
| Categoria | Comidas ou Bebidas |
| Qtd. vendida | Total de unidades vendidas no período (somente pedidos não cancelados) |
| Valor total | Receita gerada pelo item no período (somente pedidos não cancelados) |

- Ordenação: **alfabética** pelo nome do produto.
- Somente produtos que tiveram ao menos uma unidade vendida no período aparecem na tabela.
- Itens de pedidos **cancelados não entram** nos números — cancelado não é venda.

### Rodapé de totais

| Total | Descrição |
|-------|-----------|
| Total de itens vendidos | Soma de todas as unidades vendidas no período |
| Total de pedidos | Quantidade de pedidos não cancelados no período |
| Valor total | Soma de toda a receita do período |

### Exportação

- Botão **"Baixar CSV"** exporta os dados da tabela exatamente como exibidos na tela, com o mesmo filtro de período aplicado.
- O CSV inclui as colunas da tabela e uma linha de totais ao final.

---

## Visão 2 — Detalhe por Pedido

Responde à pergunta: **"O que aconteceu em cada pedido do evento?"**

### Conteúdo

- Cada pedido é exibido como um bloco agrupado contendo:
  - Número do pedido
  - Nome do cliente
  - Horário do pedido
  - Status final (Entregue ou Cancelado)
  - Lista de itens: nome do produto, quantidade e subtotal por item
  - Valor total do pedido

- Ordenação: **cronológica** — do pedido mais antigo para o mais recente.
- **Pedidos cancelados aparecem** na listagem, identificados pelo seu status.

### Rodapé de totais

| Total | Descrição |
|-------|-----------|
| Total de itens vendidos | Unidades vendidas em pedidos não cancelados |
| Total de pedidos realizados | Todos os pedidos do período (cancelados incluídos) |
| Total de pedidos cancelados | Pedidos com status Cancelado no período |
| Valor total | Receita de pedidos não cancelados |

### Exportação

- Botão **"Baixar CSV"** exporta os dados no mesmo formato: um bloco por pedido com seus itens, e linha de totais ao final.
- O CSV inclui o mesmo filtro de período aplicado na tela.

---

## Regras de Negócio

- Acesso restrito a **Administrador** — atendentes não veem relatórios.
- Pedidos cancelados **não contam** para receita nem para itens vendidos em nenhuma das duas visões.
- Pedidos cancelados **aparecem** na Visão 2 como linha identificada, e são contabilizados no campo "Total de pedidos cancelados".
- O preço de cada item nos relatórios é o **preço registrado no momento do pedido** — não o preço atual do produto.
- O CSV gerado reflete **exatamente** os dados visíveis na tela com o filtro aplicado — sem dados adicionais ocultos.

---

## Critérios de Aceite

### Filtro

- [ ] Admin informa data inicial e data final e o relatório exibe somente pedidos do período.
- [ ] Sem período informado, nenhum dado é exibido (ou o sistema solicita o preenchimento).

### Visão 1 — Resumo por Item

- [ ] Tabela exibe os produtos com qtd. vendida e valor total, ordenados alfabeticamente.
- [ ] Somente produtos com vendas no período aparecem.
- [ ] Itens de pedidos cancelados não entram nos números.
- [ ] Rodapé exibe: total de itens, total de pedidos e valor total.
- [ ] Botão "Baixar CSV" gera o arquivo com os dados exibidos e linha de totais.

### Visão 2 — Detalhe por Pedido

- [ ] Pedidos exibidos em ordem cronológica.
- [ ] Cada pedido mostra número, nome, horário, status, itens e total.
- [ ] Pedidos cancelados aparecem identificados na listagem.
- [ ] Rodapé exibe: total de itens vendidos, total de pedidos, total cancelados e valor total.
- [ ] Pedidos cancelados não somam no valor total nem nos itens vendidos.
- [ ] Botão "Baixar CSV" gera o arquivo com os dados exibidos e linha de totais.

---

## Fora do Escopo desta Feature

| Item | Observação |
|------|------------|
| Gráficos ou visualizações visuais | Backlog futuro |
| Relatório por atendente | Backlog futuro |
| Exportação em outros formatos (PDF, Excel) | Backlog futuro |
| Envio do relatório por e-mail | Backlog futuro |
| Relatório em tempo real com atualização automática | Não necessário — é uma consulta manual |
| Histórico de relatórios gerados | Não necessário na v1 |

---

## Questões Arquiteturais — Resolvidas ✓

| Questão | Decisão |
|---------|---------|
| Navegação entre visões | Páginas separadas: `/admin/relatorios/resumo` e `/admin/relatorios/detalhe` |
| Filtro inicial | Pré-preenchido com a data de hoje — admin vê os pedidos do dia imediatamente |
| CSV | Mesmo arquivo PHP com `?exportar=1` — zero arquivo extra |
| Performance | Sem paginação — volume de evento escolar não justifica |
| Produto deletado | LEFT JOIN + `COALESCE(categoria, 'N/A')` — dado histórico preservado |
| Formato CSV Visão 2 | Uma linha por item, pedido repetido — mais útil em planilhas |

> Especificação completa e código em **SPEC-007**.

---

## Histórico

| Data | Evento |
|------|--------|
| 2026-05-19 | PRD criado (v1.0) |
|| 2026-05-20 | Decisões arquiteturais definidas; SPEC-007 escrito — pronto para implementar |
