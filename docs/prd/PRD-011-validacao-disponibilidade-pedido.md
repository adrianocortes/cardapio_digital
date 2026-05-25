# PRD-011 — Validação de Disponibilidade ao Fechar Pedido

- **Status:** Pronto para implementação ✓
- **Versão:** 1.0
- **Data:** 2026-05-22
- **Autor:** Produto
- **Depende de:** PRD-004 (fluxo de pedido), PRD-006 (revisar carrinho)
- **Objetivo da entrega:** Antes de criar o pedido no sistema, validar se todos os produtos do carrinho ainda estão disponíveis. Se algum foi desativado, avisar o cliente e removê-lo do carrinho automaticamente.

---

## Problema que esta feature resolve

O cliente pode montar o carrinho com produtos disponíveis, demorar alguns minutos revisando ou aguardando, e nesse intervalo o administrador pode desativar um produto por esgotamento. Sem essa validação, o pedido seria criado com um item que não pode ser preparado — gerando confusão para a equipe e frustração para o cliente.

---

## Persona

| Persona | Descrição |
|---------|-----------|
| **Cliente** | Montou o carrinho, está prestes a confirmar o pedido. Não sabe que um produto foi desativado desde que o adicionou. |

---

## Onde acontece a validação

A verificação ocorre **no momento em que o cliente tenta confirmar o pedido** — após preencher o nome e clicar em "Confirmar pedido". É o último passo antes de o pedido ser gravado no banco e o PIX ser gerado.

> A validação é feita **no servidor** — não no navegador. O cliente não pode burlar a checagem.

---

## Fluxo com produto indisponível

```
Cliente preenche nome → clica "Confirmar pedido"
  → Servidor valida disponibilidade de todos os itens do carrinho
  → Encontra produto(s) indisponível(eis)
  → Exibe tela de aviso
  → Cliente clica "Continuar"
  → Vai para o carrinho com os produtos indisponíveis já zerados/removidos
  → Produtos disponíveis permanecem no carrinho com as quantidades originais
```

---

## Fluxo sem problemas (caminho normal)

```
Cliente preenche nome → clica "Confirmar pedido"
  → Servidor valida disponibilidade de todos os itens
  → Todos disponíveis
  → Pedido criado normalmente → tela de sucesso com PIX
```

---

## Tela de aviso

Quando há produto(s) indisponível(eis), o cliente vê uma tela intermediária — não um popup — com:

- Título claro indicando que há um problema no pedido
- Lista dos produtos que não estão mais disponíveis (pelo nome)
- Explicação breve: "Esses itens acabaram enquanto você finalizava o pedido."
- Botão **"Continuar"** — leva o cliente de volta ao carrinho com os itens removidos

### Cenário especial — todos os produtos indisponíveis

Se **todos** os itens do carrinho forem removidos, o carrinho ficaria vazio. Neste caso:

- A tela de aviso exibe a mesma mensagem, listando todos os itens
- O botão "Continuar" leva direto ao **cardápio**, com o carrinho zerado
- O cliente escolhe novamente do zero

---

## Regras de Negócio

- A validação verifica o **status atual** de cada produto no banco — se `status = 'inativo'`, o produto está indisponível.
- A verificação acontece **a cada tentativa de confirmar** — não é cacheada.
- Produtos removidos do carrinho pela validação **não voltam automaticamente**, mesmo que o admin reative o produto depois. O cliente precisa adicioná-los novamente.
- O pedido **nunca é criado** se houver produtos indisponíveis — a validação bloqueia a criação.
- O nome que o cliente preencheu **é preservado** ao retornar ao carrinho — o cliente não precisa digitar novamente quando voltar a confirmar.

---

## Critérios de Aceite

- [ ] Ao confirmar o pedido, o servidor verifica o status atual de cada produto do carrinho.
- [ ] Se todos os produtos estiverem ativos, o pedido é criado normalmente.
- [ ] Se um ou mais produtos estiverem inativos, o pedido **não é criado**.
- [ ] A tela de aviso lista pelo nome todos os produtos indisponíveis.
- [ ] Ao clicar "Continuar", os produtos indisponíveis são removidos do carrinho.
- [ ] Produtos disponíveis permanecem no carrinho com as quantidades originais.
- [ ] Se restar ao menos um produto, o cliente vai para o carrinho (PRD-006).
- [ ] Se o carrinho ficar completamente vazio, o cliente vai para o **cardápio** com o carrinho zerado.
- [ ] O nome preenchido pelo cliente é preservado ao retornar ao fluxo.
- [ ] A validação não pode ser contornada pelo cliente (executada no servidor).

---

## Fora do Escopo desta Feature

| Item | Observação |
|------|------------|
| Notificar o cliente em tempo real enquanto ainda está no cardápio | Não previsto — validação só ao confirmar |
| Sugerir produtos substitutos | Backlog futuro |
| Controle de quantidade em estoque (além de ativo/inativo) | Não previsto na v1 |
| Reservar produtos ao adicionar ao carrinho | Não previsto na v1 |

---

## Questão aberta para Arquitetura

- [x] **Preservação do nome entre tentativas:** `$_SESSION['nome_cliente']` — consistente com o padrão PHP do projeto. `pedido.php` salva o nome na sessão ao bloquear o pedido; `confirmar.php` lê e limpa na próxima visita, pré-preenchendo o campo.

---

## Decisões Arquiteturais

| Decisão | Escolha | Motivo |
|---------|---------|--------|
| Onde validar | `pedido.php` — antes da transação | Único ponto que não pode ser contornado |
| Comunicar IDs ao Alpine.js | PHP renderiza `json_encode($ids)` como `x-data` | Sem API extra, sem JS extra |
| Remover itens do carrinho | `$store.carrinho.remover(id)` já salva no sessionStorage | Reutiliza lógica existente |
| Preservação do nome | `$_SESSION['nome_cliente']` | Padrão PHP do projeto |
| Destino após "Continuar" | `/carrinho` se items > 0, `/` se vazio | `carrinho.php` é Alpine-only, aceita GET |

---

## Histórico

| Data | Evento |
|------|--------|
| 2026-05-22 | PRD criado (v1.0) |
