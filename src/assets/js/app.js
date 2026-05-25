document.addEventListener('alpine:init', () => {

  Alpine.store('carrinho', {

    itens: [],

    // ── Mutações ────────────────────────────────────────────

    adicionar(produto) {
      const existente = this.itens.find(i => i.id === produto.id);
      if (existente) {
        existente.qty += produto.qty;
      } else {
        this.itens.push({
          id:    produto.id,
          nome:  produto.nome,
          preco: parseFloat(produto.preco),
          qty:   produto.qty,
        });
      }
      this._salvar();
    },

    remover(id) {
      this.itens = this.itens.filter(i => i.id !== id);
      this._salvar();
    },

    atualizarQty(id, qty) {
      const item = this.itens.find(i => i.id === id);
      if (!item) return;
      if (qty < 1) {
        this.remover(id);
      } else {
        item.qty = qty;
        this._salvar();
      }
    },

    limpar() {
      this.itens = [];
      this._salvar();
    },

    // ── Getters ─────────────────────────────────────────────

    get count() {
      return this.itens.reduce((sum, i) => sum + i.qty, 0);
    },

    get total() {
      return this.itens.reduce((sum, i) => sum + (i.preco * i.qty), 0);
    },

    formatarTotal() {
      return 'R$ ' + this.total.toFixed(2).replace('.', ',');
    },

    subtotalItem(item) {
      return 'R$ ' + (item.preco * item.qty).toFixed(2).replace('.', ',');
    },

    // ── Submissão ────────────────────────────────────────────

    fazerPedido() {
      if (this.itens.length === 0) return;

      const form  = document.createElement('form');
      form.method = 'POST';
      form.action = '/confirmar';

      const add = (name, value) => {
        const input = document.createElement('input');
        input.type  = 'hidden';
        input.name  = name;
        input.value = value;
        form.appendChild(input);
      };

      add('carrinho',   JSON.stringify(this.itens));
      add('csrf_token', document.querySelector('meta[name="csrf-token"]').content);

      document.body.appendChild(form);
      form.submit();
    },

    // ── Persistência ─────────────────────────────────────────

    _salvar() {
      sessionStorage.setItem('carrinho_pontoarabe', JSON.stringify(this.itens));
    },

    _carregar() {
      try {
        const salvo = sessionStorage.getItem('carrinho_pontoarabe');
        if (salvo) this.itens = JSON.parse(salvo);
      } catch (e) {
        this.itens = [];
      }
    },

  });

  Alpine.store('carrinho')._carregar();

  // ── Store do Painel de Atendimento ───────────────────────
  // Usado somente em src/painel/index.php
  // Nas páginas públicas este store existe mas nunca é inicializado

  Alpine.store('painel', {

    pedidos:         [],
    somente_abertos: true,
    perfil:          '',   // preenchido pelo painel/index.php via x-init

    // ── Destaque por tempo de criação ─────────────────────
    // Retorna true se o pedido foi criado há menos de 40 segundos

    eRecente(criado_em) {
      const criado = new Date(criado_em.replace(' ', 'T'));
      return (Date.now() - criado.getTime()) < 40000;
    },

    // ── Polling ───────────────────────────────────────────

    async carregar() {
      try {
        const url  = '/api/pedidos?somente_abertos=' + (this.somente_abertos ? '1' : '0');
        const resp = await fetch(url);
        if (!resp.ok) return;
        const data = await resp.json();
        this.pedidos = data;
      } catch (_) {
        // Falha de rede — tenta no próximo intervalo
      }
    },

    iniciar() {
      this.carregar();
      setInterval(() => this.carregar(), 10000);
    },

    // ── Ações de status ───────────────────────────────────

    async avancarStatus(id, novo_status) {
      await this._postAcao(id, novo_status);
      await this.carregar();
    },

    async cancelar(id, numero) {
      if (!confirm('Cancelar o Pedido #' + numero + '?\nEsta ação não pode ser desfeita.')) return;
      await this._postAcao(id, 'cancelado');
      await this.carregar();
    },

    async _postAcao(id, novo_status) {
      const fd = new FormData();
      fd.append('pedido_id',   id);
      fd.append('novo_status', novo_status);
      fd.append('csrf_token',  document.querySelector('meta[name="csrf-token"]').content);
      try {
        await fetch('/painel/acao', { method: 'POST', body: fd });
      } catch (_) {
        // Silencia — o próximo poll mostrará o estado real
      }
    },

  });

});
