# PRD-006 — Revisar Carrinho

- **Status:** Pronto para implementação ✓
- **Versão:** 1.0
- **Data:** 2026-05-19
- **Autor:** Produto
- **Depende de:** PRD-004 (Sprint 3 — Fazer Pedido, implementada ✓)
- **Objetivo da entrega:** O cliente consegue revisar e ajustar os itens do carrinho antes de confirmar o pedido, numa tela dedicada acessada a partir do cardápio.

---

## Problema que esta feature resolve

Atualmente o cliente monta o carrinho diretamente no cardápio e avança para o pedido sem uma etapa de revisão clara. Num evento movimentado, é fácil adicionar um item a mais ou esquecer de algo. Esta feature dá ao cliente um momento de pausa para conferir o que escolheu, ajustar quantidades e só então confirmar — reduzindo erros e pedidos errados que sobrecarregam a equipe.

---

## Persona

| Persona | Descrição |
|---------|-----------|
| **Cliente** | Está no evento, provavelmente com o celular. Montou o carrinho no cardápio e quer conferir antes de confirmar. |

---

## Jornada

```
Cardápio
  → Cliente adiciona itens ao carrinho
  → Clica em "Ver carrinho"
  → Tela de Revisão do Carrinho
      → Confere os itens e quantidades
      → Ajusta se necessário (aumenta, diminui ou remove)
      → Clica em "Confirmar alterações"
  → Volta para o Cardápio (com o carrinho atualizado)
  → Quando pronto, clica em "Fazer pedido"
  → Segue para o passo do nome e confirmação (fluxo existente)
```

---

## Funcionalidades

---

### F1 — Acesso à Revisão

Na tela do cardápio, o cliente tem dois botões de ação visíveis juntos:

| Botão | Ação |
|-------|------|
| **Ver carrinho** | Abre a tela de revisão do carrinho |
| **Fazer pedido** | Avança diretamente para o passo do nome (fluxo existente) |

- Os dois botões ficam no mesmo local da tela, lado a lado.
- Ambos estão disponíveis apenas quando o carrinho não está vazio.
- Com o carrinho vazio, nenhum dos dois é acessível.

---

### F2 — Tela de Revisão do Carrinho

Uma tela dedicada que exibe apenas os itens que o cliente adicionou ao carrinho.

#### O que é exibido por item

| Campo | Descrição |
|-------|-----------|
| Nome do produto | Nome exibido igual ao cardápio |
| Quantidade | Quantidade atual no carrinho, editável |
| Preço unitário | Preço do produto |
| Subtotal | Preço unitário × quantidade |

- Ao final da lista: **valor total do carrinho** (soma de todos os subtotais).
- Apenas os itens que o cliente adicionou aparecem — não é uma releitura do cardápio completo.

#### Edição de quantidades

- Cada item tem controles para aumentar e diminuir a quantidade.
- A quantidade mínima é **0** — chegar a 0 remove o item do carrinho.
- Não há quantidade máxima definida.
- O subtotal de cada item e o total geral são atualizados em tempo real conforme o cliente ajusta.

#### Se o carrinho ficar vazio

- Caso o cliente remova todos os itens (todos chegam a 0), a tela exibe uma mensagem de carrinho vazio e redireciona automaticamente para o cardápio.
- Não é possível confirmar alterações com o carrinho vazio.

#### Ação principal

- Botão **"Confirmar alterações"** ao final da tela.
- Ao confirmar, o carrinho é atualizado com as novas quantidades e o cliente retorna à tela do cardápio.
- De volta ao cardápio, o cliente vê o carrinho refletindo as alterações feitas.

---

## Regras de Negócio

- O botão "Ver carrinho" e o botão "Fazer pedido" são ações **distintas** e **coexistem** na tela do cardápio — o cliente escolhe conscientemente qual caminho tomar.
- A tela de revisão não substitui o fluxo de confirmação do pedido — ela é uma etapa opcional de ajuste antes de avançar.
- Nenhum pedido é criado a partir da tela de revisão. A criação do pedido continua acontecendo apenas no passo de confirmação com o nome (fluxo existente do PRD-004).

---

## Critérios de Aceite

- [ ] O botão "Ver carrinho" aparece no cardápio junto ao "Fazer pedido" quando há itens no carrinho.
- [ ] Com o carrinho vazio, nenhum dos dois botões está acessível.
- [ ] A tela de revisão exibe somente os itens adicionados pelo cliente.
- [ ] Cada item exibe nome, quantidade, preço unitário e subtotal.
- [ ] O total geral do carrinho é exibido ao final da lista.
- [ ] O cliente consegue aumentar a quantidade de um item na revisão.
- [ ] O cliente consegue diminuir a quantidade de um item na revisão.
- [ ] Ao chegar a 0, o item é removido do carrinho.
- [ ] O subtotal por item e o total geral atualizam em tempo real conforme as alterações.
- [ ] Ao remover todos os itens, a tela exibe mensagem de carrinho vazio e volta ao cardápio.
- [ ] O botão "Confirmar alterações" salva as alterações e retorna ao cardápio.
- [ ] De volta ao cardápio, o carrinho reflete exatamente as alterações feitas na revisão.
- [ ] O fluxo "Fazer pedido" (nome + confirmação) permanece inalterado.

---

## Decisões Arquiteturais Resolvidas

| Tema | Decisão |
|------|---------|
| Implementação | Página PHP `src/carrinho.php`, rota `/carrinho` |
| Dados | Alpine.js lê `sessionStorage` — sem endpoint PHP |
| "Confirmar alterações" | Navega para `/`; store já auto-salva em cada mutação |
| Barra flutuante | [Ver carrinho] (outline) + [Fazer pedido →] (cheio) lado a lado |
| Carrinho vazio na revisão | Mensagem por 2s, depois redireciona para `/` |
| Acesso direto com carrinho vazio | Exibe página com estado "carrinho vazio" e botão "Ver cardápio" |

> Especificação completa e código em **SPEC-006**.

---

## Fora do Escopo desta Feature

| Item | Observação |
|------|------------|
| Observações ou personalizações por item | Backlog futuro |
| Salvar o carrinho entre sessões | Não previsto na v1 |
| Sugestões de produtos relacionados | Não previsto na v1 |
| Alteração de itens após confirmação do pedido | Não permitido (decisão PRD-001) |

---

## Histórico

| Data | Evento |
|------|--------|
| 2026-05-19 | PRD criado (v1.0) |
|| 2026-05-19 | Decisões arquiteturais definidas; SPEC-006 escrito — pronto para implementar |
