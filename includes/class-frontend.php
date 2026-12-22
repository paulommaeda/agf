<?php
namespace AGF;

defined('ABSPATH') || exit;

final class Frontend
{
    public static function boot(): void
    {
        add_shortcode('agf_home', static function () { ob_start(); Sections::render(); return ob_get_clean(); });
        add_action('wp_enqueue_scripts', [self::class, 'assets'], 30);
    }

    public static function assets(): void
    {
        if (get_template() !== 'agf') { return; }
        $dependencies = ['jquery'];
        if (Products::available()) {
            wp_enqueue_script('wc-add-to-cart');
            wp_enqueue_script('wc-cart-fragments');
            $dependencies[] = 'wc-add-to-cart';
            $dependencies[] = 'wc-cart-fragments';
        }
        wp_enqueue_script('agf-storefront', AGF_URL . 'assets/js/storefront.js', $dependencies, AGF_VERSION, true);
        wp_localize_script('agf-storefront', 'agfStore', [
            'searchUrl' => esc_url_raw(rest_url('agf/v1/search')), 'guideUrl' => esc_url_raw(rest_url('agf/v1/guide')), 'ajaxUrl' => admin_url('admin-ajax.php'),
            'cartNonce' => wp_create_nonce('agf_cart'), 'shopUrl' => Products::shop_url(),
            'openCart' => (bool) Settings::get('open_cart_after_add'), 'guideTitle' => Settings::get('guide_title'),
        ]);
        $primary = sanitize_hex_color(Settings::get('primary_color')) ?: '#007cf6';
        $dark = sanitize_hex_color(Settings::get('dark_color')) ?: '#090d14';
        $light = sanitize_hex_color(Settings::get('light_color')) ?: '#f5f7fa';
        $ink = sanitize_hex_color(Settings::get('text_color')) ?: '#0a0e15';
        $width = max(960, min(1600, (int) Settings::get('content_width')));
        $hero = Sections::first('hero');
        $image = esc_url_raw(Settings::image((int) $hero['image_id'], 'hero.webp'));
        wp_add_inline_style('agf-layout', ':root{--blue:' . $primary . ';--blue-dark:' . $primary . ';--agf-dark:' . $dark . ';--paper:' . $light . ';--ink:' . $ink . ';--agf-width:' . $width . 'px;--agf-hero-image:url("' . str_replace('"', '%22', $image) . '")}');
    }

    public static function icon(string $name): string
    {
        $icons = ['search', 'bag', 'heart', 'chat', 'grid', 'spark', 'check', 'plus', 'close', 'menu', 'drop', 'shield', 'seat', 'wheel', 'tool', 'home', 'minus', 'truck', 'user'];
        $name = in_array($name, $icons, true) ? $name : 'spark';
        return '<svg aria-hidden="true" focusable="false"><use href="#i-' . esc_attr($name) . '"/></svg>';
    }

    public static function lines(string $text): string
    {
        return nl2br(esc_html($text), false);
    }

    public static function button(array $s, string $which = 'primary', string $class = 'button primary'): void
    {
        $label = $s[$which . '_label'] ?? '';
        $action = $s[$which . '_action'] ?? 'shop';
        if (!$label || ($action === 'guide' && !Settings::get('show_guide'))) { return; }
        if ($action === 'guide') {
            echo '<button type="button" class="' . esc_attr($class) . '" data-guide>' . esc_html($label) . '</button>';
            return;
        }
        $url = $action === 'whatsapp' ? Settings::whatsapp_url() : ($action === 'url' ? ($s[$which . '_url'] ?? '') : Products::shop_url());
        if (!$url) { return; }
        echo '<a class="' . esc_attr($class) . '" href="' . esc_url($url) . '"' . ($action === 'whatsapp' ? ' target="_blank" rel="noopener"' : '') . '>' . esc_html($label) . '</a>';
    }

    public static function template(string $name): void
    {
        if (in_array($name, ['header', 'footer', 'dialogs', 'shop-filters'], true)) { include AGF_PATH . 'templates/' . $name . '.php'; }
    }

    public static function navigation(): void
    {
        if (has_nav_menu('agf-primary')) {
            wp_nav_menu(['theme_location' => 'agf-primary', 'container' => false, 'menu_class' => 'agf-primary-menu', 'fallback_cb' => false, 'depth' => 2]);
            return;
        }
        echo '<a class="nav-all" href="' . esc_url(Products::shop_url()) . '">' . self::icon('grid') . 'Todos os produtos</a>';
        $s = Sections::first('categories');
        foreach (array_slice($s['items'], 0, 6) as $index => $item) {
            echo '<a class="agf-nav-category agf-nav-category-' . (int) $index . '" href="' . esc_url(Products::item_url($item)) . '">' . esc_html($item['label']) . '</a>';
        }
        if (Settings::get('show_guide')) { echo '<button type="button" class="nav-kit" data-guide>Monte seu kit ' . self::icon('spark') . '</button>'; }
    }

    public static function brands(): array
    {
        $taxonomy = Products::brand_taxonomy();
        if (!$taxonomy) { return []; }
        $terms = get_terms(['taxonomy' => $taxonomy, 'hide_empty' => true, 'number' => 100]);
        return is_array($terms) ? $terms : [];
    }

    public static function editorial_items(array $s): array
    {
        if (!$s['post_ids']) { return array_slice($s['items'], 0, 3); }
        $out = [];
        foreach ($s['post_ids'] as $id) {
            $post = get_post($id);
            if (!$post || $post->post_status !== 'publish' || !is_post_type_viewable($post->post_type)) { continue; }
            $out[] = ['label' => get_the_title($id), 'description' => wp_trim_words(wp_strip_all_tags(get_the_excerpt($post)), 18), 'kicker' => 'GUIA DE CUIDADO', 'image_id' => get_post_thumbnail_id($id), 'url' => get_permalink($id), 'icon' => 'spark', 'content' => ''];
        }
        return array_slice($out, 0, 3);
    }
}
