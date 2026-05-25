# PRD-004 — Sprint 3: Fazer Pedido

- **Status:** Pronto para implementação ✓
- **Versão:** 1.0
- **Data:** 2026-05-17
- **Autor:** Produto
- **Depende de:** PRD-003 (Sprint 2 — implementada ✓)
- **Objetivo da entrega:** O cliente consegue montar um carrinho, informar o nome e confirmar o pedido. Ao final, recebe o número do pedido para acompanhar a retirada.

---

## Problema que esta sprint resolve

O cardápio está no ar e os produtos estão visíveis, mas o cliente não consegue pedir nada. O evento começa sem esse fluxo funcionando — a equipe não recebe pedidos e o sistema não tem utilidade real ainda. Esta sprint fecha o ciclo: do cardápio até o pedido confirmado.

---

## Personas

| Persona | Descrição |
|---------|-----------|
| **Cliente** | Aluno, responsável ou visitante no evento. Acessa o site pelo celular, sem conta, sem cadastro. Quer ver o que tem, montar o pedido e confirmar rapidamente. |
| **Atendente / Admin** | Recebe o pedido no painel (Sprint 4). Esta sprint não altera a experiência deles diretamente, mas é o que alimenta o painel que eles usarão. |

---

## Jornada do Cliente (fluxo esperado)

```
Acessa o site (/)
    → Vê o cardápio com produtos e preços
    → Escolhe a quantidade de cada item que quer
    → Clica em "Adicionar" para incluir no carrinho
    → Vê o resumo do carrinho (itens, quantidades, total)
    → Clica em "Fazer pedido"
    → Informa o nome para retirada
    → Revisa o pedido
    → Confirma
    → Recebe o número do pedido
    → Aguarda ser chamado pelo número
```

---

## Funcionalidades

---

### F1 — Carrinho

O cliente monta o pedido diretamente na página do cardápio, sem sair da tela.

#### Comportamento

- Cada produto exibe um controle de quantidade e um botão de adicionar.
- Ao adicionar um produto, ele entra no carrinho.
- O cliente pode adicionar o mesmo produto mais de uma vez ou ajustar a quantidade antes de adicionar.
- O carrinho exibe a lista de itens adicionados, as quantidades e o valor total do pedido.
- O cliente pode remover um item do carrinho.
- O cliente pode alterar a quantidade de um item já no carrinho.
- O carrinho deve estar sempre visível enquanto o cliente navega no cardápio — ele não deve sumir se o cliente rolar a página.
- Se o carrinho estiver vazio, o botão "Fazer pedido" não está disponível.

#### Regras

- Quantidade mínima por item: 1.
- Não há quantidade máxima definida por produto nesta versão.
- O carrinho existe apenas enquanto a sessão/aba do navegador estiver aberta — não persiste se o cliente fechar o site.

---

### F2 — Confirmação do Pedido

Após montar o carrinho, o cliente informa o nome e confirma.

#### Comportamento

- O cliente clica em "Fazer pedido" (disponível somente com carrinho não vazio).
- Uma etapa de confirmação é exibida com:
  - Resumo dos itens (nome, quantidade, subtotal por item)
  - Valor total do pedido
  - Campo para informar o **nome** (para a equipe chamar na retirada)
- O cliente revisa e clica em "Confirmar pedido".
- O sistema registra o pedido.
- O cliente vê a **tela de sucesso** com:
  - O número do pedido gerado
  - Mensagem orientando a aguardar ser chamado pelo número
  - O valor total pago

#### Regras do nome

- Campo obrigatório.
- Somente o nome — sem telefone, e-mail ou qualquer outro dado pessoal nesta versão.
- Sem validação de unicidade — dois clientes podem informar o mesmo nome; a equipe diferencia pelo número do pedido.

#### Regras do pedido

- Um pedido é composto por um ou mais itens.
- Cada item registra: produto, quantidade e preço unitário no momento da compra.
  - **Importante:** o preço do item no pedido é o preço no momento em que o pedido foi feito — se o admin alterar o preço de um produto depois, pedidos anteriores não são afetados.
- Um pedido nasce sempre com status **Aberto**.
- Após confirmado, o cliente não pode cancelar nem alterar o pedido.
- Cada pedido recebe um número único sequencial para identificação.

---

### F3 — Tela de Sucesso

Após confirmar, o cliente vê uma tela dedicada de confirmação.

#### Comportamento

- Exibe o **número do pedido** em destaque.
- Exibe o nome informado e o valor total.
- Exibe mensagem amigável orientando o cliente a aguardar ser chamado pelo número.
- Oferece a opção de "Fazer novo pedido" — retorna ao cardápio com o carrinho zerado.
- Não há link para acompanhar o status do pedido nesta versão — o acompanhamento é presencial.

---

## Regras de Acesso

| Área | Quem acessa |
|------|-------------|
| Cardápio + Carrinho + Confirmação (`/`) | **Público** — sem login |

---

## Critérios de Aceite

### F1 — Carrinho

- [ ] Cliente adiciona um produto ao carrinho e ele aparece no resumo.
- [ ] Cliente adiciona o mesmo produto duas vezes — a quantidade é somada (não duplica a linha).
- [ ] Cliente altera a quantidade de um item no carrinho.
- [ ] Cliente remove um item do carrinho.
- [ ] Total do carrinho é recalculado corretamente a cada alteração.
- [ ] Botão "Fazer pedido" está desabilitado (ou oculto) quando o carrinho está vazio.
- [ ] O resumo do carrinho permanece visível ao rolar a página do cardápio.
- [ ] Carrinho é zerado após a confirmação do pedido.

### F2 — Confirmação

- [ ] A etapa de confirmação exibe todos os itens com quantidade, preço unitário e subtotal.
- [ ] A etapa de confirmação exibe o total geral do pedido.
- [ ] Campo de nome é obrigatório — sem nome, não é possível confirmar.
- [ ] Ao confirmar, o pedido é registrado no sistema com status "Aberto".
- [ ] O preço registrado no pedido é o preço do produto no momento da confirmação.

### F3 — Tela de Sucesso

- [ ] Tela exibe o número do pedido após a confirmação.
- [ ] Tela exibe o nome informado e o valor total.
- [ ] Cliente consegue iniciar um novo pedido a partir da tela de sucesso.
- [ ] Acessar a tela de sucesso sem ter feito um pedido redireciona para o cardápio.

---

## Fora do Escopo desta Sprint

| Item | Observação |
|------|------------|
| Acompanhamento de status pelo cliente | Não há — é presencial |
| Cancelamento pelo cliente | Não permitido (decisão de produto — PRD-001) |
| Pagamento online | Previsto para v2 |
| Histórico de pedidos do cliente | Sem conta de cliente na v1 |
| Notificações (push, SMS, e-mail) | Fora do escopo da v1 |
| Observações ou personalizações por item | Backlog futuro |

---

## Questões abertas para Arquitetura — RESOLVIDAS ✓

| Questão | Decisão |
|---------|---------|
| Persistência do carrinho | `sessionStorage` via Alpine.js store — sem estado no servidor, perde ao fechar o browser |
| Formato do número do pedido | `id` AUTO_INCREMENT do MariaDB — exibido como `#42` (simples, legível) |
| Reinício por evento | Admin executa `TRUNCATE pedidos; TRUNCATE pedido_itens;` no phpMyAdmin antes do evento |
| Concorrência | Garantida pelo AUTO_INCREMENT nativo do MariaDB — zero colisões |
| Validação servidor | PHP re-valida todos os produtos contra o banco em `confirmar.php` — itens inativos são removidos com aviso |
| Biblioteca JS | Alpine.js v3 via CDN (ver ADR-004) |

> Especificação completa e código em SPEC-004.

---

## Histórico

| Data | Evento |
|------|--------|
| 2026-05-17 | PRD criado (v1.0) |
|| 2026-05-17 | Questões arquiteturais resolvidas; Alpine.js adotado (ADR-004); SPEC-004 escrito |
