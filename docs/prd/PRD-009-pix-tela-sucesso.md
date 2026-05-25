# PRD-009 — PIX na Tela de Sucesso

- **Status:** Pronto para implementação ✓
- **Versão:** 1.0
- **Data:** 2026-05-21
- **Autor:** Produto
- **Depende de:** PRD-004 (tela de sucesso existente ✓), PRD-008 (multi-instância)
- **Objetivo da entrega:** Após confirmar o pedido, o cliente vê as instruções de pagamento via PIX diretamente na tela de sucesso — com a chave, botão de copiar e QR code.

---

## Problema que esta feature resolve

Hoje a tela de sucesso exibe o número do pedido, mas não informa como pagar. O cliente precisa perguntar ou procurar alguém para saber a chave PIX. Isso cria atrito e atrasa a operação. Esta feature coloca a informação de pagamento na frente do cliente no momento certo — logo após confirmar o pedido.

---

## Persona

| Persona | Descrição |
|---------|-----------|
| **Cliente** | Acabou de confirmar o pedido no celular. Precisa pagar via PIX antes de retirar. Quer fazer isso sem precisar perguntar nada a ninguém. |

---

## O que aparece na tela de sucesso

A tela já exibe: número do pedido, nome do cliente e valor total. Esta feature adiciona um bloco de pagamento abaixo dessas informações.

### Bloco de pagamento PIX

**Conteúdo do bloco:**

| Elemento | Descrição |
|----------|-----------|
| Instrução | Frase orientando o cliente a pagar via PIX (ex: "Pague com PIX para confirmar seu pedido") |
| Valor | O valor total do pedido, em destaque |
| Chave PIX | A chave da instância, exibida de forma legível |
| Botão "Copiar chave" | Copia a chave PIX para a área de transferência com um clique |
| Descrição sugerida | Texto sugerido para o cliente colocar na descrição da transferência: **"Pedido #N — [nome do cliente]"** — com botão de copiar também |
| QR code | Imagem do QR code para escanear pelo app do banco |

---

## QR Code — Desejável vs. Fallback

### Desejável — QR code dinâmico

Se o arquiteto encontrar uma solução que **não exija integração com banco**, o QR code deve ser gerado dinamicamente no momento em que a tela de sucesso é exibida, incorporando:

- O valor exato do pedido
- A chave PIX da instância
- A descrição: "Pedido #N — [nome do cliente]"

> Isso é o ideal: o cliente escaneia e o app do banco já preenche valor e descrição automaticamente, sem nenhum esforço.

### Fallback — QR code estático

Se o QR code dinâmico não for viável sem dependência de banco ou serviço externo, o sistema exibe um QR code fixo que aponta apenas para a chave PIX (sem valor e sem descrição). Neste caso:

- O valor continua exibido na tela para o cliente digitar manualmente no app
- A descrição sugerida continua exibida com botão de copiar
- A experiência é um pouco mais manual, mas funcional

**A decisão entre dinâmico e estático é do arquiteto.** Produto prefere o dinâmico, mas aceita o estático se a solução for simples e não criar dependências frágeis.

---

## Configuração por instância

Esta feature é parte do contexto multi-instância (PRD-008). Cada instância tem sua própria chave PIX e seu próprio QR code.

### Configuração mínima (obrigatória)

| Item | Descrição |
|------|-----------|
| Chave PIX | A chave da instância (CPF, CNPJ, e-mail, telefone ou chave aleatória) |
| QR code estático | Imagem do QR code gerada externamente, usada como fallback |

### Configuração desejável

Se o arquiteto viabilizar a geração dinâmica de QR code, a única configuração necessária é a chave PIX — o sistema gera o QR code automaticamente a cada pedido. Neste caso, o QR code estático torna-se desnecessário.

### Quem configura

Nesta versão, a chave PIX é **configuração fixa da instância** — definida no momento da implantação, não alterável pelo administrador pelo painel.

**Desejável:** se o arquiteto considerar simples, a chave PIX pode ser cadastrável pelo administrador no painel. Neste caso, o sistema usa a chave cadastrada para gerar o QR code e exibir nos campos. Produto aprova essa abordagem se a implementação for limpa.

---

## Regras de Negócio

- O bloco de PIX é exibido **sempre** na tela de sucesso — não é opcional por pedido.
- Se a instância não tiver chave PIX configurada, o bloco não é exibido (não quebra a tela).
- O botão "Copiar chave" deve dar um feedback visual ao cliente após a cópia (ex: texto muda para "Copiado!").
- O botão de copiar a descrição sugerida tem o mesmo comportamento.
- A descrição sugerida sempre usa o número e o nome do pedido atual — nunca um valor genérico fixo.

---

## Confirmação de pagamento

A confirmação de que o pagamento foi recebido será feita **manualmente por um funcionário** que acompanha os pagamentos recebidos no app do banco.

> Esta validação manual **não está no escopo desta feature** — ela impacta o painel de atendimento e será tratada em PRD separado. O que esta feature entrega é apenas a exibição das informações de pagamento ao cliente.

---

## Critérios de Aceite

- [ ] A tela de sucesso exibe o bloco de PIX abaixo das informações do pedido.
- [ ] O bloco exibe a chave PIX da instância de forma legível.
- [ ] O botão "Copiar chave" copia a chave para a área de transferência.
- [ ] O botão de copiar dá feedback visual após a cópia ("Copiado!").
- [ ] A descrição sugerida exibe o número e o nome do pedido corretos.
- [ ] O botão de copiar a descrição sugerida funciona com o mesmo feedback.
- [ ] O QR code é exibido e pode ser escaneado por um app de banco.
- [ ] Cada instância exibe sua própria chave PIX e seu próprio QR code.
- [ ] Se a instância não tiver chave configurada, o bloco não é exibido e a tela não quebra.

### Critério desejável (QR code dinâmico)

- [ ] O QR code gerado dinamicamente já traz o valor exato do pedido.
- [ ] O QR code gerado já traz a descrição "Pedido #N — [nome]".
- [ ] Ao escanear, o app do banco preenche valor e descrição automaticamente.

---

## Fora do Escopo desta Feature

| Item | Observação |
|------|-----------|
| Confirmação automática de pagamento | PRD futuro — será validação manual por enquanto |
| Integração com API de banco para verificar pagamento recebido | Previsto para v2 |
| Múltiplas formas de pagamento | Somente PIX nesta versão |
| Parcelamento ou desconto | Fora do escopo da v1 |

---

## Questões abertas para Arquitetura

- [ ] **QR code dinâmico sem banco:** existe uma biblioteca ou padrão (ex: EMV/BR Code para PIX) que gere o QR code localmente, em PHP, a partir da chave + valor + descrição, sem chamar nenhuma API externa? Se sim, usar. Se não, usar o QR code estático como fallback.
- [ ] **Chave configurável no painel:** é simples adicionar um campo "Chave PIX" nas configurações da instância e usar esse valor para gerar o QR code dinamicamente? Se sim, produto prefere essa abordagem — elimina o QR code estático e torna a configuração mais flexível.
- [ ] **Formato de exibição do QR code:** tamanho ideal para leitura no celular sem dominar a tela — o arquiteto define.

---

## Decisões Arquiteturais

| Questão | Decisão |
|---------|---------|
| QR code dinâmico | Sim — payload EMV BR Code gerado em PHP puro (CRC16 incluso). Sem API externa, sem Composer. |
| Renderização do QR code | `qrcode.js` via CDN (jsdelivr), inserido apenas em `sucesso.php`. Mesmo padrão do Alpine.js. |
| Chave PIX | Tabela `configuracoes` no banco — editável pelo admin no painel. Sem necessidade de deploy para trocar. |
| Cidade para o EMV | Constante `_PIX_CIDADE` em `themes/<cliente>/identity.php`. Sem acento (restrição do padrão EMV). |
| QR code estático | Desnecessário — o dinâmico cobre todos os critérios de aceite. |
| Fallback sem chave | Bloco PIX oculto — tela de sucesso não quebra. |
| Tamanho do QR code | 240×240px com margem interna de 2 módulos. |

## Histórico

| Data | Evento |
|------|--------|
| 2026-05-21 | PRD criado (v1.0) |
| 2026-05-22 | Decisões arquiteturais definidas — SPEC-009 escrito |
