<?php
namespace AGF;

defined('ABSPATH') || exit;

final class Commerce
{
    public static function boot(): void
    {
        add_action('admin_init', [self::class, 'maybe_provision']);
        add_filter('body_class', static function (array $classes): array {
            if (get_template() === 'agf' && self::kind()) { $classes[] = 'agf-purchase-flow'; }
            return $classes;
        });
        add_filter('wp_theme_json_data_theme', [self::class, 'theme_tokens']);
    }

    public static function maybe_provision(): void
    {
        if (get_template() === 'agf' && current_user_can('manage_options')) { self::provision(); }
    }

    /** Creates only missing WooCommerce pages; existing content is never replaced. */
    public static function provision(): void
    {
        if (!Products::available() || !function_exists('wc_get_page_id')) { return; }
        foreach (['cart' => ['Carrinho', 'carrinho'], 'checkout' => ['Finalização de compra', 'finalizar-compra']] as $kind => [$title, $slug]) {
            $assigned_id = (int) wc_get_page_id($kind);
            $existing = $assigned_id > 0 ? get_post($assigned_id) : null;
            if ($existing && $existing->post_type === 'page' && !in_array($existing->post_status, ['trash', 'auto-draft'], true)) { continue; }
            $shortcode = '[woocommerce_' . $kind . ']';
            // Reuse a previously prepared page rather than creating duplicates.
            $candidates = get_posts(['post_type' => 'page', 'post_status' => 'publish', 'posts_per_page' => 50, 's' => 'woocommerce']);
            $id = 0;
            foreach ($candidates as $candidate) {
                if (has_shortcode($candidate->post_content, 'woocommerce_' . $kind) || has_block('woocommerce/' . $kind, $candidate)) { $id = $candidate->ID; break; }
            }
            if (!$id) {
                $id = wp_insert_post(['post_type' => 'page', 'post_status' => 'publish', 'post_title' => $title, 'post_name' => $slug, 'post_content' => $shortcode, 'comment_status' => 'closed'], true);
            }
            if (!is_wp_error($id) && $id) { update_option('woocommerce_' . $kind . '_page_id', (int) $id); }
        }
    }

    public static function kind(): string
    {
        if (!Products::available()) { return ''; }
        if (function_exists('is_cart') && is_cart()) { return 'cart'; }
        if (function_exists('is_checkout') && is_checkout()) {
            if (is_order_received_page()) { return 'confirmation'; }
            if (is_checkout_pay_page()) { return 'payment'; }
            return 'checkout';
        }
        return '';
    }

    public static function page(): void
    {
        $kind = self::kind();
        if (!$kind) { return; }
        $prefix = $kind === 'cart' ? 'cart' : 'checkout';
        $title = (string) Settings::get($prefix . '_title');
        $intro = (string) Settings::get($prefix . '_intro');
        if ($kind === 'confirmation') { $title = 'Acompanhe seu pedido.'; $intro = 'Confira os detalhes e a situação do seu pedido abaixo.'; }
        if ($kind === 'payment') { $title = 'Pagamento do pedido.'; $intro = 'Confira seu pedido e as formas de pagamento disponíveis.'; }
        include AGF_PATH . 'templates/commerce-page.php';
    }

    public static function category_header(): void
    {
        $term = get_queried_object();
        if (!$term instanceof \WP_Term) { return; }
        $image_id = Settings::get('show_category_image') && $term->taxonomy === 'product_cat' ? (int) get_term_meta($term->term_id, 'thumbnail_id', true) : 0;
        $children = [];
        if (Settings::get('show_subcategories') && $term->taxonomy === 'product_cat') {
            $children = get_terms(['taxonomy' => 'product_cat', 'parent' => $term->term_id, 'hide_empty' => false, 'number' => 30, 'orderby' => 'name']);
            if (is_wp_error($children)) { $children = []; }
        }
        include AGF_PATH . 'templates/category-header.php';
    }

    /** Keep block-editor colors in sync with the identity saved in the plugin. */
    public static function theme_tokens($data)
    {
        if (get_template() !== 'agf') { return $data; }
        return $data->update_with(['version' => 3, 'settings' => ['color' => ['palette' => [
            ['slug' => 'agf-blue', 'name' => 'AGF · Azul', 'color' => Settings::get('primary_color')],
            ['slug' => 'agf-dark', 'name' => 'AGF · Grafite', 'color' => Settings::get('dark_color')],
            ['slug' => 'agf-ink', 'name' => 'AGF · Texto', 'color' => Settings::get('text_color')],
            ['slug' => 'agf-light', 'name' => 'AGF · Fundo', 'color' => Settings::get('light_color')],
            ['slug' => 'agf-white', 'name' => 'AGF · Branco', 'color' => '#ffffff'],
        ]]]]);
    }
}
