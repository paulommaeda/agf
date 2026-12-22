(function () {
    'use strict';
    const cfg = window.agfStore;
    if (!cfg) return;
    const $ = (s, root = document) => root.querySelector(s);
    const $$ = (s, root = document) => Array.from(root.querySelectorAll(s));
    const escape = value => String(value).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const icon = name => '<svg aria-hidden="true"><use href="#i-' + name + '"/></svg>';
    let favorites = [], toastTimer, searchTimer, searchAbort, goal = 'interior', profile = 'personal', guideAbort, cartBusy = false;
    try {
        const value = JSON.parse(localStorage.getItem('agf-favorites') || '[]');
        favorites = Array.isArray(value) ? value.filter(id => Number.isInteger(id) && id > 0).slice(0, 100) : [];
    } catch (_) { /* O catálogo funciona mesmo sem armazenamento local. */ }

    function toast(message) {
        const node = $('#agf-toast');
        if (!node) return;
        node.textContent = message; node.classList.add('show');
        clearTimeout(toastTimer); toastTimer = setTimeout(() => node.classList.remove('show'), 3800);
    }

    function closeDialogs() { $$('dialog[open]').forEach(d => d.close()); }
    function openDialog(selector) {
        const dialog = $(selector);
        if (!dialog || typeof dialog.showModal !== 'function') return false;
        closeDialogs(); dialog.showModal(); return true;
    }
    function favoritesUrl() {
        const url = new URL(cfg.shopUrl, window.location.href);
        url.searchParams.set('agf_favorites', favorites.join(','));
        return url.toString();
    }
    function paintFavorites() {
        $$('[data-favorite]').forEach(button => {
            const chosen = favorites.includes(Number(button.dataset.favorite));
            button.classList.toggle('chosen', chosen); button.setAttribute('aria-pressed', String(chosen));
            button.setAttribute('aria-label', chosen ? 'Remover produto dos favoritos' : 'Salvar produto nos favoritos');
        });
        $$('[data-favorites]').forEach(link => { link.href = favoritesUrl(); });
    }
    function hideSearch() {
        const results = $('#agf-search-results'); if (results) results.hidden = true;
        const input = $('#agf-search'); if (input) input.setAttribute('aria-expanded', 'false');
    }
    function replaceFragments(fragments) {
        Object.entries(fragments || {}).forEach(([selector, html]) => {
            $$(selector).forEach(node => {
                const template = document.createElement('template'); template.innerHTML = html.trim();
                if (template.content.firstElementChild) node.replaceWith(template.content.firstElementChild.cloneNode(true));
            });
        });
        if (window.jQuery) window.jQuery(document.body).trigger('wc_fragments_refreshed');
    }
    async function cartRequest(action, values) {
        if (cartBusy) return;
        cartBusy = true;
        const mini = $('#agf-mini-cart'); if (mini) mini.classList.add('agf-busy');
        try {
            const body = new URLSearchParams({ action, nonce: cfg.cartNonce, ...values });
            const response = await fetch(cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body });
            const json = await response.json();
            if (!response.ok || !json.success) throw new Error(json.data?.message || 'Não foi possível atualizar o carrinho.');
            replaceFragments(json.data.fragments);
            return json.data;
        } catch (error) { toast(error.message || 'Confira sua conexão e tente novamente.'); return null; }
        finally { cartBusy = false; const current = $('#agf-mini-cart'); if (current) current.classList.remove('agf-busy'); }
    }

    function guideStep(step) {
        const root = $('#agf-guide-content'); if (!root) return;
        if (step === 1) {
            if (guideAbort) guideAbort.abort();
            root.innerHTML = '<p class="guide-step-label">1 de 2 — Seu objetivo</p><h3 class="guide-question">Qual detalhe merece atenção?</h3><div class="guide-options">' + [
                ['lavagem', 'drop', 'Lavar o carro', 'Comece pela lavagem.'],
                ['protecao', 'shield', 'Proteger & dar brilho', 'Pintura e vidros em foco.'],
                ['interior', 'seat', 'Cuidar do interior', 'Limpeza e acabamento interno.'],
                ['pneus', 'wheel', 'Finalizar os pneus', 'Um cuidado específico.']
            ].map(([id, graphic, title, text]) => '<button type="button" class="guide-option" data-guide-goal="' + id + '">' + icon(graphic) + '<span><strong>' + title + '</strong><small>' + text + '</small></span></button>').join('') + '</div>';
        } else if (step === 2) {
            root.innerHTML = '<p class="guide-step-label">2 de 2 — Seu momento</p><h3 class="guide-question">Como você vive esse cuidado?</h3><div class="guide-options"><button type="button" class="guide-option" data-guide-profile="personal">' + icon('home') + '<span><strong>Cuido do meu carro</strong><small>Quero começar ou melhorar meu ritual.</small></span></button><button type="button" class="guide-option" data-guide-profile="professional">' + icon('tool') + '<span><strong>Trabalho com isso</strong><small>Busco produtos para a minha rotina.</small></span></button></div><button type="button" class="guide-back" data-guide-back>Voltar ao objetivo</button>';
        } else { guideResults(); }
    }
    async function guideResults() {
        const root = $('#agf-guide-content'); if (!root) return;
        if (guideAbort) guideAbort.abort(); guideAbort = new AbortController();
        root.innerHTML = '<div class="guide-loading" role="status">Buscando os produtos para seu cuidado…</div>';
        try {
            const url = new URL(cfg.guideUrl, window.location.href); url.searchParams.set('goal', goal); url.searchParams.set('profile', profile);
            const response = await fetch(url, { signal: guideAbort.signal, credentials: 'same-origin' });
            if (!response.ok) throw new Error('Não foi possível carregar a combinação.');
            const data = await response.json();
            if (!data.products.length) {
                root.innerHTML = '<h3 class="guide-question">Vamos escolher juntos?</h3><p class="guide-result-intro">A equipe da AGF ajuda você a encontrar os produtos para esse cuidado.</p>' + (data.contact_url ? '<a class="button primary" target="_blank" rel="noopener" href="' + escape(data.contact_url) + '">Converse com a AGF</a>' : '<a class="button primary" href="' + escape(cfg.shopUrl) + '">Explorar produtos</a>') + '<br><button class="guide-back" type="button" data-guide-back>Escolher outro objetivo</button>';
                return;
            }
            const allSimple = data.products.every(p => p.can_add);
            root.innerHTML = '<p class="guide-step-label">Combinação sugerida — ' + (profile === 'professional' ? 'Para avaliar na sua rotina profissional' : 'Para o seu carro') + '</p><h3 class="guide-question">Um bom próximo passo.</h3><p class="guide-result-intro">' + escape(data.description) + '</p><div class="guide-results-grid">' + data.products.map(p => '<article class="guide-result-item"><img src="' + escape(p.image) + '" alt="' + escape(p.name) + '"><div><h3><a href="' + escape(p.url) + '">' + escape(p.name) + '</a></h3><span>' + p.price_html + '</span>' + (!p.can_add ? '<a class="agf-guide-product-link" href="' + escape(p.url) + '">Confira as opções do produto</a>' : '') + '</div></article>').join('') + '</div><div class="agf-result-total"><strong>' + data.subtotal_html + '<small>Soma dos produtos, antes do frete</small></strong>' + (allSimple ? '<button type="button" class="button primary" data-add-combo>Adicionar combinação</button>' : '<a class="button primary" href="' + escape(cfg.shopUrl) + '">Continuar no catálogo</a>') + '</div><p class="reference-note">Produtos individuais, sujeitos à disponibilidade e às condições de pagamento da loja.</p><button type="button" class="guide-back" data-guide-back>Escolher outro objetivo</button>';
        } catch (error) {
            if (error.name === 'AbortError') return;
            root.innerHTML = '<p>Não foi possível carregar os produtos agora. Explore o catálogo ou fale com a AGF.</p><a class="button primary" href="' + escape(cfg.shopUrl) + '">Explorar produtos</a>';
        }
    }

    document.addEventListener('click', async event => {
        const button = event.target.closest('a,button'); if (!button) return;
        if (button.hasAttribute('data-favorite')) {
            event.preventDefault(); const id = Number(button.dataset.favorite);
            favorites = favorites.includes(id) ? favorites.filter(x => x !== id) : [...favorites, id].slice(-100);
            try { localStorage.setItem('agf-favorites', JSON.stringify(favorites)); } catch (_) { /* Storage is optional. */ }
            paintFavorites(); toast(favorites.includes(id) ? 'Salvo nos seus favoritos.' : 'Removido dos favoritos.'); return;
        }
        if (button.hasAttribute('data-favorites')) { button.href = favoritesUrl(); return; }
        if (button.hasAttribute('data-open-cart')) { if (openDialog('#agf-cart-dialog')) event.preventDefault(); return; }
        if (button.hasAttribute('data-open-menu')) { event.preventDefault(); openDialog('#agf-menu-dialog'); return; }
        if (button.hasAttribute('data-close')) { event.preventDefault(); button.closest('dialog')?.close(); return; }
        if (button.hasAttribute('data-guide')) { event.preventDefault(); if (openDialog('#agf-guide-dialog')) guideStep(1); return; }
        if (button.hasAttribute('data-guide-goal')) { goal = button.dataset.guideGoal; guideStep(2); return; }
        if (button.hasAttribute('data-guide-profile')) { profile = button.dataset.guideProfile; guideStep(3); return; }
        if (button.hasAttribute('data-guide-back')) { guideStep(1); return; }
        if (button.hasAttribute('data-add-combo')) {
            button.disabled = true;
            const data = await cartRequest('agf_add_combo', { goal });
            button.disabled = false;
            if (data) openDialog('#agf-cart-dialog'); return;
        }
        if (button.hasAttribute('data-cart-quantity')) { event.preventDefault(); await cartRequest('agf_cart_quantity', { key: button.dataset.cartQuantity, quantity: button.dataset.value }); return; }
        if (button.hasAttribute('data-home-brand')) {
            const section = button.closest('.products-section');
            $$('[data-home-brand]', section).forEach(b => { b.classList.toggle('active', b === button); b.setAttribute('aria-pressed', String(b === button)); });
            $$('.product-card', section).forEach(card => { card.hidden = !!button.dataset.homeBrand && !(card.dataset.brands || '').split(' ').includes(button.dataset.homeBrand); }); return;
        }
        if (button.hasAttribute('data-open-brands')) {
            const template = $('#agf-brands-content');
            $('#agf-info-title').textContent = 'Grandes marcas. Uma garagem.';
            $('#agf-info-content').replaceChildren(template.content.cloneNode(true)); openDialog('#agf-info-dialog'); return;
        }
        if (button.hasAttribute('data-article')) {
            const template = document.getElementById(button.dataset.article);
            if (template) { $('#agf-info-title').textContent = button.dataset.title || 'Dentro da garagem'; $('#agf-info-content').replaceChildren(template.content.cloneNode(true)); openDialog('#agf-info-dialog'); }
            return;
        }
        if (button.hasAttribute('data-toggle-filters')) {
            const expanded = button.getAttribute('aria-expanded') !== 'true';
            button.setAttribute('aria-expanded', String(expanded)); $('#agf-shop-filters')?.classList.toggle('expanded', expanded); return;
        }
    });

    const searchInput = $('#agf-search');
    if (searchInput) {
        searchInput.addEventListener('input', () => {
            clearTimeout(searchTimer); if (searchAbort) searchAbort.abort();
            const query = searchInput.value.trim(); if (query.length < 2) { hideSearch(); return; }
            searchTimer = setTimeout(async () => {
                searchAbort = new AbortController();
                try {
                    const url = new URL(cfg.searchUrl, window.location.href); url.searchParams.set('q', query);
                    const response = await fetch(url, { signal: searchAbort.signal, credentials: 'same-origin' });
                    if (!response.ok) throw new Error('Search unavailable');
                    const data = await response.json();
                    const node = $('#agf-search-results');
                    node.innerHTML = data.products.length ? data.products.map(p => '<a class="search-item" href="' + escape(p.url) + '"><img src="' + escape(p.image) + '" alt=""><span>' + escape(p.name) + '<strong>' + p.price_html + '</strong></span></a>').join('') : '<div class="search-empty">Nenhum produto encontrado. Tente outra busca.</div>';
                    node.hidden = false; searchInput.setAttribute('aria-expanded', 'true');
                } catch (error) { if (error.name !== 'AbortError') hideSearch(); }
            }, 220);
        });
        searchInput.addEventListener('keydown', event => { if (event.key === 'ArrowDown') { const first = $('#agf-search-results a'); if (first) { event.preventDefault(); first.focus(); } } });
        $('#agf-search-form')?.addEventListener('submit', hideSearch);
    }
    document.addEventListener('click', event => { if (!event.target.closest('.search')) hideSearch(); });
    document.addEventListener('keydown', event => { if (event.key === 'Escape') hideSearch(); });
    $$('dialog').forEach(dialog => dialog.addEventListener('click', event => {
        if (event.target !== dialog) return;
        const r = dialog.getBoundingClientRect();
        if (event.clientX < r.left || event.clientX > r.right || event.clientY < r.top || event.clientY > r.bottom) dialog.close();
    }));
    if (window.jQuery) {
        window.jQuery(document.body).on('added_to_cart', function () { if (cfg.openCart) openDialog('#agf-cart-dialog'); else toast('Produto adicionado ao carrinho.'); });
        window.jQuery(document.body).on('wc_fragments_loaded wc_fragments_refreshed', paintFavorites);
    }
    paintFavorites();
})();
