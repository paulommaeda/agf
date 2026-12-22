<?php
namespace AGF;

defined('ABSPATH') || exit;

final class Admin
{
    public static function boot(): void
    {
        add_action('admin_menu', [self::class, 'menu']);
        add_action('admin_init', static function () { register_setting('agf_settings_group', 'agf_settings', ['type' => 'array', 'sanitize_callback' => [Settings::class, 'sanitize'], 'default' => Settings::defaults()]); });
        add_action('admin_enqueue_scripts', [self::class, 'assets']);
        add_action('add_meta_boxes_agf_section', static function () { add_meta_box('agf-section-editor', 'Conteúdo e comportamento da seção', [self::class, 'editor'], 'agf_section', 'normal', 'high'); });
        add_action('save_post_agf_section', [self::class, 'save_section']);
        add_action('admin_notices', [self::class, 'notices']);
        add_action('wp_ajax_agf_reorder_sections', [self::class, 'reorder']);
        add_action('wp_ajax_agf_toggle_section', [self::class, 'toggle']);
        add_action('wp_ajax_agf_product_search', [self::class, 'product_search']);
        add_action('admin_post_agf_export', [self::class, 'export']);
        add_action('admin_post_agf_import', [self::class, 'import']);
        add_action('admin_post_agf_sync_theme', [self::class, 'sync_theme']);
        add_filter('plugin_action_links_' . plugin_basename(AGF_FILE), static function ($links) { array_unshift($links, '<a href="' . esc_url(admin_url('admin.php?page=agf-settings')) . '">Configurações</a>'); return $links; });
    }

    public static function menu(): void
    {
        add_menu_page('AGF Garage', 'AGF', 'manage_options', 'agf', [self::class, 'dashboard'], 'dashicons-store', 56);
        add_submenu_page('agf', 'Visão geral', 'Visão geral', 'manage_options', 'agf', [self::class, 'dashboard']);
        add_submenu_page('agf', 'Configurações da loja', 'Configurações', 'manage_options', 'agf-settings', [self::class, 'settings']);
        add_submenu_page('agf', 'Ferramentas', 'Ferramentas', 'manage_options', 'agf-tools', [self::class, 'tools']);
    }

    public static function assets(): void
    {
        $screen = get_current_screen();
        if (!$screen || (!str_contains($screen->id, 'agf') && $screen->post_type !== 'agf_section')) { return; }
        wp_enqueue_media();
        wp_enqueue_style('wp-color-picker');
        wp_enqueue_style('agf-admin', AGF_URL . 'assets/css/admin.css', [], AGF_VERSION);
        wp_enqueue_script('agf-admin', AGF_URL . 'assets/js/admin.js', ['jquery', 'jquery-ui-sortable', 'wp-color-picker'], AGF_VERSION, true);
        wp_localize_script('agf-admin', 'agfAdmin', ['ajaxUrl' => admin_url('admin-ajax.php'), 'nonce' => wp_create_nonce('agf_admin')]);
    }

    private static function allowed(): void
    {
        if (!current_user_can('manage_options')) { wp_die('Você não tem permissão para gerenciar o AGF.', '', ['response' => 403]); }
    }

    private static function ajax_allowed(): void
    {
        if (!current_user_can('manage_options') || !check_ajax_referer('agf_admin', 'nonce', false)) { wp_send_json_error(['message' => 'Permissão inválida. Atualize a página.'], 403); }
    }

    public static function notices(): void
    {
        if (!current_user_can('manage_options')) { return; }
        $error = get_option('agf_theme_error');
        if ($error) { echo '<div class="notice notice-error"><p><strong>AGF:</strong> ' . esc_html($error) . ' <a href="' . esc_url(admin_url('admin.php?page=agf-tools')) . '">Ver ferramentas</a></p></div>'; }
        if (!Products::available()) { echo '<div class="notice notice-warning"><p><strong>AGF:</strong> ative o WooCommerce para usar produtos, carrinho, pagamentos e pedidos. O tema e suas configurações já podem ser preparados.</p></div>'; }
    }

    private static function header(string $title, string $description = ''): void
    {
        echo '<div class="agf-admin-header"><div><span class="agf-admin-kicker">AGF GARAGE</span><h1>' . esc_html($title) . '</h1>' . ($description ? '<p>' . esc_html($description) . '</p>' : '') . '</div><span class="agf-admin-version">v' . esc_html(AGF_VERSION) . '</span></div>';
    }

    public static function dashboard(): void
    {
        self::allowed();
        echo '<div class="wrap agf-admin">';
        self::header('Sua garagem, do seu jeito.', 'Organize a página inicial e controle a identidade da loja.');
        echo '<div class="agf-status-grid">';
        foreach ([['Plugin AGF', AGF_VERSION], ['Tema AGF', wp_get_theme('agf')->exists() ? (get_stylesheet() === 'agf' ? 'Instalado e ativo' : 'Instalado') : 'Aguardando instalação'], ['WooCommerce', Products::available() ? 'Ativo' : 'Ative para vender'], ['Atualizações', Settings::get('automatic_updates') ? 'Automáticas' : 'Manuais']] as [$label, $value]) {
            echo '<div class="agf-status-card"><span>' . esc_html($label) . '</span><strong>' . esc_html($value) . '</strong></div>';
        }
        echo '</div><div class="agf-admin-actions"><a class="button button-primary" href="' . esc_url(admin_url('post-new.php?post_type=agf_section')) . '">Adicionar seção</a><a class="button" href="' . esc_url(admin_url('admin.php?page=agf-settings')) . '">Configurar identidade e loja</a><a class="button" href="' . esc_url(home_url('/')) . '" target="_blank" rel="noopener">Ver site</a></div>';
        echo '<h2>Seções da página inicial</h2><p>Arraste pela alça ou use os botões para alterar a ordem. As alterações de ordem são salvas automaticamente.</p><div id="agf-sections-order" class="agf-section-list">';
        foreach (Sections::all(false) as $entry) {
            $post = $entry['post']; $s = $entry['config'];
            echo '<article class="agf-section-row" data-id="' . (int) $post->ID . '"><span class="agf-drag-handle dashicons dashicons-menu" aria-hidden="true"></span><div class="agf-section-label"><a href="' . esc_url(get_edit_post_link($post->ID)) . '"><strong>' . esc_html($post->post_title) . '</strong></a><span>' . esc_html(Sections::types()[$s['type']] ?? $s['type']) . ($s['type'] === 'products' ? ' — ' . esc_html($s['source'] === 'curated' ? count($s['product_ids']) . ' produtos escolhidos' : 'seleção automática') : '') . '</span></div><div class="agf-section-controls"><button type="button" class="button agf-move-up" aria-label="Mover seção para cima">Subir</button><button type="button" class="button agf-move-down" aria-label="Mover seção para baixo">Descer</button><button type="button" class="button agf-toggle-section" data-enabled="' . (int) $s['enabled'] . '" aria-pressed="' . ($s['enabled'] ? 'true' : 'false') . '">' . ($s['enabled'] ? 'Visível' : 'Oculta') . '</button><a class="button" href="' . esc_url(get_edit_post_link($post->ID)) . '">Configurar</a></div></article>';
        }
        echo '</div><div id="agf-admin-feedback" role="status" aria-live="polite"></div></div>';
    }

    public static function settings(): void
    {
        self::allowed();
        $settings = Settings::all();
        echo '<div class="wrap agf-admin">';
        self::header('Configurações da loja', 'Identidade, contato, navegação, catálogo e atualização do AGF.');
        settings_errors();
        echo '<form action="options.php" method="post">';
        settings_fields('agf_settings_group');
        echo '<nav class="agf-tabs" aria-label="Grupos de configurações">';
        foreach (Settings::fields() as $key => $group) { echo '<button type="button" class="agf-tab" data-tab="' . esc_attr($key) . '">' . esc_html($group['label']) . '</button>'; }
        echo '</nav>';
        foreach (Settings::fields() as $key => $group) {
            echo '<section class="agf-settings-panel" data-panel="' . esc_attr($key) . '"><h2>' . esc_html($group['label']) . '</h2><table class="form-table" role="presentation">';
            foreach ($group['fields'] as $name => $field) {
                echo '<tr><th scope="row"><label for="agf-' . esc_attr($name) . '">' . esc_html($field[0]) . '</label></th><td>';
                self::field('agf_settings[' . $name . ']', $name, $field[1], $settings[$name]);
                if ($name === 'price_caption') { echo '<p class="description">Use somente condições que sejam aplicadas pelo gateway ou pela configuração de pagamento do WooCommerce. O AGF exibe o preço real do produto, sem calcular descontos fictícios.</p>'; }
                if ($name === 'brand_taxonomy') { echo '<p class="description">Deixe vazio para detectar as marcas nativas do WooCommerce. Exemplos de taxonomias já existentes: product_brand, pa_marca.</p>'; }
                if ($name === 'automatic_updates') { echo '<p class="description">As versões vêm das releases do GitHub. A instalação automática usa as rotinas e permissões de atualização do WordPress. O tema incluído acompanha a versão do plugin.</p>'; }
                if (str_starts_with($name, 'guide_') && $field[1] === 'products') { echo '<p class="description">A ordem escolhida é preservada. Sem uma seleção manual, o AGF procura uma categoria correspondente ao objetivo.</p>'; }
                echo '</td></tr>';
            }
            echo '</table></section>';
        }
        submit_button('Salvar configurações');
        echo '</form></div>';
    }

    private static function field(string $name, string $id, string $type, $value): void
    {
        $html_id = 'agf-' . $id;
        if ($type === 'checkbox') {
            echo '<input type="hidden" name="' . esc_attr($name) . '" value="0"><label><input type="checkbox" id="' . esc_attr($html_id) . '" name="' . esc_attr($name) . '" value="1" ' . checked((bool) $value, true, false) . '> Habilitado</label>';
        } elseif ($type === 'textarea') {
            echo '<textarea class="large-text" rows="3" id="' . esc_attr($html_id) . '" name="' . esc_attr($name) . '">' . esc_textarea((string) $value) . '</textarea>';
        } elseif ($type === 'media') {
            echo '<div class="agf-media-field"><input type="hidden" id="' . esc_attr($html_id) . '" name="' . esc_attr($name) . '" value="' . absint($value) . '"><div class="agf-media-preview">';
            if ($value) { echo wp_kses_post(wp_get_attachment_image((int) $value, 'thumbnail')); }
            echo '</div><button type="button" class="button agf-select-media">Escolher imagem</button> <button type="button" class="button-link agf-remove-media">Remover</button></div>';
        } elseif ($type === 'products') {
            self::product_picker($name, Settings::ids($value));
        } elseif ($type === 'number') {
            echo '<input type="number" class="small-text" id="' . esc_attr($html_id) . '" name="' . esc_attr($name) . '" min="1" max="24" value="' . absint($value) . '">';
        } elseif (in_array($type, ['width', 'quantity'], true)) {
            echo '<input type="number" class="small-text" id="' . esc_attr($html_id) . '" name="' . esc_attr($name) . '" min="' . ($type === 'width' ? '960' : '4') . '" max="' . ($type === 'width' ? '1600' : '48') . '" value="' . esc_attr($value) . '">';
        } else {
            $input_type = in_array($type, ['url', 'email'], true) ? $type : 'text';
            echo '<input type="' . esc_attr($input_type) . '" class="' . ($type === 'color' ? 'agf-color-picker' : 'regular-text') . '" id="' . esc_attr($html_id) . '" name="' . esc_attr($name) . '" value="' . esc_attr((string) $value) . '">';
        }
    }

    private static function product_picker(string $name, array $ids): void
    {
        echo '<div class="agf-product-picker"><input type="hidden" class="agf-product-ids" name="' . esc_attr($name) . '" value="' . esc_attr(implode(',', $ids)) . '"><div class="agf-picked-products">';
        foreach ($ids as $id) { $title = get_the_title($id) ?: 'Produto #' . $id; echo '<span class="agf-product-chip" data-id="' . (int) $id . '"><span>' . esc_html($title) . ' (#' . (int) $id . ')</span><button type="button" class="agf-remove-product" aria-label="Remover produto">×</button></span>'; }
        echo '</div><input type="search" class="agf-product-search regular-text" placeholder="Digite o nome ou SKU do produto" aria-label="Buscar produtos para esta seleção" autocomplete="off"><div class="agf-product-results" hidden></div><p class="description">Selecione produtos já cadastrados no WooCommerce. Arraste os itens selecionados para definir a ordem.</p></div>';
    }

    public static function editor($post): void
    {
        $s = Sections::config($post->ID);
        wp_nonce_field('agf_save_section', 'agf_section_nonce');
        echo '<div class="agf-section-editor"><div class="agf-editor-grid">';
        self::section_input('type', 'Tipo de seção', $s['type'], 'select', Sections::types());
        self::section_input('enabled', 'Seção visível na home', $s['enabled'], 'checkbox');
        self::section_input('kicker', 'Chamada superior', $s['kicker']);
        self::section_input('title', 'Título na loja', $s['title'], 'textarea');
        self::section_input('accent', 'Trecho em destaque', $s['accent']);
        self::section_input('description', 'Descrição', $s['description'], 'textarea');
        self::section_input('signature', 'Texto de apoio inferior', $s['signature']);
        self::section_input('visual_kicker', 'Chamada sobre a imagem do kit', $s['visual_kicker']);
        self::section_input('visual_caption', 'Legenda sobre a imagem do kit', $s['visual_caption']);
        self::section_input('tone', 'Cor de fundo da vitrine ou banner', $s['tone'], 'select', ['light' => 'Claro', 'dark' => 'Escuro', 'blue' => 'Azul']);
        echo '</div><fieldset class="agf-fieldset" data-section-types="hero kit about banner"><legend>Botões</legend><div class="agf-editor-grid">';
        foreach (['primary' => 'Principal', 'secondary' => 'Secundário'] as $key => $label) {
            self::section_input($key . '_label', 'Texto do botão ' . strtolower($label), $s[$key . '_label']);
            self::section_input($key . '_action', 'Ação do botão ' . strtolower($label), $s[$key . '_action'], 'select', ['shop' => 'Abrir catálogo', 'guide' => 'Abrir guia de combinações', 'whatsapp' => 'Abrir WhatsApp', 'url' => 'Abrir um endereço']);
            self::section_input($key . '_url', 'Endereço do botão ' . strtolower($label), $s[$key . '_url'], 'url');
        }
        echo '</div></fieldset><fieldset class="agf-fieldset" data-section-types="hero kit banner"><legend>Imagens</legend><div class="agf-editor-grid">';
        foreach (['image_id' => 'Imagem principal', 'image2_id' => 'Imagem complementar do kit'] as $key => $label) { echo '<div><label>' . esc_html($label) . '</label>'; self::field('agf_section[' . $key . ']', 'section-' . $key, 'media', $s[$key]); echo '</div>'; }
        echo '</div><p class="description">Sem imagem escolhida, a abertura e a chamada do kit usam as imagens da proposta aprovada.</p></fieldset>';
        echo '<fieldset class="agf-fieldset" data-section-types="products"><legend>Produtos desta vitrine</legend><div class="agf-editor-grid">';
        self::section_input('source', 'Como selecionar os produtos', $s['source'], 'select', ['curated' => 'Escolher produtos manualmente', 'category' => 'Selecionar por categorias', 'brand' => 'Selecionar por marcas', 'featured' => 'Destaques do WooCommerce', 'recent' => 'Mais recentes', 'on_sale' => 'Produtos em promoção', 'best_selling' => 'Mais vendidos']);
        self::section_input('limit', 'Quantidade máxima de produtos', $s['limit'], 'number');
        self::section_input('columns', 'Colunas no desktop', $s['columns'], 'select', [2 => '2', 3 => '3', 4 => '4', 5 => '5']);
        self::section_input('brand_tabs', 'Exibir filtro por marcas nesta seleção', $s['brand_tabs'], 'checkbox');
        echo '</div><h4>Escolha manual e ordem dos produtos</h4>'; self::product_picker('agf_section[product_ids]', $s['product_ids']);
        echo '<div class="agf-editor-grid">';
        self::term_select('category_ids', 'Categorias', 'product_cat', $s['category_ids']);
        self::term_select('brand_ids', 'Marcas', Products::brand_taxonomy(), $s['brand_ids']);
        echo '</div></fieldset><fieldset class="agf-fieldset" data-section-types="editorial"><legend>Conteúdo do blog</legend>';
        self::section_input('post_ids', 'IDs de posts ou páginas para os cards (separados por vírgula, na ordem desejada)', implode(',', $s['post_ids']));
        echo '<p class="description">Se preencher, os cards usam os posts publicados escolhidos. Caso contrário, use os cards abaixo.</p></fieldset>';
        echo '<fieldset class="agf-fieldset" data-section-types="hero brands categories editorial"><legend>Itens e cards da seção</legend><p class="description">Arraste para ordenar. Você pode vincular categorias ou marcas já cadastradas e escolher imagens da biblioteca.</p><div class="agf-items-list">';
        foreach ($s['items'] as $index => $item) { self::item_row((string) $index, $item, $s['type']); }
        echo '</div><button class="button agf-add-item" type="button">Adicionar item</button><template class="agf-item-template">'; self::item_row('__INDEX__', [], $s['type']); echo '</template></fieldset></div>';
    }

    private static function section_input(string $key, string $label, $value, string $type = 'text', array $choices = []): void
    {
        echo '<div class="agf-editor-field"><label for="agf-section-' . esc_attr($key) . '">' . esc_html($label) . '</label>';
        if ($type === 'select') {
            echo '<select id="agf-section-' . esc_attr($key) . '" name="agf_section[' . esc_attr($key) . ']">';
            foreach ($choices as $k => $v) { echo '<option value="' . esc_attr($k) . '" ' . selected((string) $value, (string) $k, false) . '>' . esc_html($v) . '</option>'; }
            echo '</select>';
        } else { self::field('agf_section[' . $key . ']', 'section-' . $key, $type, $value); }
        echo '</div>';
    }

    private static function term_select(string $key, string $label, string $taxonomy, array $selected): void
    {
        echo '<div class="agf-editor-field"><label for="agf-section-' . esc_attr($key) . '">' . esc_html($label) . '</label><select multiple size="6" id="agf-section-' . esc_attr($key) . '" name="agf_section[' . esc_attr($key) . '][]">';
        $terms = $taxonomy && taxonomy_exists($taxonomy) ? get_terms(['taxonomy' => $taxonomy, 'hide_empty' => false, 'number' => 500]) : [];
        foreach (is_array($terms) ? $terms : [] as $term) { echo '<option value="' . (int) $term->term_id . '" ' . selected(in_array((int) $term->term_id, $selected, true), true, false) . '>' . esc_html($term->name) . '</option>'; }
        echo '</select><p class="description">Selecione um ou mais itens. A lista utiliza os cadastros reais do WooCommerce.</p></div>';
    }

    private static function item_row(string $index, array $item, string $type): void
    {
        echo '<div class="agf-item-row"><div class="agf-item-row-heading"><span class="dashicons dashicons-menu agf-item-handle" aria-hidden="true"></span><strong>Item da seção</strong><button type="button" class="button-link-delete agf-remove-item">Remover item</button></div><div class="agf-editor-grid">';
        foreach (['label' => 'Título ou nome', 'description' => 'Texto de apoio', 'kicker' => 'Chamada do card', 'url' => 'Link (opcional)'] as $key => $label) {
            echo '<div><label>' . esc_html($label) . '</label><textarea rows="2" name="agf_section[items][' . esc_attr($index) . '][' . esc_attr($key) . ']">' . esc_textarea($item[$key] ?? '') . '</textarea></div>';
        }
        echo '<div><label>Ícone</label><select name="agf_section[items][' . esc_attr($index) . '][icon]">';
        foreach (Sections::icons() as $key => $label) { echo '<option value="' . esc_attr($key) . '" ' . selected($item['icon'] ?? 'spark', $key, false) . '>' . esc_html($label) . '</option>'; }
        echo '</select></div><div><label>Categoria ou marca vinculada</label><select name="agf_section[items][' . esc_attr($index) . '][term_id]"><option value="0">Nenhuma / detectar pelo nome</option>';
        foreach (array_unique(array_filter(['product_cat', Products::brand_taxonomy()])) as $taxonomy) {
            $terms = taxonomy_exists($taxonomy) ? get_terms(['taxonomy' => $taxonomy, 'hide_empty' => false, 'number' => 500]) : [];
            if (!is_array($terms)) { continue; }
            echo '<optgroup label="' . esc_attr($taxonomy === 'product_cat' ? 'Categorias' : 'Marcas') . '">';
            foreach ($terms as $term) { echo '<option value="' . (int) $term->term_id . '" ' . selected((int) ($item['term_id'] ?? 0), (int) $term->term_id, false) . '>' . esc_html($term->name) . '</option>'; }
            echo '</optgroup>';
        }
        echo '</select></div><div><label>Imagem do item</label>'; self::field('agf_section[items][' . $index . '][image_id]', 'item-image-' . $index, 'media', $item['image_id'] ?? 0); echo '</div><div><label>ID de post ou página (opcional)</label><input type="number" min="0" name="agf_section[items][' . esc_attr($index) . '][post_id]" value="' . absint($item['post_id'] ?? 0) . '"></div><div class="agf-editor-wide"><label>Conteúdo do guia (HTML básico opcional)</label><textarea rows="4" name="agf_section[items][' . esc_attr($index) . '][content]">' . esc_textarea($item['content'] ?? '') . '</textarea></div></div></div>';
    }

    public static function save_section(int $post_id): void
    {
        if ((defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) || wp_is_post_revision($post_id) || !current_user_can('manage_options')) { return; }
        if (!isset($_POST['agf_section_nonce']) || !is_string($_POST['agf_section_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['agf_section_nonce'])), 'agf_save_section')) { return; }
        $raw = isset($_POST['agf_section']) && is_array($_POST['agf_section']) ? wp_unslash($_POST['agf_section']) : [];
        update_post_meta($post_id, '_agf_section', Sections::sanitize($raw));
    }

    public static function reorder(): void
    {
        self::ajax_allowed();
        $ids = Settings::ids(isset($_POST['ids']) ? wp_unslash($_POST['ids']) : [], 100);
        if (!$ids) { wp_send_json_error(['message' => 'Lista vazia.'], 400); }
        foreach ($ids as $id) { if (get_post_type($id) !== 'agf_section') { wp_send_json_error(['message' => 'Seção inválida.'], 400); } }
        foreach ($ids as $index => $id) { wp_update_post(['ID' => $id, 'menu_order' => ($index + 1) * 10]); }
        wp_send_json_success(['message' => 'Ordem das seções salva.']);
    }

    public static function toggle(): void
    {
        self::ajax_allowed();
        $id = absint($_POST['id'] ?? 0);
        if (get_post_type($id) !== 'agf_section') { wp_send_json_error(['message' => 'Seção inválida.'], 400); }
        $s = Sections::config($id); $s['enabled'] = empty($_POST['enabled']) ? 0 : 1;
        update_post_meta($id, '_agf_section', $s);
        wp_send_json_success(['enabled' => $s['enabled']]);
    }

    public static function product_search(): void
    {
        self::ajax_allowed();
        $query = isset($_GET['q']) && is_string($_GET['q']) ? sanitize_text_field(wp_unslash($_GET['q'])) : '';
        if (!Products::available() || mb_strlen($query) < 2) { wp_send_json_success(['products' => []]); }
        $query = mb_substr($query, 0, 80);
        $ids = get_posts(['post_type' => 'product', 'post_status' => ['publish', 'draft', 'private'], 's' => $query, 'posts_per_page' => 15, 'fields' => 'ids']);
        $sku = wc_get_product_id_by_sku($query);
        if ($sku && get_post_type($sku) === 'product') { array_unshift($ids, $sku); }
        $items = [];
        foreach (array_unique($ids) as $id) { $items[] = ['id' => (int) $id, 'name' => get_the_title($id) . ' (#' . $id . ')' . (get_post_status($id) === 'publish' ? '' : ' — não publicado')]; }
        wp_send_json_success(['products' => $items]);
    }

    public static function tools(): void
    {
        self::allowed();
        echo '<div class="wrap agf-admin">'; self::header('Ferramentas', 'Instalação do tema e cópia das configurações da loja.');
        if (isset($_GET['agf_imported'])) { echo '<div class="notice notice-success"><p>Configurações importadas.</p></div>'; }
        if (isset($_GET['agf_synced'])) { echo '<div class="notice notice-success"><p>Tema AGF instalado e ativado.</p></div>'; }
        echo '<div class="agf-tools-grid"><section class="agf-admin-panel"><h2>Tema AGF</h2><p>O tema acompanha o plugin. As configurações da loja ficam no banco de dados e são preservadas durante a atualização.</p><form action="' . esc_url(admin_url('admin-post.php')) . '" method="post"><input type="hidden" name="action" value="agf_sync_theme">'; wp_nonce_field('agf_sync_theme'); submit_button('Instalar ou sincronizar e ativar tema', 'secondary'); echo '</form></section><section class="agf-admin-panel"><h2>Exportar configurações</h2><p>Baixe identidade, contatos, seções e referências de produtos em JSON.</p><form action="' . esc_url(admin_url('admin-post.php')) . '" method="post"><input type="hidden" name="action" value="agf_export">'; wp_nonce_field('agf_export'); submit_button('Exportar configurações', 'secondary'); echo '</form></section><section class="agf-admin-panel"><h2>Importar configurações</h2><p>O arquivo atualiza seções correspondentes ou cria novas. Não exclui seções existentes. IDs de produtos, posts e imagens precisam existir na loja de destino.</p><form action="' . esc_url(admin_url('admin-post.php')) . '" method="post" enctype="multipart/form-data"><input type="hidden" name="action" value="agf_import">'; wp_nonce_field('agf_import'); echo '<input type="file" name="agf_config" accept="application/json,.json" required>'; submit_button('Importar configurações', 'secondary'); echo '</form></section></div></div>';
    }

    public static function export_data(): array
    {
        $sections = [];
        foreach (Sections::all(false) as $entry) { $sections[] = ['key' => $entry['post']->post_name, 'title' => $entry['post']->post_title, 'order' => (int) $entry['post']->menu_order, 'config' => $entry['config']]; }
        return ['format' => 'agf-config-v1', 'version' => AGF_VERSION, 'settings' => Settings::sanitize(Settings::all()), 'sections' => $sections];
    }

    public static function export(): void
    {
        self::allowed(); check_admin_referer('agf_export');
        nocache_headers(); header('Content-Type: application/json; charset=utf-8'); header('Content-Disposition: attachment; filename="agf-configuracoes.json"');
        echo wp_json_encode(self::export_data(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE); exit;
    }

    public static function import_data(array $data)
    {
        if (($data['format'] ?? '') !== 'agf-config-v1' || !isset($data['settings']) || !is_array($data['settings']) || !is_array($data['sections'] ?? [])) { return new \WP_Error('agf_import_format', 'O arquivo não é uma exportação válida do AGF.'); }
        $validated = [];
        foreach (array_slice($data['sections'], 0, 100) as $section) {
            if (!is_array($section) || !is_string($section['key'] ?? null) || !is_array($section['config'] ?? null)) { return new \WP_Error('agf_import_section', 'O arquivo contém uma seção inválida.'); }
            $key = sanitize_title($section['key']);
            if (!$key) { return new \WP_Error('agf_import_section', 'O arquivo contém uma chave de seção vazia.'); }
            $validated[] = ['key' => $key, 'title' => sanitize_text_field(is_scalar($section['title'] ?? null) ? (string) $section['title'] : 'Seção'), 'order' => absint($section['order'] ?? 0), 'config' => Sections::sanitize($section['config'])];
        }
        update_option('agf_settings', Settings::sanitize(array_replace(Settings::all(), $data['settings'])), false);
        foreach ($validated as $section) {
            $existing = get_posts(['post_type' => 'agf_section', 'post_status' => ['publish', 'draft'], 'name' => $section['key'], 'posts_per_page' => 1]);
            $post = ['post_type' => 'agf_section', 'post_status' => 'publish', 'post_name' => $section['key'], 'post_title' => $section['title'], 'menu_order' => $section['order']];
            if ($existing) { $post['ID'] = $existing[0]->ID; }
            $id = wp_insert_post($post, true);
            if (is_wp_error($id)) { return $id; }
            update_post_meta($id, '_agf_section', $section['config']);
        }
        return true;
    }

    public static function import(): void
    {
        self::allowed(); check_admin_referer('agf_import');
        $upload = $_FILES['agf_config'] ?? [];
        if (($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || ($upload['size'] ?? 0) > 2 * 1024 * 1024 || !is_uploaded_file($upload['tmp_name'] ?? '')) { wp_die('Envie um arquivo JSON válido de até 2 MB.'); }
        $data = json_decode(file_get_contents($upload['tmp_name']), true);
        $result = is_array($data) ? self::import_data($data) : new \WP_Error('agf_import_json', 'Não foi possível ler o JSON.');
        if (is_wp_error($result)) { wp_die(esc_html($result->get_error_message())); }
        wp_safe_redirect(admin_url('admin.php?page=agf-tools&agf_imported=1')); exit;
    }

    public static function sync_theme(): void
    {
        self::allowed(); check_admin_referer('agf_sync_theme');
        if (!current_user_can('install_themes')) { wp_die('Você não tem permissão para instalar temas.'); }
        $result = Theme_Installer::sync(true);
        if (is_wp_error($result)) { update_option('agf_theme_error', $result->get_error_message(), false); wp_safe_redirect(admin_url('admin.php?page=agf-tools')); exit; }
        update_option('agf_provisioned', true, false);
        wp_safe_redirect(admin_url('admin.php?page=agf-tools&agf_synced=1')); exit;
    }
}
