(function ($) {
    'use strict';
    const cfg = window.agfAdmin;
    if (!cfg) return;
    const feedback = message => { const node = document.getElementById('agf-admin-feedback'); if (node) node.textContent = message; };
    async function request(action, values) {
        const response = await fetch(cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: new URLSearchParams({ action, nonce: cfg.nonce, ...values }) });
        const json = await response.json();
        if (!response.ok || !json.success) throw new Error(json.data?.message || 'Não foi possível salvar. Atualize a página.');
        return json.data;
    }
    function activeTab(key) {
        document.querySelectorAll('.agf-tab').forEach(b => { b.classList.toggle('active', b.dataset.tab === key); b.setAttribute('aria-selected', String(b.dataset.tab === key)); });
        document.querySelectorAll('.agf-settings-panel').forEach(panel => { panel.hidden = panel.dataset.panel !== key; });
        if (location.hash !== '#' + key) history.replaceState(null, '', '#' + key);
    }
    const tabs = Array.from(document.querySelectorAll('.agf-tab'));
    if (tabs.length) { const selected = tabs.find(b => b.dataset.tab === location.hash.slice(1)) || tabs[0]; activeTab(selected.dataset.tab); }
    $('.agf-tabs').on('click', '.agf-tab', function () { activeTab(this.dataset.tab); });
    $('.agf-color-picker').wpColorPicker();

    $(document).on('click', '.agf-select-media', function () {
        const field = this.closest('.agf-media-field');
        const frame = wp.media({ title: 'Escolher imagem', button: { text: 'Usar esta imagem' }, library: { type: 'image' }, multiple: false });
        frame.on('select', function () {
            const attachment = frame.state().get('selection').first().toJSON();
            field.querySelector('input').value = attachment.id;
            const image = document.createElement('img'); image.src = attachment.sizes?.thumbnail?.url || attachment.url; image.alt = '';
            field.querySelector('.agf-media-preview').replaceChildren(image);
        });
        frame.open();
    });
    $(document).on('click', '.agf-remove-media', function () { const field = this.closest('.agf-media-field'); field.querySelector('input').value = '0'; field.querySelector('.agf-media-preview').replaceChildren(); });

    let orderChain = Promise.resolve();
    function saveOrder() {
        const ids = Array.from(document.querySelectorAll('.agf-section-row')).map(row => row.dataset.id).join(',');
        orderChain = orderChain.catch(() => {}).then(async () => { feedback('Salvando ordem…'); const result = await request('agf_reorder_sections', { ids }); feedback(result.message); }).catch(error => feedback(error.message));
    }
    if ($('#agf-sections-order').length) $('#agf-sections-order').sortable({ handle: '.agf-drag-handle', update: saveOrder });
    $(document).on('click', '.agf-move-up,.agf-move-down', function () {
        const row = this.closest('.agf-section-row');
        const sibling = this.classList.contains('agf-move-up') ? row.previousElementSibling : row.nextElementSibling;
        if (!sibling) return;
        if (this.classList.contains('agf-move-up')) sibling.before(row); else sibling.after(row);
        saveOrder();
    });
    $(document).on('click', '.agf-toggle-section', async function () {
        const button = this, row = this.closest('.agf-section-row'); button.disabled = true;
        try { const data = await request('agf_toggle_section', { id: row.dataset.id, enabled: button.dataset.enabled === '1' ? '0' : '1' }); button.dataset.enabled = String(data.enabled); button.setAttribute('aria-pressed', String(!!data.enabled)); button.textContent = data.enabled ? 'Visível' : 'Oculta'; feedback('Visibilidade atualizada.'); }
        catch (error) { feedback(error.message); }
        finally { button.disabled = false; }
    });

    function updateProductIds(picker) { picker.querySelector('.agf-product-ids').value = Array.from(picker.querySelectorAll('.agf-product-chip')).map(chip => chip.dataset.id).join(','); }
    function setupPicker(picker) {
        const input = picker.querySelector('.agf-product-search'), results = picker.querySelector('.agf-product-results'), list = picker.querySelector('.agf-picked-products');
        let timer, controller;
        $(list).sortable({ update: () => updateProductIds(picker) });
        input.addEventListener('input', () => {
            clearTimeout(timer); controller?.abort();
            const q = input.value.trim(); if (q.length < 2) { results.hidden = true; return; }
            timer = setTimeout(async () => {
                controller = new AbortController();
                try {
                    const url = new URL(cfg.ajaxUrl); url.searchParams.set('action', 'agf_product_search'); url.searchParams.set('nonce', cfg.nonce); url.searchParams.set('q', q);
                    const response = await fetch(url, { signal: controller.signal, credentials: 'same-origin' }); const json = await response.json();
                    if (!response.ok || !json.success) throw new Error('Não foi possível buscar produtos.');
                    results.replaceChildren();
                    if (!json.data.products.length) { results.textContent = 'Nenhum produto encontrado.'; }
                    json.data.products.forEach(p => {
                        const button = document.createElement('button'); button.type = 'button'; button.textContent = p.name;
                        button.addEventListener('click', () => {
                            if (!list.querySelector('[data-id="' + p.id + '"]')) {
                                const chip = document.createElement('span'); chip.className = 'agf-product-chip'; chip.dataset.id = p.id;
                                const text = document.createElement('span'); text.textContent = p.name;
                                const remove = document.createElement('button'); remove.type = 'button'; remove.className = 'agf-remove-product'; remove.textContent = '×'; remove.setAttribute('aria-label', 'Remover produto');
                                chip.append(text, remove); list.append(chip); updateProductIds(picker);
                            }
                            input.value = ''; results.hidden = true;
                        }); results.append(button);
                    }); results.hidden = false;
                } catch (error) { if (error.name !== 'AbortError') { results.textContent = error.message; results.hidden = false; } }
            }, 220);
        });
    }
    document.querySelectorAll('.agf-product-picker').forEach(setupPicker);
    $(document).on('click', '.agf-remove-product', function () { const picker = this.closest('.agf-product-picker'); this.closest('.agf-product-chip').remove(); updateProductIds(picker); });
    document.addEventListener('click', event => { document.querySelectorAll('.agf-product-picker').forEach(picker => { if (!picker.contains(event.target)) picker.querySelector('.agf-product-results').hidden = true; }); });

    function showSectionFields() {
        const type = document.getElementById('agf-section-type')?.value;
        if (!type) return;
        document.querySelectorAll('[data-section-types]').forEach(field => { field.hidden = !field.dataset.sectionTypes.split(' ').includes(type); });
    }
    document.getElementById('agf-section-type')?.addEventListener('change', showSectionFields); showSectionFields();
    $('.agf-items-list').sortable({ handle: '.agf-item-handle', update: renumberItems });
    function renumberItems() {
        document.querySelectorAll('.agf-items-list .agf-item-row').forEach((row, index) => {
            row.querySelectorAll('[name]').forEach(field => { field.name = field.name.replace(/agf_section\[items\]\[[^\]]+\]/, 'agf_section[items][' + index + ']'); });
        });
    }
    $(document).on('click', '.agf-add-item', function () {
        const list = this.closest('fieldset').querySelector('.agf-items-list'), template = this.closest('fieldset').querySelector('.agf-item-template');
        const holder = document.createElement('div'); holder.innerHTML = template.innerHTML.replaceAll('__INDEX__', String(Date.now()));
        list.append(holder.firstElementChild); renumberItems();
    });
    $(document).on('click', '.agf-remove-item', function () { this.closest('.agf-item-row').remove(); renumberItems(); });
})(jQuery);
