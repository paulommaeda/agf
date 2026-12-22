<?php
namespace AGF;

defined('ABSPATH') || exit;

final class Products
{
    public static function boot(): void
    {
        add_filter('woocommerce_product_data_store_cpt_get_products_query', [self::class, 'query_brands'], 10, 2);
        add_action('woocommerce_product_query', [self::class, 'shop_query']);
        add_filter('loop_shop_per_page', static fn() => (int) Settings::get('products_per_page', 12));
        add_action('rest_api_init', [self::class, 'routes']);
        add_action('woocommerce_product_options_general_product_data', [self::class, 'product_fields']);
        add_action('woocommerce_admin_process_product_object', [self::class, 'save_product_fields']);
    }

    public static function available(): bool
    {
        return function_exists('wc_get_products') && class_exists('WooCommerce');
    }

    public static function register_brands(): void
    {
        if (!self::available() || taxonomy_exists('product_brand') || taxonomy_exists('pa_marca') || taxonomy_exists('agf_brand')) { return; }
        register_taxonomy('agf_brand', 'product', ['labels' => ['name' => 'Marcas AGF', 'singular_name' => 'Marca'], 'public' => true, 'show_ui' => true, 'show_admin_column' => true, 'hierarchical' => true, 'show_in_rest' => true, 'rewrite' => ['slug' => 'marca'], 'capabilities' => ['manage_terms' => 'manage_product_terms', 'edit_terms' => 'edit_product_terms', 'delete_terms' => 'delete_product_terms', 'assign_terms' => 'assign_product_terms']]);
    }

    public static function brand_taxonomy(): string
    {
        $selected = (string) Settings::get('brand_taxonomy');
        if ($selected && taxonomy_exists($selected) && is_object_in_taxonomy('product', $selected)) { return $selected; }
        foreach (['product_brand', 'pa_marca', 'agf_brand'] as $taxonomy) {
            if (taxonomy_exists($taxonomy)) { return $taxonomy; }
        }
        return '';
    }

    public static function shop_url(): string
    {
        return function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : home_url('/');
    }

    public static function query_brands(array $args, array $vars): array
    {
        if (!empty($vars['agf_best_selling'])) {
            $args['meta_key'] = 'total_sales';
            $args['orderby'] = ['meta_value_num' => 'DESC', 'date' => 'DESC'];
        }
        $taxonomy = self::brand_taxonomy();
        if ($taxonomy && !empty($vars['agf_brand_ids'])) {
            $args['tax_query'][] = ['taxonomy' => $taxonomy, 'field' => 'term_id', 'terms' => Settings::ids($vars['agf_brand_ids'])];
        }
        return $args;
    }

    public static function query(array $section): array
    {
        if (!self::available()) { return []; }
        $s = array_replace(Sections::defaults(), $section);
        $args = ['status' => 'publish', 'visibility' => 'catalog', 'limit' => $s['limit'], 'orderby' => 'date', 'order' => 'DESC', 'return' => 'objects'];
        if (Settings::get('hide_unavailable')) { $args['stock_status'] = ['instock', 'onbackorder']; }
        switch ($s['source']) {
            case 'curated':
                if (!$s['product_ids']) { return []; }
                $args['include'] = Settings::ids($s['product_ids']);
                $args['limit'] = count($args['include']);
                break;
            case 'category':
                $terms = get_terms(['taxonomy' => 'product_cat', 'include' => Settings::ids($s['category_ids']), 'hide_empty' => false]);
                if (!$s['category_ids'] || is_wp_error($terms) || !$terms) { return []; }
                $args['category'] = wp_list_pluck($terms, 'slug');
                break;
            case 'brand':
                if (!$s['brand_ids'] || !self::brand_taxonomy()) { return []; }
                $args['agf_brand_ids'] = Settings::ids($s['brand_ids']);
                break;
            case 'featured': $args['featured'] = true; break;
            case 'on_sale':
                $sale = wc_get_product_ids_on_sale();
                if (!$sale) { return []; }
                $args['include'] = $sale;
                break;
            case 'best_selling': $args['agf_best_selling'] = true; break;
        }
        $products = wc_get_products($args);
        if ($s['source'] === 'curated') {
            $positions = array_flip(Settings::ids($s['product_ids']));
            usort($products, static fn($a, $b) => ($positions[$a->get_id()] ?? PHP_INT_MAX) <=> ($positions[$b->get_id()] ?? PHP_INT_MAX));
        }
        return array_slice(array_values(array_filter($products, static fn($p) => $p instanceof \WC_Product && $p->is_visible())), 0, $s['limit']);
    }

    public static function brands($product): array
    {
        $taxonomy = self::brand_taxonomy();
        if (!$taxonomy) { return []; }
        $terms = get_the_terms($product->get_id(), $taxonomy);
        return is_array($terms) ? $terms : [];
    }

    public static function category(string $goal)
    {
        if (!taxonomy_exists('product_cat')) { return false; }
        $aliases = [
            'lavagem' => ['lavagem', 'shampoo-neutro', 'shampoo-automotivo'],
            'protecao' => ['protecao', 'protecao-brilho', 'ceras-e-selantes', 'coating', 'cera-liquida'],
            'interior' => ['interior', 'detalhamento-interno', 'limpeza-interna'],
            'pneus' => ['rodas-e-pneus', 'rodas-pneus', 'pneus'],
            'polimento' => ['polimento', 'polimento-automotivo'],
            'acessorios' => ['acessorios'],
        ];
        foreach ($aliases[$goal] ?? [sanitize_title($goal)] as $slug) {
            $term = get_term_by('slug', $slug, 'product_cat');
            if ($term && !is_wp_error($term)) { return $term; }
        }
        return false;
    }

    public static function goal_from_label(string $label): string
    {
        $value = sanitize_title($label);
        if (str_contains($value, 'protecao') || str_contains($value, 'brilho')) { return 'protecao'; }
        if (str_contains($value, 'roda') || str_contains($value, 'pneu')) { return 'pneus'; }
        return $value;
    }

    public static function item_url(array $item, string $taxonomy = 'product_cat'): string
    {
        if (!empty($item['url'])) { return $item['url']; }
        if (!empty($item['post_id']) && get_post_status((int) $item['post_id']) === 'publish') { return get_permalink((int) $item['post_id']); }
        $term = !empty($item['term_id']) ? get_term((int) $item['term_id'], $taxonomy) : false;
        if (!$term || is_wp_error($term)) {
            if ($taxonomy === 'product_cat') {
                $term = self::category(self::goal_from_label((string) ($item['label'] ?? '')));
            } elseif ($taxonomy) {
                $term = get_term_by('slug', sanitize_title((string) ($item['label'] ?? '')), $taxonomy);
            }
        }
        if ($term && !is_wp_error($term)) {
            $url = get_term_link($term);
            if (!is_wp_error($url)) { return $url; }
        }
        return self::shop_url();
    }

    public static function shop_query($query): void
    {
        if (is_admin()) { return; }
        $taxonomy = self::brand_taxonomy();
        $brand = isset($_GET['agf_brand']) && is_scalar($_GET['agf_brand']) ? absint($_GET['agf_brand']) : 0;
        if ($brand && $taxonomy) {
            $tax_query = $query->get('tax_query') ?: [];
            $tax_query[] = ['taxonomy' => $taxonomy, 'field' => 'term_id', 'terms' => [$brand]];
            $query->set('tax_query', $tax_query);
        }
        if (isset($_GET['agf_favorites'])) {
            $ids = Settings::ids(is_scalar($_GET['agf_favorites']) ? wp_unslash($_GET['agf_favorites']) : '', 100);
            $query->set('post__in', $ids ?: [0]);
        }
    }

    public static function routes(): void
    {
        register_rest_route('agf/v1', '/search', ['methods' => 'GET', 'permission_callback' => '__return_true', 'callback' => [self::class, 'search'], 'args' => ['q' => ['type' => 'string', 'sanitize_callback' => 'sanitize_text_field']]]);
        register_rest_route('agf/v1', '/guide', ['methods' => 'GET', 'permission_callback' => '__return_true', 'callback' => [self::class, 'guide'], 'args' => ['goal' => ['type' => 'string', 'enum' => ['lavagem', 'protecao', 'interior', 'pneus']], 'profile' => ['type' => 'string', 'enum' => ['personal', 'professional'], 'default' => 'personal']]]);
    }

    public static function public_search(string $text, int $limit = 5): array
    {
        if (!self::available() || mb_strlen($text) < 2) { return []; }
        $visibility = wc_get_product_visibility_term_ids();
        $q = new \WP_Query(['post_type' => 'product', 'post_status' => 'publish', 's' => mb_substr($text, 0, 80), 'posts_per_page' => min(20, $limit), 'fields' => 'ids', 'no_found_rows' => true, 'tax_query' => [['taxonomy' => 'product_visibility', 'field' => 'term_taxonomy_id', 'terms' => [(int) ($visibility['exclude-from-search'] ?? 0)], 'operator' => 'NOT IN']]]);
        $results = [];
        foreach ($q->posts as $id) {
            $p = wc_get_product($id);
            if ($p && $p->get_status() === 'publish' && $p->is_visible()) { $results[] = $p; }
        }
        return $results;
    }

    public static function data($product): array
    {
        return ['id' => $product->get_id(), 'name' => $product->get_name(), 'url' => $product->get_permalink(), 'image' => wp_get_attachment_image_url($product->get_image_id(), 'woocommerce_thumbnail') ?: wc_placeholder_img_src(), 'price_html' => wp_kses_post($product->get_price_html()), 'display_price' => (float) wc_get_price_to_display($product), 'can_add' => $product->is_type('simple') && $product->is_purchasable() && $product->is_in_stock()];
    }

    public static function search(\WP_REST_Request $request): \WP_REST_Response
    {
        $products = self::public_search((string) $request->get_param('q'));
        return new \WP_REST_Response(['products' => array_map([self::class, 'data'], $products)], 200);
    }

    public static function guide_products(string $goal): array
    {
        if (!in_array($goal, ['lavagem', 'protecao', 'interior', 'pneus'], true)) { return []; }
        $ids = Settings::ids(Settings::get('guide_' . $goal, []));
        if ($ids) { return self::query(['source' => 'curated', 'product_ids' => $ids, 'limit' => 6]); }
        $term = self::category($goal);
        if (!$term) { return []; }
        return self::query(['source' => 'category', 'category_ids' => [$term->term_id], 'limit' => 3]);
    }

    public static function guide(\WP_REST_Request $request): \WP_REST_Response
    {
        $products = self::guide_products((string) $request->get_param('goal'));
        $sum = array_reduce($products, static fn($total, $product) => $total + (float) wc_get_price_to_display($product), 0.0);
        return new \WP_REST_Response(['products' => array_map([self::class, 'data'], $products), 'subtotal_html' => self::available() ? wc_price($sum) : '', 'description' => Settings::get('guide_intro'), 'contact_url' => Settings::whatsapp_url('Olá, AGF! Gostaria de ajuda para escolher uma combinação de produtos.')], 200);
    }

    public static function card($product, string $tag = 'article'): void
    {
        if (!self::available() || !$product instanceof \WC_Product || !$product->is_visible()) { return; }
        $tag = $tag === 'li' ? 'li' : 'article';
        include AGF_PATH . 'templates/product-card.php';
    }

    public static function product_fields(): void
    {
        woocommerce_wp_text_input(['id' => '_agf_subtitle', 'label' => 'AGF: finalidade no card', 'description' => 'Ex.: Shampoo neutro, Restaurador de plásticos. Opcional.', 'desc_tip' => true]);
        woocommerce_wp_text_input(['id' => '_agf_volume', 'label' => 'AGF: volume no card', 'description' => 'Ex.: 500 ml, 1 unidade. Opcional.', 'desc_tip' => true]);
    }

    public static function save_product_fields($product): void
    {
        foreach (['_agf_subtitle', '_agf_volume'] as $key) {
            if (isset($_POST[$key]) && is_scalar($_POST[$key])) { $product->update_meta_data($key, sanitize_text_field(wp_unslash($_POST[$key]))); }
        }
    }
}
