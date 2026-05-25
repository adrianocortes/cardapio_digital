# SPEC-012 — Menu Responsivo (Mobile)

- **Status:** Pronto para implementação
- **PRD de referência:** PRD-012-menu-mobile.md
- **Depende de:** `src/templates/header.php` (existente)
- **Migrations:** Nenhuma

---

## Visão Geral

O cabeçalho ganha comportamento responsivo. Em desktop (≥ 769px), o menu permanece idêntico ao atual. Em mobile (≤ 768px), o menu é substituído por um ícone hamburger ☰ com o link "Painel" sempre visível ao lado. O toggle é implementado com Alpine.js (já presente no projeto).

> **Compatibilidade multi-instância:** os dois arquivos modificados (`header.php` e `app.css`) são compartilhados entre Ponto Árabe e Divino Strogonoff. A alteração automaticamente aplica a identidade visual de cada tema (cores via variáveis CSS) sem nenhuma mudança nos arquivos de tema.

---

## Decisões arquiteturais

| Questão | Decisão |
|---------|---------|
| Toggle | Alpine.js `x-data` no `<header>` — consistente com o padrão existente |
| Breakpoint | `768px` — troca para hamburger em ≤ 768px |
| "Painel" no mobile | Sempre visível no cabeçalho, **fora** do hamburger |
| "Painel" no desktop | Dentro do `<nav>` como hoje |
| Fechar ao clicar fora | `@click.outside="menuAberto = false"` |
| Fechar ao rolar | `@scroll.window="menuAberto = false"` |
| Animação | `opacity` + `transform: translateY` com `transition` CSS |

---

## Arquivos a modificar

| Arquivo | Ação |
|---------|------|
| `src/templates/header.php` | Modificar — adicionar Alpine toggle, hamburger, link Painel mobile |
| `src/assets/css/app.css` | Modificar — adicionar estilos responsivos do cabeçalho |

---

## 1. `src/templates/header.php` — Substituição completa do `<header>`

Substituir o bloco `<header>...</header>` pelo código abaixo. O restante do arquivo (`<head>`, `<body>`, `<main>`) permanece intacto.

```php
<header
  class="site-header"
  x-data="{ menuAberto: false }"
  @click.outside="menuAberto = false"
  @scroll.window="menuAberto = false"
>
  <a href="/" class="site-header__brand">
    <img src="/theme/logo.png" alt="<?= s(APP_NAME) ?>" class="site-header__logo">
    <span class="site-header__name"><?= s(APP_NAME) ?></span>
  </a>

  <?php if ($usuario): ?>

  {{-- Link Painel: sempre visível no mobile, oculto no desktop (aparece no nav) --}}
  <a href="/painel" class="site-header__painel-mobile">Painel</a>

  {{-- Botão hamburger: visível apenas no mobile --}}
  <button
    class="site-header__hamburger"
    @click="menuAberto = !menuAberto"
    :aria-expanded="menuAberto.toString()"
    aria-label="Abrir menu de navegação"
  >
    <span x-text="menuAberto ? '✕' : '☰'"></span>
  </button>

  {{-- Nav: horizontal no desktop | dropdown no mobile --}}
  <nav
    class="site-header__nav"
    :class="{ 'site-header__nav--aberto': menuAberto }"
  >
    <?php if ($usuario['perfil'] === 'administrador'): ?>
      <a href="/admin/usuarios"      @click="menuAberto = false">Usuários</a>
      <a href="/admin/produtos"      @click="menuAberto = false">Produtos</a>
      <a href="/admin/relatorios"    @click="menuAberto = false">Relatórios</a>
      <a href="/admin/configuracoes" @click="menuAberto = false">Configurações</a>
    <?php endif; ?>
    <a href="/painel" class="site-header__painel-desktop" @click="menuAberto = false">Painel</a>
    <a href="/logout" class="btn-logout"                  @click="menuAberto = false">Sair</a>
  </nav>

  <?php endif; ?>
</header>
```

> **Atenção:** os comentários `{{-- ... --}}` são apenas para leitura do SPEC. Remova-os ou use `<?php /* ... */ ?>` no arquivo final.

### Estrutura visual resultante

**Desktop (≥ 769px)**
```
[ Logo  Nome da empresa ]                   [ Usuários ][ Produtos ][ ... ][ Painel ][ Sair ]
```

**Mobile (≤ 768px) — fechado**
```
[ Logo  Nome da empresa ]          [ Painel ]  [ ☰ ]
```

**Mobile (≤ 768px) — aberto**
```
[ Logo  Nome da empresa ]          [ Painel ]  [ ✕ ]
┌──────────────────────────────────────────────────┐
│  Usuários                                        │
│  Produtos                                        │
│  Relatórios                                      │
│  Configurações                                   │
│  Sair                                            │
└──────────────────────────────────────────────────┘
```

---

## 2. `src/assets/css/app.css` — Estilos responsivos

### 2a. Adicionar `position: relative` ao `.site-header`

Localizar o bloco atual de `.site-header` e adicionar `position: relative`:

```css
.site-header {
  background:      var(--color-primary);
  color:           #fff;
  padding:         var(--spacing-sm) var(--spacing-md);
  display:         flex;
  align-items:     center;
  justify-content: space-between;
  gap:             var(--spacing-md);
  position:        relative;   /* ← adicionar */
}
```

### 2b. Adicionar estilos mobile ao final do arquivo

```css
/* ── Menu responsivo (mobile) ──────────────────────────────── */

/* Link Painel visível apenas no mobile — escondido no desktop */
.site-header__painel-mobile {
  display: none;
}

/* Botão hamburger — escondido no desktop */
.site-header__hamburger {
  display:     none;
  background:  none;
  border:      none;
  color:       #fff;
  font-size:   1.4rem;
  cursor:      pointer;
  padding:     var(--spacing-xs) var(--spacing-sm);
  line-height: 1;
  border-radius: var(--border-radius-sm);
  transition:  background 0.15s ease;
}
.site-header__hamburger:hover {
  background: rgba(255, 255, 255, 0.15);
}

@media (max-width: 768px) {

  /* Painel visível no cabeçalho mobile */
  .site-header__painel-mobile {
    display:     block;
    color:       #fff;
    font-weight: var(--font-weight-bold);
    white-space: nowrap;
    margin-left: auto; /* empurra para a direita, antes do hamburger */
    margin-right: var(--spacing-sm);
  }
  .site-header__painel-mobile:hover {
    text-decoration: underline;
  }

  /* Hamburger visível no mobile */
  .site-header__hamburger {
    display: block;
  }

  /* Painel dentro do nav: oculto no mobile (já aparece no cabeçalho) */
  .site-header__painel-desktop {
    display: none;
  }

  /* Nav vira dropdown absoluto */
  .site-header__nav {
    position:   absolute;
    top:        100%;
    left:       0;
    right:      0;
    background: var(--color-primary);
    flex-direction: column;
    padding:    var(--spacing-sm) var(--spacing-md) var(--spacing-md);
    gap:        0;
    z-index:    200;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);

    /* Estado fechado */
    opacity:         0;
    pointer-events:  none;
    transform:       translateY(-6px);
    transition:      opacity 0.2s ease, transform 0.2s ease;
  }

  /* Estado aberto */
  .site-header__nav--aberto {
    opacity:        1;
    pointer-events: auto;
    transform:      translateY(0);
  }

  /* Links do dropdown */
  .site-header__nav a {
    display:       block;
    color:         #fff;
    padding:       var(--spacing-sm) 0;
    border-bottom: 1px solid rgba(255, 255, 255, 0.15);
    font-size:     var(--font-size-base);
  }
  .site-header__nav a:last-child {
    border-bottom: none;
  }
  .site-header__nav a:hover {
    text-decoration: underline;
  }

  /* btn-logout no mobile: sem estilo especial, só texto */
  .site-header__nav .btn-logout {
    background: none;
    border:     none;
    padding:    var(--spacing-sm) 0;
    color:      #fff;
  }
}
```

---

## Comportamento completo

| Ação | Resultado |
|------|-----------|
| Tocar `☰` (fechado) | Abre o dropdown, ícone vira `✕` |
| Tocar `✕` (aberto) | Fecha o dropdown, ícone vira `☰` |
| Tocar em qualquer link do dropdown | Fecha o menu e navega |
| Tocar fora do `<header>` | Fecha o menu |
| Rolar a página | Fecha o menu |
| Redimensionar para desktop (≥ 769px) | Nav exibido normalmente, hamburger oculto |

---

## Critérios de aceite verificáveis

- [ ] Em desktop (≥ 769px), o menu horizontal permanece idêntico ao atual.
- [ ] Em mobile (≤ 768px), o `<nav>` fica oculto por padrão.
- [ ] O link "Painel" é visível no cabeçalho mobile sem abrir o hamburger.
- [ ] Ao tocar `☰`, o dropdown aparece com animação suave.
- [ ] O link "Painel" **não** aparece dentro do dropdown mobile.
- [ ] Tocar em um link fecha o dropdown e navega.
- [ ] Tocar fora do `<header>` fecha o dropdown.
- [ ] Rolar a página fecha o dropdown.
- [ ] A feature não adiciona nenhum elemento visível nas páginas públicas (sem usuário autenticado).
- [ ] As cores do dropdown usam `var(--color-primary)` — visual correto nos dois temas.

---

## Notas para o dev

- **Não alterar** `themes/pontoarabe/`, `themes/divino-strogonoff/`, nem arquivos de `instances/`. Esta feature usa exclusivamente `var(--color-primary)` do tema ativo — nenhuma cor fixa.
- O `x-data` está no `<header>`, fora do `<main>`. Alpine.js com `defer` processa o DOM completo após DOMContentLoaded — funciona corretamente.
- O `@click.outside` do Alpine detecta cliques **fora do elemento com `x-data`**, que é o `<header>`. Qualquer clique no `<main>` fecha o menu automaticamente.
- O `margin-left: auto` no `.site-header__painel-mobile` funciona porque o `<header>` é `display: flex`. Ele empurra o link Painel e o hamburger para a direita, mantendo a marca à esquerda.
