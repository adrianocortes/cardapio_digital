# SPEC-006 — Revisar Carrinho

- **Status:** Pronto para implementação
- **Data:** 2026-05-19
- **Depende de:** SPEC-004 (Sprint 3 — store Alpine `carrinho` no `app.js`, sessionStorage)
- **Entregável:** Cliente revisa e ajusta quantidades antes de confirmar o pedido

---

## Decisões Arquiteturais desta Feature

| Tema | Decisão |
|------|---------|
| Implementação da tela | Página PHP `src/carrinho.php`, rota `/carrinho` |
| Fonte dos dados | `$store.carrinho` (Alpine.js, lê do `sessionStorage`) — sem endpoint PHP |
| "Confirmar alterações" | As mutações já auto-salvam no sessionStorage; botão apenas navega para `/` |
| Barra flutuante | Dois botões: [Ver carrinho] (outline) + [Fazer pedido →] (cheio) lado a lado |
| Carrinho vazio na revisão | Mensagem "Carrinho vazio" por 2s com Alpine, depois `window.location = '/'` |
| Acesso direto com carrinho vazio | Exibe página com estado "carrinho vazio" e botão para voltar ao cardápio |
| Alteração de quantidade | Usa `$store.carrinho.atualizarQty(id, novaQty)` já existente |
| Remover item (qty → 0) | Usa `$store.carrinho.remover(id)` já existente |
| Nenhuma mudança no backend | Zero arquivos PHP de lógica novos — apenas template da página |

---

## Pré-requisitos

- SPEC-004 implementado (`app.js` com store `carrinho`, `sessionStorage`, métodos `atualizarQty`, `remover`, `formatarTotal`, `subtotalItem`)
- `src/templates/header.php` já carrega Alpine.js e `app.js`

---

## 1. Estrutura de Arquivos

```
src/
  carrinho.php                    ← CRIAR
  index.php                       ← MODIFICAR (barra flutuante: 2 botões)
  .htaccess                       ← MODIFICAR (nova rota /carrinho)
  assets/
    css/
      app.css                     ← MODIFICAR (estilos da tela de revisão + barra 2 botões)
```

Nenhuma migration de banco necessária — feature 100% frontend.

---

## 2. Modificações em Arquivos Existentes

### 2.1 `src/.htaccess` — Nova rota

Adicionar **antes** da linha `RewriteRule ^confirmar`:

```apache
RewriteRule ^carrinho$    carrinho.php [L]
```

### 2.2 `src/index.php` — Barra flutuante com 2 botões

Localizar o bloco `<!-- Barra flutuante do carrinho -->` e substituir o conteúdo interno:

```html
<!-- Barra flutuante do carrinho -->
<div class="carrinho-bar" x-data x-show="$store.carrinho.count > 0" x-cloak>
  <div class="carrinho-bar__resumo">
    <span class="carrinho-bar__count"
          x-text="$store.carrinho.count + ($store.carrinho.count === 1 ? ' item' : ' itens')">
    </span>
    <span class="carrinho-bar__total" x-text="$store.carrinho.formatarTotal()"></span>
  </div>
  <div class="carrinho-bar__acoes">
    <a href="/carrinho" class="carrinho-bar__btn carrinho-bar__btn--outline">
      Ver carrinho
    </a>
    <button class="carrinho-bar__btn" @click="$store.carrinho.fazerPedido()">
      Fazer pedido →
    </button>
  </div>
</div>
```

### 2.3 `src/assets/css/app.css` — Atualizar barra + estilos da tela de revisão

**Substituir** o bloco `.carrinho-bar__btn` existente e adicionar ao final:

```css
/* ── Barra flutuante — 2 botões (atualização) ─────────────────────────── */

.carrinho-bar__acoes {
  display: flex;
  gap:     var(--spacing-xs);
  flex-shrink: 0;
}

.carrinho-bar__btn {
  background:    rgba(255,255,255,0.2);
  color:         #fff;
  border:        2px solid rgba(255,255,255,0.4);
  padding:       var(--spacing-sm) var(--spacing-md);
  border-radius: var(--border-radius);
  font-size:     var(--font-size-sm);
  font-weight:   var(--font-weight-bold);
  cursor:        pointer;
  white-space:   nowrap;
  text-decoration: none;
  display:       inline-flex;
  align-items:   center;
  transition:    background 0.15s, border-color 0.15s;
  line-height:   1;
}

.carrinho-bar__btn:hover {
  background:   rgba(255,255,255,0.35);
  border-color: rgba(255,255,255,0.6);
}

/* Botão outline (Ver carrinho) — fundo transparente, borda mais discreta */
.carrinho-bar__btn--outline {
  background:   transparent;
  border-color: rgba(255,255,255,0.5);
}

.carrinho-bar__btn--outline:hover {
  background:   rgba(255,255,255,0.15);
}

/* ── Tela de Revisão do Carrinho ──────────────────────────────────────── */

.revisao-wrapper {
  padding-bottom: var(--spacing-xl);
}

/* Lista de itens */
.revisao-lista {
  margin-bottom: var(--spacing-lg);
}

.revisao-item {
  display:         flex;
  align-items:     center;
  gap:             var(--spacing-sm);
  padding:         var(--spacing-md) 0;
  border-bottom:   1px solid var(--color-border);
}

.revisao-item:last-child { border-bottom: none; }

.revisao-item__info {
  flex:           1;
  display:        flex;
  flex-direction: column;
  gap:            2px;
}

.revisao-item__nome {
  font-weight: var(--font-weight-bold);
}

.revisao-item__unitario {
  font-size: var(--font-size-sm);
  color:     var(--color-text-muted);
}

.revisao-item__subtotal {
  font-weight:  var(--font-weight-bold);
  white-space:  nowrap;
  min-width:    4.5rem;
  text-align:   right;
}

/* Controles de quantidade na revisão */
.revisao-qty {
  display:     flex;
  align-items: center;
  gap:         var(--spacing-xs);
}

.revisao-qty__btn {
  width:         32px;
  height:        32px;
  border:        1px solid var(--color-border);
  border-radius: 50%;
  background:    var(--color-bg-card);
  font-size:     18px;
  line-height:   1;
  cursor:        pointer;
  display:       flex;
  align-items:   center;
  justify-content: center;
  color:         var(--color-primary);
  font-weight:   var(--font-weight-bold);
  transition:    background 0.1s;
  flex-shrink:   0;
}

.revisao-qty__btn:hover {
  background: var(--color-accent);
}

/* Botão diminuir quando qty = 1: vira vermelho (próximo clique remove) */
.revisao-qty__btn--remover {
  border-color: #EF4444;
  color:        #EF4444;
}

.revisao-qty__btn--remover:hover {
  background: #FEF2F2;
}

.revisao-qty__valor {
  min-width:   1.5rem;
  text-align:  center;
  font-weight: var(--font-weight-bold);
  font-size:   var(--font-size-lg);
}

/* Rodapé com total */
.revisao-total {
  display:         flex;
  justify-content: space-between;
  align-items:     center;
  padding:         var(--spacing-md) 0;
  border-top:      2px solid var(--color-primary);
  margin-top:      var(--spacing-sm);
  font-size:       var(--font-size-lg);
  font-weight:     var(--font-weight-bold);
  color:           var(--color-primary);
}

/* Ações da tela de revisão */
.revisao-acoes {
  display:   flex;
  gap:       var(--spacing-sm);
  flex-wrap: wrap;
  margin-top: var(--spacing-lg);
}

/* Estado vazio */
.revisao-vazio {
  text-align:  center;
  padding:     var(--spacing-xl) var(--spacing-md);
  color:       var(--color-text-muted);
}

.revisao-vazio__icone {
  font-size:     48px;
  margin-bottom: var(--spacing-md);
}

.revisao-vazio__msg {
  font-size:     var(--font-size-lg);
  margin-bottom: var(--spacing-lg);
}
```

---

## 3. Novo Arquivo: `src/carrinho.php`

```php
<?php

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

sessao_iniciar();

$pageTitle = 'Meu Carrinho';
require_once __DIR__ . '/templates/header.php';
?>

<div
  class="revisao-wrapper"
  x-data="{ redirecionando: false }"
>

  <div class="page-header">
    <h1>Meu Carrinho</h1>
    <a href="/" class="btn btn-secondary btn-sm">← Voltar</a>
  </div>

  <!-- Estado vazio: carrinho vazio ao entrar OU após remover todos os itens -->
  <div
    class="revisao-vazio"
    x-show="$store.carrinho.count === 0"
    x-cloak
  >
    <div class="revisao-vazio__icone">🛒</div>
    <p class="revisao-vazio__msg" x-text="redirecionando ? 'Voltando ao cardápio...' : 'Seu carrinho está vazio.'"></p>
    <a href="/" class="btn btn-primary" x-show="!redirecionando">Ver cardápio</a>
  </div>

  <!-- Lista de itens (visível apenas quando há itens) -->
  <div x-show="$store.carrinho.count > 0" x-cloak>

    <div class="card revisao-lista">
      <template x-for="item in $store.carrinho.itens" :key="item.id">
        <div class="revisao-item">

          <!-- Info do produto -->
          <div class="revisao-item__info">
            <span class="revisao-item__nome"    x-text="item.nome"></span>
            <span class="revisao-item__unitario"
                  x-text="'R$ ' + item.preco.toFixed(2).replace('.', ',') + ' cada'">
            </span>
          </div>

          <!-- Controles de quantidade -->
          <div class="revisao-qty">

            <!-- Botão − : vira vermelho quando qty = 1 (avisa que vai remover) -->
            <button
              class="revisao-qty__btn"
              :class="{ 'revisao-qty__btn--remover': item.qty === 1 }"
              :aria-label="item.qty === 1 ? 'Remover ' + item.nome : 'Diminuir quantidade'"
              @click="
                $store.carrinho.atualizarQty(item.id, item.qty - 1);
                if ($store.carrinho.count === 0) {
                  redirecionando = true;
                  setTimeout(() => window.location.href = '/', 2000);
                }
              "
            >−</button>

            <span class="revisao-qty__valor" x-text="item.qty" aria-live="polite"></span>

            <!-- Botão + -->
            <button
              class="revisao-qty__btn"
              :aria-label="'Aumentar quantidade de ' + item.nome"
              @click="$store.carrinho.atualizarQty(item.id, item.qty + 1)"
            >+</button>

          </div>

          <!-- Subtotal do item -->
          <span
            class="revisao-item__subtotal"
            x-text="$store.carrinho.subtotalItem(item)"
          ></span>

        </div>
      </template>

      <!-- Total geral -->
      <div class="revisao-total">
        <span>Total</span>
        <span x-text="$store.carrinho.formatarTotal()"></span>
      </div>
    </div>

    <!-- Ações -->
    <div class="revisao-acoes">
      <button
        class="btn btn-primary"
        @click="window.location.href = '/'"
      >
        ✓ Confirmar alterações
      </button>

      <button
        class="btn btn-primary"
        @click="$store.carrinho.fazerPedido()"
      >
        Fazer pedido →
      </button>

      <a href="/" class="btn btn-secondary">Cancelar</a>
    </div>

  </div><!-- /x-show -->

</div><!-- /revisao-wrapper -->

<?php require_once __DIR__ . '/templates/footer.php'; ?>
```

---

## 4. Ordem de Implementação

| # | Ação | Arquivo |
|---|------|---------|
| 1 | Adicionar rota `/carrinho` | `src/.htaccess` |
| 2 | Criar tela de revisão | `src/carrinho.php` |
| 3 | Atualizar barra flutuante (2 botões) | `src/index.php` |
| 4 | Adicionar CSS novo | `src/assets/css/app.css` |

**Sem migration. Sem novo endpoint. Sem mudança no `app.js`.**

---

## 5. Verificação de Sintaxe

```bash
php -l /var/www/pontoarabe/src/carrinho.php
```

---

## 6. Fluxo Completo com Alpine.js

```
[index.php] Cliente adiciona item
  → $store.carrinho.adicionar() → sessionStorage atualizado
  → Barra flutuante aparece com 2 botões

[Clique "Ver carrinho"]
  → window.location.href = '/carrinho' (link <a href>)

[carrinho.php carrega]
  → Alpine inicializa → _carregar() lê sessionStorage
  → Se count === 0: exibe estado "Seu carrinho está vazio." com botão "Ver cardápio"
  → Se count > 0: renderiza lista com x-for sobre $store.carrinho.itens

[Cliente ajusta quantidades]
  → atualizarQty(id, novaQty) → store atualizado → sessionStorage atualizado
  → subtotal e total reagem em tempo real (x-text)

[qty chega a 0]
  → remover(id) chamado pelo atualizarQty
  → Se count === 0: vazio_apos_remocao = true → mostra mensagem
  → setTimeout 2000ms → window.location.href = '/'

[Clique "Confirmar alterações"]
  → window.location.href = '/'
  → index.php carrega → Alpine lê sessionStorage → barra mostra estado atualizado

[Clique "Fazer pedido" na revisão]
  → $store.carrinho.fazerPedido() (mesmo comportamento da barra do cardápio)
  → POST para /confirmar → fluxo existente do PRD-004
```

---

## 7. Critérios de Aceite

- [ ] Rota `/carrinho` está acessível e retorna status 200
- [ ] Acessar `/carrinho` com carrinho vazio exibe mensagem "Seu carrinho está vazio." com botão "Ver cardápio"
- [ ] A barra flutuante em `/` exibe dois botões quando há itens no carrinho
- [ ] "Ver carrinho" navega para `/carrinho`
- [ ] "Fazer pedido →" continua funcionando igual ao anterior
- [ ] A tela `/carrinho` exibe todos os itens do carrinho com nome, preço unitário, quantidade e subtotal
- [ ] O total geral é exibido ao final da lista
- [ ] Botão `+` aumenta a quantidade do item em 1
- [ ] Botão `−` diminui a quantidade do item em 1
- [ ] Botão `−` fica vermelho quando `qty === 1` (avisa que o próximo clique remove)
- [ ] Clicar `−` com `qty === 1` remove o item
- [ ] Subtotal e total atualizam em tempo real a cada mudança
- [ ] Ao remover todos os itens: aparece mensagem "Carrinho vazio!" e redireciona para `/` após 2s
- [ ] "Confirmar alterações" retorna ao cardápio com o carrinho atualizado
- [ ] "Fazer pedido" na tela de revisão avança para o fluxo de confirmação normalmente
- [ ] "Cancelar" retorna ao cardápio sem modificar o carrinho (mas as alterações já feitas persistem — comportamento esperado do sessionStorage)

---

## 8. Nota sobre "Cancelar"

O botão "Cancelar" leva de volta ao cardápio, mas **não desfaz** alterações já feitas. Isso é esperado e documentado: como o Alpine store auto-salva no `sessionStorage` a cada mutação, não existe "desfazer" nesta versão. O usuário que quiser restaurar o estado anterior precisará adicionar os itens novamente.

Esta decisão está alinhada com o PRD-006 ("Salvar o carrinho entre sessões — não previsto na v1") e simplifica significativamente a implementação.

---

## Referências

- PRD-006 — Revisar Carrinho
- SPEC-004 — Store Alpine `carrinho` (métodos `atualizarQty`, `remover`, `subtotalItem`, `formatarTotal`)
- PRD-004 — Fluxo de confirmação de pedido (inalterado)
