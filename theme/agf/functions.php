<?php
defined('ABSPATH') || exit;

add_filter('body_class', static function (array $classes): array {
    if (is_search() && get_query_var('post_type') === 'product') {
        $classes[] = 'woocommerce';
        $classes[] = 'woocommerce-page';
    }
    return array_unique($classes);
});

add_action('after_setup_theme', static function () {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('html5', ['search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script']);
    add_theme_support('custom-logo');
    add_theme_support('woocommerce', ['thumbnail_image_width' => 500, 'single_image_width' => 900, 'product_grid' => ['default_columns' => 4, 'default_rows' => 3]]);
    add_theme_support('wc-product-gallery-zoom');
    add_theme_support('wc-product-gallery-lightbox');
    add_theme_support('wc-product-gallery-slider');
    register_nav_menus(['agf-primary' => 'AGF: navegação principal', 'agf-footer' => 'AGF: links do rodapé']);
});

add_action('wp_enqueue_scripts', static function () {
    $version = wp_get_theme('agf')->get('Version') ?: '1.1.0';
    wp_enqueue_style('agf-layout', get_template_directory_uri() . '/assets/css/approved.css', [], $version);
    wp_enqueue_style('agf-woocommerce', get_template_directory_uri() . '/assets/css/woocommerce.css', ['agf-layout'], $version);
    if ((function_exists('is_cart') && is_cart()) || (function_exists('is_checkout') && is_checkout()) || (function_exists('is_product_taxonomy') && is_product_taxonomy())) {
        wp_enqueue_style('agf-commerce', get_template_directory_uri() . '/assets/css/commerce.css', ['agf-woocommerce'], $version);
    }
    if (is_singular() && comments_open() && get_option('thread_comments')) { wp_enqueue_script('comment-reply'); }
}, 20);

add_action('admin_notices', static function () {
    if (!class_exists('AGF\\Plugin') && current_user_can('activate_plugins')) {
        echo '<div class="notice notice-warning"><p>O tema AGF utiliza o plugin AGF para carregar as seções e configurações da loja. Ative o plugin AGF no painel de plugins.</p></div>';
    }
});

// Adapta apenas a apresentação; galeria, preço, variações e compra permanecem nativos.
add_action('woocommerce_single_product_summary', static function () {
    if (!class_exists('AGF\\Settings') || !AGF\Settings::whatsapp_url()) { return; }
    global $product;
    if (!$product) { return; }
    $url = AGF\Settings::whatsapp_url('Olá, AGF! Quero saber mais sobre ' . $product->get_name() . '.');
    echo '<a class="pdp-note" href="' . esc_url($url) . '" target="_blank" rel="noopener">' . AGF\Frontend::icon('chat') . 'Tire uma dúvida com a AGF</a>';
}, 45);
