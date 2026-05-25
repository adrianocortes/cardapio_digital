# PRD-012 — Menu Responsivo (Mobile)

- **Status:** Pronto para implementação ✓
- **Versão:** 1.0
- **Data:** 2026-05-22
- **Autor:** Produto
- **Depende de:** Estrutura de header existente (`src/templates/header.php`)
- **Objetivo da entrega:** O menu de navegação funciona bem em qualquer tamanho de tela — menu horizontal no desktop, hamburger com Painel sempre visível no mobile.

---

## Problema que esta feature resolve

O menu horizontal do cabeçalho fica escondido ou inacessível em telas pequenas. Atendentes e admins que operam o evento pelo celular precisam navegar com dificuldade. Esta feature resolve isso sem alterar a experiência em desktop.

---

## Comportamento por tamanho de tela

---

### Desktop — sem mudança

O menu horizontal permanece exatamente como está hoje.

---

### Mobile — novo comportamento

O cabeçalho exibe:

```
[ Logo  |  Nome do app ]          [ Painel ]  [ ☰ ]
```

| Elemento | Descrição |
|----------|-----------|
| Logo + Nome | Mantido à esquerda, igual ao desktop |
| **Painel** | Link sempre visível no cabeçalho mobile — sem precisar abrir o menu |
| **☰** (hamburger) | Ícone à direita que abre/fecha o menu com os demais links |

#### O que abre ao tocar no ☰

O menu se expande abaixo do cabeçalho com os links empilhados verticalmente.

**Para Administrador:**
- Usuários
- Produtos
- Relatórios *(quando implementado)*
- Sair

**Para Atendente:**
- Sair

> O Painel não aparece dentro do hamburger — já está visível no cabeçalho.

#### Comportamento do menu aberto

- Tocar em qualquer link fecha o menu e navega para a tela.
- Tocar no ☰ novamente fecha o menu sem navegar.
- Tocar fora do menu fecha o menu.
- Rolar a página fecha o menu.

---

## Usuários não autenticados

Nas páginas públicas (cardápio, confirmar, sucesso) o cabeçalho não exibe menu de navegação — apenas logo e nome. Sem hamburger, sem alteração.

---

## Critérios de Aceite

- [ ] Em desktop, o menu horizontal permanece idêntico ao atual.
- [ ] Em mobile, o menu horizontal é substituído pelo ícone ☰ + link Painel visível.
- [ ] Ao tocar no ☰, os links do perfil aparecem empilhados abaixo do cabeçalho.
- [ ] O link "Painel" não aparece dentro do hamburger (já está no cabeçalho).
- [ ] Tocar em um link fecha o menu e navega.
- [ ] Tocar no ☰ novamente fecha o menu sem navegar.
- [ ] Tocar fora da área do menu fecha o menu.
- [ ] Em telas intermediárias (tablet), o layout se comporta de forma legível — desktop ou mobile, sem quebrar.
- [ ] A transição de abertura/fechamento do menu é suave (animação simples).
- [ ] A feature não afeta páginas públicas (sem menu de navegação nelas).

---

## Fora do Escopo desta Feature

| Item | Observação |
|------|------------|
| Redesign do cabeçalho no desktop | Sem alteração |
| Barra de navegação no rodapé | Não adotado — escolhida a Opção C |
| Notificações ou badges no menu | Backlog futuro |

---

## Questão aberta para Arquitetura

- [x] **Implementação do toggle:** Alpine.js com `x-data="{ menuAberto: false }"` no `<header>`. Consistente com o padrão do projeto; aproveita `@click.outside` e `@scroll.window` sem JS extra.
- [x] **Breakpoint:** `768px` — troca para hamburger em `≤ 768px`.

---

## Decisões Arquiteturais

| Decisão | Escolha | Motivo |
|---------|---------|--------|
| Toggle | Alpine.js `x-data` no `<header>` | Padrão já utilizado no projeto |
| Breakpoint | `768px` | Padrão mobile/tablet amplamente adotado |
| Fechar ao clicar fora | `@click.outside` | Diretiva nativa do Alpine |
| Fechar ao rolar | `@scroll.window` | Diretiva nativa do Alpine |
| "Painel" mobile | Link separado no cabeçalho, classe `site-header__painel-mobile` | Visível sem abrir o hamburger |
| "Painel" desktop | Dentro do `<nav>` como hoje, classe `site-header__painel-desktop` | Sem duplicação visual no desktop |
| Animação | `opacity` + `transform` + `transition` CSS | Funciona sem display:none, transição suave |

---

## Histórico

| Data | Evento |
|------|--------|
| 2026-05-22 | PRD criado (v1.0) |
