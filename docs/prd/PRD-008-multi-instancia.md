# PRD-008 — Multi-instância: mesmo produto, identidades separadas

- **Status:** Pronto para implementação ✓
- **Versão:** 1.0
- **Data:** 2026-05-20
- **Autor:** Produto
- **Depende de:** PRD-001 (base do produto)
- **Objetivo:** Permitir que o mesmo produto seja implantado para múltiplos clientes, cada um com sua própria identidade visual, seus próprios dados e sua própria URL — sem duplicar nem bifurcar o código.

---

## Contexto e Problema

O produto hoje serve um único cliente (Ponto Árabe). Existe a necessidade de servir um segundo cliente — e potencialmente mais no futuro — usando o mesmo software, mas com:

- Nome e identidade visual próprios
- Banco de dados próprio (dados completamente isolados)
- URL própria
- Hospedagem em pasta separada no mesmo servidor

Duplicar o código para cada cliente é inviável: qualquer correção ou nova funcionalidade teria que ser replicada manualmente em cada cópia. O objetivo é manter **um único código-fonte** e gerar quantas instâncias forem necessárias a partir dele.

---

## O que muda por instância

Cada instância do produto é independente nas seguintes dimensões:

### Identidade visual

| Elemento | Personalizável por instância |
|----------|------------------------------|
| Nome do estabelecimento | Sim |
| Slogan / tagline | Sim |
| Logo | Sim |
| Cores (primária e derivadas) | Sim |
| Banner da página inicial | Sim |

### Dados

| Elemento | Isolado por instância |
|----------|-----------------------|
| Usuários e senhas | Sim |
| Produtos e cardápio | Sim |
| Pedidos | Sim |
| Banco de dados | Banco separado por instância |

### Infraestrutura

| Elemento | Por instância |
|----------|---------------|
| URL | Sim — URL própria por cliente |
| Pasta no servidor | Sim — pasta separada |
| Configuração de acesso ao banco | Sim |

---

## O que é compartilhado entre todas as instâncias

| Elemento | Compartilhado |
|----------|---------------|
| Código-fonte (PHP, CSS, JS, templates) | Sim — um único repositório |
| Funcionalidades (todas as features) | Sim — todas as instâncias têm o mesmo conjunto de funcionalidades na mesma versão |
| Migrações de banco | Sim — o mesmo script de migration é rodado em cada instância |

> **Princípio central:** funcionalidades são iguais para todos. Identidade é diferente para cada um. Dados são completamente isolados.

---

## Como uma nova instância é configurada

Do ponto de vista de produto, uma nova instância exige definir:

1. **Nome** do estabelecimento
2. **Slogan**
3. **Cor primária** (a partir da qual as demais cores derivam)
4. **Logo** (arquivo de imagem)
5. **Banner** da página inicial (arquivo de imagem)
6. **Credenciais de acesso ao banco** (banco exclusivo da instância)
7. **URL** em que a instância estará acessível

Produto não define *como* essas configurações são armazenadas ou aplicadas — essa é uma decisão arquitetural. O importante é que nenhuma dessas configurações fique dentro do código-fonte (o que criaria dependência entre instâncias).

---

## Restrições de produto

- **Não existe um painel central de gestão de instâncias.** Cada instância é gerenciada de forma independente pelo seu próprio administrador. Não há uma visão consolidada entre clientes.
- **Não há compartilhamento de dados entre instâncias.** Um pedido feito na instância A nunca é visível na instância B.
- **Todas as instâncias rodam a mesma versão do produto.** Não haverá versões customizadas por cliente — quando o produto evolui, todas as instâncias evoluem junto.
- **A implantação de uma nova instância é manual** nesta versão — não há um "painel de criação de instâncias" self-service.

---

## Critérios de Aceite

- [ ] É possível implantar duas instâncias a partir do mesmo código-fonte, em pastas e URLs distintas.
- [ ] Cada instância exibe seu próprio nome, slogan, logo, banner e cores — sem interferência entre elas.
- [ ] Cada instância acessa seu próprio banco de dados — um pedido feito em uma instância não aparece na outra.
- [ ] Uma alteração no código-fonte (bug fix, nova feature) pode ser aplicada a todas as instâncias sem precisar editar arquivos de identidade ou configuração de cada uma.
- [ ] O usuário administrador de uma instância não tem acesso às outras instâncias.
- [ ] As migrations do banco podem ser executadas independentemente em cada instância.

---

## Fora do Escopo

| Item | Observação |
|------|------------|
| Painel central de gestão de múltiplas instâncias | Não previsto |
| Self-service para criação de novas instâncias | Não previsto |
| Planos ou funcionalidades diferentes por cliente | Não previsto — todas as instâncias têm as mesmas features |
| Compartilhamento de produtos ou usuários entre instâncias | Não permitido — dados sempre isolados |
| Faturamento ou cobrança por instância | Fora do escopo do produto |

---

## Questões abertas para Arquitetura

> Esta é a seção mais densa deste PRD — as decisões técnicas aqui têm grande impacto na sustentabilidade do produto ao longo do tempo.

- [ ] **Estratégia de configuração por instância:** como as variáveis de identidade (nome, cores, logo) e de infraestrutura (banco) são injetadas em cada instância? Sugestões a avaliar: arquivo `.env` por instância, arquivo de config PHP separado por instância, variáveis de ambiente do servidor. O arquiteto define a abordagem mais compatível com o ambiente de hospedagem (cPanel/Apache).

- [ ] **Estratégia de deploy:** como uma atualização de código é propagada para todas as instâncias? Cada instância tem sua própria cópia do código ou usam um diretório compartilhado com symlinks? O arquiteto avalia o que é viável no servidor atual.

- [ ] **Gestão de migrations:** como garantir que todas as instâncias rodem a mesma versão do schema de banco quando o produto evoluir? O arquiteto define o processo (script manual, automação no deploy, etc.).

- [ ] **Isolamento de arquivos de upload:** as imagens de produtos de cada instância precisam estar em pastas separadas — como isso é resolvido considerando que o código de upload é compartilhado?

- [ ] **Como a instância "sabe quem ela é":** o código precisa de alguma forma identificar em qual instância está rodando para carregar a configuração correta. O arquiteto define o mecanismo (path, hostname, variável de ambiente, etc.).

---

## Decisões Arquiteturais

| Questão | Decisão |
|---------|---------|
| Estratégia de configuração | `themes/<cliente>/identity.php` define identidade (dev). Deploy gera versão com credenciais no servidor. |
| CSS de cores | `themes/<cliente>/theme.css` com variáveis CSS. Referenciado via `/theme/theme.css` no HTML. |
| Logo e banner | `themes/<cliente>/logo.png`. Em dev via symlink; em produção via rsync direto. |
| Symlink em dev | `src/theme` → `../themes/<cliente>/`. Troca de tema = trocar symlink. |
| Deploy | `deploy.sh` parametrizado: `./deploy.sh pontoarabe`. Lê `instances/<cliente>.sh`. |
| Migrations | Cada instância tem seu banco; `migrate.php` roda independentemente por instância. |
| Isolamento de uploads | Automático — cada instância tem seu próprio `public_html/assets/images/produtos/`. |
| Identidade da instância | Não há detecção em runtime. O `theme/identity.php` já é a identidade. |
| Credenciais em dev | Banco via Docker env vars (`getenv()`). identity.php em dev não contém credenciais. |
| Credenciais em produção | Geradas pelo deploy no servidor em `theme/identity.php` com `chmod 640`. |

## Histórico

| Data | Evento |
|------|--------|
| 2026-05-20 | PRD criado (v1.0) |
| 2026-05-20 | Decisões arquiteturais definidas — SPEC-008 escrito |
