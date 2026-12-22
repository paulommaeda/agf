<?php
namespace AGF;

defined('ABSPATH') || exit;

final class Sections
{
    public static function types(): array
    {
        return ['hero' => 'Abertura principal', 'brands' => 'Marcas', 'categories' => 'Categorias de cuidado', 'products' => 'Vitrine de produtos', 'kit' => 'Chamada para montar o kit', 'editorial' => 'Guias e conteúdo', 'about' => 'Sobre a garagem', 'banner' => 'Banner adicional'];
    }

    public static function icons(): array
    {
        return ['drop' => 'Lavagem', 'shield' => 'Proteção', 'seat' => 'Interior', 'wheel' => 'Rodas', 'spark' => 'Brilho', 'tool' => 'Acessório', 'chat' => 'Atendimento', 'check' => 'Check', 'truck' => 'Entrega', 'grid' => 'Categorias'];
    }

    public static function register(): void
    {
        register_post_type('agf_section', [
            'labels' => ['name' => 'Seções da home', 'singular_name' => 'Seção', 'add_new_item' => 'Adicionar seção', 'edit_item' => 'Editar seção', 'add_new' => 'Nova seção'],
            'public' => false, 'show_ui' => true, 'show_in_menu' => 'agf',
            'supports' => ['title', 'page-attributes'], 'menu_icon' => 'dashicons-layout',
            'capabilities' => array_fill_keys(['edit_post', 'read_post', 'delete_post', 'edit_posts', 'edit_others_posts', 'publish_posts', 'read_private_posts', 'delete_posts', 'delete_private_posts', 'delete_published_posts', 'delete_others_posts', 'edit_private_posts', 'edit_published_posts', 'create_posts'], 'manage_options'),
            'map_meta_cap' => false,
        ]);
    }

    public static function defaults(): array
    {
        return [
            'type' => 'products', 'enabled' => 1, 'kicker' => '', 'title' => '', 'accent' => '', 'description' => '',
            'image_id' => 0, 'image2_id' => 0, 'primary_label' => '', 'primary_url' => '', 'primary_action' => 'shop',
            'secondary_label' => '', 'secondary_url' => '', 'secondary_action' => 'guide', 'signature' => '',
            'visual_kicker' => 'SEU PRÓXIMO RITUAL.', 'visual_caption' => 'LIMPAR. CUIDAR. CURTIR.',
            'source' => 'recent', 'product_ids' => [], 'category_ids' => [], 'brand_ids' => [], 'post_ids' => [],
            'limit' => 8, 'brand_tabs' => 1, 'columns' => 4, 'tone' => 'light', 'items' => [],
        ];
    }

    public static function sanitize($raw): array
    {
        $raw = is_array($raw) ? $raw : [];
        foreach ($raw as $key => $value) {
            if (!in_array($key, ['items', 'product_ids', 'category_ids', 'brand_ids', 'post_ids'], true) && !is_scalar($value)) { unset($raw[$key]); }
        }
        $out = self::defaults();
        $out['type'] = isset(self::types()[$raw['type'] ?? '']) ? $raw['type'] : 'products';
        foreach (['enabled', 'brand_tabs'] as $key) {
            $out[$key] = empty($raw[$key]) ? 0 : 1;
        }
        foreach (['kicker', 'title', 'accent', 'description', 'signature', 'visual_kicker', 'visual_caption'] as $key) {
            $out[$key] = sanitize_textarea_field((string) ($raw[$key] ?? $out[$key]));
        }
        foreach (['primary_label', 'secondary_label'] as $key) {
            $out[$key] = sanitize_text_field((string) ($raw[$key] ?? ''));
        }
        foreach (['primary_url', 'secondary_url'] as $key) {
            $out[$key] = esc_url_raw((string) ($raw[$key] ?? ''), ['http', 'https']);
        }
        foreach (['primary_action', 'secondary_action'] as $key) {
            $out[$key] = in_array($raw[$key] ?? '', ['shop', 'guide', 'url', 'whatsapp'], true) ? $raw[$key] : self::defaults()[$key];
        }
        foreach (['image_id', 'image2_id'] as $key) {
            $out[$key] = absint($raw[$key] ?? 0);
        }
        foreach (['product_ids', 'category_ids', 'brand_ids', 'post_ids'] as $key) {
            $out[$key] = Settings::ids($raw[$key] ?? []);
        }
        $out['source'] = in_array($raw['source'] ?? '', ['curated', 'category', 'brand', 'featured', 'recent', 'on_sale', 'best_selling'], true) ? $raw['source'] : 'recent';
        $out['limit'] = max(1, min(24, absint($raw['limit'] ?? 8)));
        $out['columns'] = max(2, min(5, absint($raw['columns'] ?? 4)));
        $out['tone'] = in_array($raw['tone'] ?? '', ['light', 'dark', 'blue'], true) ? $raw['tone'] : 'light';
        foreach (array_slice((array) ($raw['items'] ?? []), 0, 16) as $item) {
            if (!is_array($item)) { continue; }
            $item = array_filter($item, 'is_scalar');
            $clean = [];
            foreach (['label', 'description', 'kicker'] as $key) {
                $clean[$key] = sanitize_textarea_field((string) ($item[$key] ?? ''));
            }
            $clean['url'] = esc_url_raw((string) ($item['url'] ?? ''), ['http', 'https']);
            $clean['content'] = wp_kses_post((string) ($item['content'] ?? ''));
            $clean['icon'] = isset(self::icons()[$item['icon'] ?? '']) ? $item['icon'] : 'spark';
            foreach (['term_id', 'post_id', 'image_id'] as $key) { $clean[$key] = absint($item[$key] ?? 0); }
            if ($clean['label'] || $clean['term_id'] || $clean['post_id']) { $out['items'][] = $clean; }
        }
        return $out;
    }

    public static function config(int $id): array
    {
        $raw = get_post_meta($id, '_agf_section', true);
        $raw = is_array($raw) ? $raw : [];
        return self::sanitize(array_replace(self::defaults(), $raw));
    }

    public static function all(bool $enabled_only = true): array
    {
        $posts = get_posts(['post_type' => 'agf_section', 'post_status' => 'publish', 'posts_per_page' => 100, 'orderby' => ['menu_order' => 'ASC', 'ID' => 'ASC']]);
        $result = [];
        foreach ($posts as $post) {
            $config = self::config($post->ID);
            if ($enabled_only && !$config['enabled']) { continue; }
            if (!$config['title']) { $config['title'] = $post->post_title; }
            $result[] = ['post' => $post, 'config' => $config];
        }
        return $result;
    }

    public static function first(string $type): array
    {
        foreach (self::all() as $section) {
            if ($section['config']['type'] === $type) { return $section['config']; }
        }
        return self::defaults();
    }

    public static function seed(): void
    {
        if (get_option('agf_sections_seeded')) { return; }
        $sections = require AGF_PATH . 'includes/default-sections.php';
        foreach ($sections as $index => $section) {
            $id = wp_insert_post(['post_type' => 'agf_section', 'post_status' => 'publish', 'post_title' => $section['admin_title'], 'menu_order' => ($index + 1) * 10], true);
            if (is_wp_error($id)) { continue; }
            unset($section['admin_title']);
            update_post_meta($id, '_agf_section', self::sanitize(array_replace(self::defaults(), $section)));
        }
        add_option('agf_sections_seeded', AGF_VERSION, '', false);
    }

    public static function render(): void
    {
        foreach (self::all() as $entry) {
            $s = $entry['config'];
            $section_id = (int) $entry['post']->ID;
            $template = AGF_PATH . 'templates/sections/' . $s['type'] . '.php';
            if (is_readable($template)) { include $template; }
        }
    }
}
