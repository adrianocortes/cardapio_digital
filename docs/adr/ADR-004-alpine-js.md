# ADR-004 — Adoção do Alpine.js para Reatividade no Frontend

- **Status:** Aceito
- **Data:** 2026-05-17
- **Autor:** Equipe Ponto Árabe
- **Depende de:** ADR-001 (stack), ADR-002 (PHP puro)

---

## Contexto

A Sprint 3 introduz o carrinho de compras: estado que muda em tempo real (itens, quantidades, total), uma barra flutuante que aparece e some, e controles de quantidade por produto. Implementar tudo isso em JavaScript puro exigiria dezenas de `querySelector`, `addEventListener` e atualizações manuais de DOM — código frágil, difícil de manter e propenso a bugs de sincronização de estado.

A ADR-001 restringia o frontend a "HTML, CSS e JS puro, sem build step". A intenção era evitar Node.js, npm, Webpack e similares — não proibir bibliotecas leves carregadas via CDN.

---

## Decisão

Adotar **Alpine.js v3** via CDN para gerenciar o estado reativo do carrinho de compras no frontend.

```html
<script src="/assets/js/app.js"></script>
<script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3/dist/cdn.min.js"></script>
```

O `app.js` do projeto registra o store do carrinho via `document.addEventListener('alpine:init', ...)` antes do Alpine inicializar.

---

## Por que Alpine.js

### Encaixa perfeitamente nas restrições do projeto

| Restrição (ADR-001) | Alpine.js |
|---|---|
| Sem Node.js / npm | Carregado via CDN — zero instalação |
| Sem build step | Arquivo JS puro, direto no browser |
| Deploy via FTP/cPanel | Nenhum arquivo extra a fazer upload |
| HTML gerado pelo PHP | Alpine lê atributos `x-data`, `@click`, `x-text` diretamente no HTML |

### Resolve o problema com o mínimo de código

O carrinho inteiro (adicionar, remover, atualizar quantidade, calcular total, exibir barra) vira um `Alpine.store` com ~60 linhas de JS. O HTML fica declarativo:

```html
<!-- quantidade reativa por produto — sem JS extra -->
<div x-data="{ qty: 1 }">
  <button @click="qty = Math.max(1, qty - 1)">−</button>
  <span x-text="qty"></span>
  <button @click="qty++">+</button>
  <button @click="$store.carrinho.adicionar({id, nome, preco, qty}); qty = 1">
    + Adicionar
  </button>
</div>

<!-- barra flutuante — reage automaticamente ao store -->
<div x-data x-show="$store.carrinho.count > 0" x-cloak>
  <span x-text="$store.carrinho.count + ' itens'"></span>
  <span x-text="$store.carrinho.formatarTotal()"></span>
</div>
```

### Curva de aprendizado mínima

Qualquer dev que conheça HTML entende o código. Não é necessário conhecer Vue, React ou qualquer framework. A documentação oficial em inglês é excelente e há tradução para vários exemplos.

---

## Alternativas Consideradas e Descartadas

| Alternativa | Motivo de descarte |
|---|---|
| JS puro | Gerenciar estado reativo manualmente gera código frágil e extenso |
| jQuery | Facilita DOM/AJAX mas não resolve estado reativo — ainda precisaria de lógica manual |
| Vue.js CDN | Funciona, mas ~40 KB e mais verboso que Alpine para este escopo |
| Petite-Vue | Alternativa válida e menor (~6 KB), mas Alpine tem comunidade maior e documentação mais rica |
| React CDN | Requer Babel ou sintaxe `createElement` sem JSX — experiência de dev ruim sem build |

---

## Escopo de Uso

O Alpine.js é adotado **apenas para a interação do carrinho** na tela pública do cardápio. As telas administrativas (usuários, produtos) continuam com formulários HTML clássicos sem Alpine — não há necessidade de reatividade nessas telas.

---

## Consequências

- O `<head>` do `header.php` passa a incluir a tag do Alpine.js (via CDN com `defer`)
- O `app.js` passa a conter o store do carrinho registrado via `alpine:init`
- O `index.php` usa diretivas Alpine (`x-data`, `@click`, `x-text`, `x-show`, `x-cloak`)
- A barra flutuante usa `x-cloak` para evitar flash de conteúdo antes do Alpine inicializar — requer a regra CSS `[x-cloak] { display: none !important; }` no `app.css`
- Sem impacto no backend — PHP, banco e rotas não mudam

---

## Referências

- ADR-001 — Escolha da Stack Tecnológica
- ADR-002 — PHP Puro vs Framework
- [Alpine.js — Documentação oficial](https://alpinejs.dev)
- PRD-004 — Sprint 3: Fazer Pedido
