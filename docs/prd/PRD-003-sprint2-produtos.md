# PRD-003 — Sprint 2: Cadastro de Produtos e Vitrine do Cardápio

- **Status:** Pronto para implementação ✓
- **Versão:** 1.1
- **Data:** 2026-05-17
- **Autor:** Produto
- **Depende de:** PRD-002 (Sprint 1 — implementada ✓)
- **Objetivo da entrega:** Administradores conseguem cadastrar e gerenciar o cardápio. O cardápio é visível publicamente como vitrine (sem carrinho ainda).

---

## Problema que esta sprint resolve

Hoje o sistema não tem produtos cadastrados. O cliente que acessa o site não vê nada útil, e o administrador não tem onde gerenciar o que será vendido no evento. Essa sprint cria o fundamento do negócio: o cardápio.

---

## Personas

| Persona | Descrição |
|---------|-----------|
| **Administrador** | Responsável por montar e manter o cardápio antes e durante o evento. Acessa a área administrativa. |
| **Cliente** | Aluno, responsável ou visitante que acessa o site para ver o que está sendo vendido. Não tem login. |

---

## Funcionalidades

---

### F1 — Gestão de Produtos (Administrador)

O administrador precisa montar o cardápio cadastrando os itens que serão vendidos no evento.

#### Dados de um produto

| Campo | Obrigatório | Regra de negócio |
|-------|-------------|-----------------|
| **Nome** | Sim | Identifica o produto no cardápio e nas listagens internas. |
| **Categoria** | Sim | Agrupa o produto no cardápio. Nesta versão: **Comidas** ou **Bebidas**. |
| **Preço** | Sim | Valor em reais. Deve ser maior que zero. |
| **Descrição** | Não | Texto complementar exibido no cardápio abaixo do nome. |
| **Imagem** | Não | Foto do produto exibida no cardápio. Se não informada, exibe um visual genérico no lugar. |
| **Status** | Sim | **Ativo** ou **Inativo**. Padrão ao criar: Ativo. |

#### Operações disponíveis

**Listar produtos**
- Administrador vê todos os produtos cadastrados (ativos e inativos).
- Visualiza: imagem (miniatura), nome, categoria, preço e status.
- A partir da listagem, pode acessar edição ou alternar o status de qualquer produto.

**Criar produto**
- Formulário com os campos descritos acima.
- Imagem é opcional — o admin pode cadastrar o produto sem foto e adicionar depois.

**Editar produto**
- Todos os campos são editáveis.
- Se o produto já tem imagem, o admin pode substituí-la ou removê-la.

**Ativar / Desativar produto**
- Alterna o status sem apagar o registro.
- Produto **Inativo** não aparece no cardápio público — útil para itens esgotados.
- Não existe exclusão de produto nesta versão.

#### Regras da imagem

- Somente imagens são aceitas (não documentos, vídeos, etc.).
- Existe um tamanho máximo por arquivo — o arquiteto define o limite técnico compatível com o servidor.
- Se o arquivo enviado não for válido, o sistema exibe mensagem de erro e não salva o produto.

---

### F2 — Vitrine do Cardápio (Cliente)

O cliente acessa a página principal do site e vê os produtos disponíveis para compra.

#### Comportamento esperado

- Exibe somente produtos com status **Ativo**.
- Produtos são agrupados por categoria: primeiro **Comidas**, depois **Bebidas**.
- Dentro de cada categoria, produtos exibidos em ordem alfabética pelo nome.
- Para cada produto: imagem (ou visual genérico), nome, descrição (se houver) e preço.
- Preço exibido em formato brasileiro (ex: **R$ 5,00**).
- Produto sem descrição não exibe espaço em branco — omite o campo.
- Se não houver nenhum produto ativo cadastrado, exibe mensagem amigável (ex: "Em breve nosso cardápio!").
- **Não requer login.** Qualquer pessoa com o link acessa.

#### O que esta tela NÃO faz ainda

- Não tem carrinho.
- Não aceita pedido.
- É uma vitrine de consulta — a interação de compra vem na Sprint 3.

---

## Regras de Acesso

| Área | Quem acessa |
|------|-------------|
| Gestão de produtos | Somente **Administrador** |
| Vitrine do cardápio (`/`) | **Público** — sem login |

---

## Critérios de Aceite

### F1 — Gestão de Produtos

- [ ] Admin consegue criar um produto informando nome, categoria e preço.
- [ ] Admin consegue criar um produto com imagem.
- [ ] Admin consegue criar um produto sem imagem — vitrine exibe visual genérico no lugar.
- [ ] Admin consegue editar qualquer campo de um produto existente.
- [ ] Admin consegue substituir a imagem de um produto.
- [ ] Admin consegue remover a imagem de um produto (produto volta a exibir o visual genérico).
- [ ] Admin consegue desativar um produto — ele desaparece da vitrine imediatamente.
- [ ] Admin consegue reativar um produto desativado — ele volta a aparecer na vitrine.
- [ ] Envio de arquivo inválido exibe mensagem de erro clara e não salva nada.
- [ ] Listagem exibe todos os produtos (ativos e inativos) com miniatura, nome, categoria, preço e status.

### F2 — Vitrine do Cardápio

- [ ] Página acessível sem login.
- [ ] Exibe apenas produtos ativos.
- [ ] Produtos agrupados por categoria (Comidas / Bebidas).
- [ ] Cada produto exibe imagem (ou placeholder), nome, descrição (se houver) e preço formatado.
- [ ] Produto sem descrição não deixa espaço vazio.
- [ ] Se não há produtos ativos, exibe mensagem amigável.
- [ ] Vitrine é atualizada em tempo real com o status definido pelo admin (produto desativado some sem necessidade de ação do cliente).

---

## Fora do Escopo desta Sprint

| Item | Observação |
|------|------------|
| Carrinho de compras | Sprint 3 |
| Confirmação de pedido | Sprint 3 |
| Ordenação manual pelo admin | Backlog futuro |
| Redimensionamento automático de imagem | Backlog futuro |
| Múltiplas imagens por produto | Backlog futuro |
| Categorias customizáveis pelo admin | Backlog futuro (fixas na v1) |

---

## Questões abertas para Arquitetura

> O produto define o **quê**. O arquiteto define o **como**. Os itens abaixo são perguntas que produto levanta para o arquiteto responder antes ou durante a implementação.

- [ ] **Limite de tamanho de imagem:** qual o limite viável dado o servidor/ambiente? Produto sugere algo razoável para foto de prato (ex: entre 1 MB e 5 MB), mas a decisão final é técnica.
- [ ] **Armazenamento de imagem:** onde e como os arquivos são guardados? (filesystem, banco, CDN — decisão técnica.)
- [ ] **Formato de exibição da imagem:** produto espera que a imagem apareça em proporção consistente nos cards do cardápio — o arquiteto define a abordagem (CSS, crop, etc.).
- [ ] **Atualização da vitrine:** a vitrine precisa de algum mecanismo de cache ou a leitura direta do banco a cada acesso é suficiente para o volume esperado de um evento escolar?

---

## Histórico

| Data | Evento |
|------|--------|
| 2026-05-17 | PRD criado (v1.0) |
| 2026-05-17 | v1.1 — imagem adicionada ao escopo; seções técnicas movidas para responsabilidade do arquiteto |
| 2026-05-17 | Arquitetura definida: filesystem local, MIME validation, upload helper, vitrine lista vertical mobile-first com controles de carrinho UI-ready |
| 2026-05-17 | SPEC-003 escrita com código completo — pronto para implementação |
