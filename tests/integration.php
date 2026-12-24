<?php
/** Runs only inside the disposable integration installation; excluded from releases. */
if (!defined('AGF_INTEGRATION_TEST') || !AGF_INTEGRATION_TEST) { exit; }

$checks = [];
$check = static function (bool $condition, string $message) use (&$checks): void {
    if (!$condition) { throw new RuntimeException($message); }
    $checks[] = $message;
};
$check(get_stylesheet() === 'agf', 'Plugin activation installs and activates AGF theme');
$check(!get_option('agf_theme_error'), 'Theme provisioning completes without errors');
$check(count(AGF\Sections::all(false)) === 7, 'Approved layout seeds seven configurable sections');
$check(count(wc_get_products(['limit' => -1])) === 0, 'Activation creates no sample products');
$cart_id = wc_get_page_id('cart'); $checkout_id = wc_get_page_id('checkout');
$check($cart_id > 0 && $checkout_id > 0 && get_post_type($cart_id) === 'page' && get_post_type($checkout_id) === 'page', 'Activation provisions required cart and checkout pages');
$cart_content = get_post_field('post_content', $cart_id);
wp_update_post(['ID' => $cart_id, 'post_content' => '[woocommerce_cart]<!-- personalized -->']);
AGF\Commerce::provision();
$check(wc_get_page_id('cart') === $cart_id && get_post_field('post_content', $cart_id) === '[woocommerce_cart]<!-- personalized -->', 'Provisioning preserves assigned pages and customized content');
delete_option('woocommerce_cart_page_id');
AGF\Commerce::provision();
$check(wc_get_page_id('cart') === $cart_id, 'Provisioning reuses a compatible unassigned page');
wp_update_post(['ID' => $cart_id, 'post_content' => $cart_content]);
$check((bool) apply_filters('auto_update_plugin', false, (object) ['plugin' => 'agf/agf.php']), 'Automatic AGF updates enabled by default');
$check(!apply_filters('auto_update_plugin', false, (object) ['plugin' => 'unrelated/unrelated.php']), 'Update policy does not alter other plugins');

$settings = AGF\Settings::all();
$settings['brand_name'] = 'AGF preservada';
$settings['automatic_updates'] = 0;
update_option('agf_settings', $settings);
$section_ids = wp_list_pluck(wp_list_pluck(AGF\Sections::all(false), 'post'), 'ID');
AGF\Plugin::activate();
$check(AGF\Settings::get('brand_name') === 'AGF preservada', 'Reactivation preserves settings');
$check($section_ids === wp_list_pluck(wp_list_pluck(AGF\Sections::all(false), 'post'), 'ID'), 'Reactivation does not duplicate sections');
$check(!apply_filters('auto_update_plugin', true, (object) ['plugin' => 'agf/agf.php']), 'Administrator can disable automatic updates');

$clean = AGF\Settings::sanitize(['brand_name' => ['bad'], 'logo_id' => ['bad'], 'primary_color' => 'javascript:bad', 'instagram_url' => 'javascript:alert(1)', 'guide_lavagem' => [1, [2], 1, 0, '3']]);
$check($clean['brand_name'] === 'AGF Garage' && $clean['logo_id'] === 0 && $clean['primary_color'] === '#007cf6' && !$clean['instagram_url'] && $clean['guide_lavagem'] === [1, 3], 'Malformed settings and executable URLs are rejected');
$clean = AGF\Sections::sanitize(['type' => ['bad'], 'items' => [['label' => 'Teste', 'icon' => ['bad'], 'content' => '<strong>Texto</strong><script>bad()</script>']]]);
$check($clean['type'] === 'products' && $clean['items'][0]['icon'] === 'spark' && !str_contains($clean['items'][0]['content'], '<script>'), 'Section imports sanitize malformed values and HTML');
$export = AGF\Admin::export_data();
$export['settings']['brand_name'] = 'AGF Garage';
$export['settings']['automatic_updates'] = 1;
$result = AGF\Admin::import_data($export);
$check($result === true && count(AGF\Sections::all(false)) === 7 && AGF\Settings::get('brand_name') === 'AGF Garage', 'Configuration export/import updates matching sections without duplication');
$check(is_wp_error(AGF\Admin::import_data(['format' => 'invalid'])), 'Invalid configuration format is rejected');

$cat = wp_insert_term('Lavagem', 'product_cat', ['slug' => 'lavagem']);
$cat_id = is_wp_error($cat) ? (int) get_term_by('slug', 'lavagem', 'product_cat')->term_id : (int) $cat['term_id'];
$brand_tax = AGF\Products::brand_taxonomy();
$check((bool) $brand_tax, 'WooCommerce brand taxonomy is detected');
$brand = wp_insert_term('Vonixx', $brand_tax, ['slug' => 'vonixx']);
$brand_id = is_wp_error($brand) ? (int) get_term_by('slug', 'vonixx', $brand_tax)->term_id : (int) $brand['term_id'];
$make = static function (string $name, string $price, string $status = 'publish', string $visibility = 'visible') use ($cat_id, $brand_tax, $brand_id) {
    $p = new WC_Product_Simple();
    $p->set_name($name); $p->set_regular_price($price); $p->set_status($status); $p->set_catalog_visibility($visibility);
    $p->set_manage_stock(true); $p->set_stock_quantity(10); $p->set_category_ids([$cat_id]); $p->save();
    wp_set_object_terms($p->get_id(), [$brand_id], $brand_tax);
    return $p;
};
$a = $make('AGF Shampoo A', '49.90');
$b = $make('AGF Shampoo B', '29.90');
$hidden = $make('AGF Shampoo secreto', '9.90', 'publish', 'hidden');
$draft = $make('AGF Shampoo rascunho', '9.90', 'draft');
$out = $make('AGF Shampoo esgotado', '9.90'); $out->set_stock_quantity(0); $out->save();
$variable = new WC_Product_Variable(); $variable->set_name('AGF variável'); $variable->set_status('publish'); $variable->save();
$variation = new WC_Product_Variation(); $variation->set_parent_id($variable->get_id()); $variation->set_regular_price('75.00'); $variation->save();
WC_Product_Variable::sync($variable->get_id());
$variable = wc_get_product($variable->get_id());
$curated = AGF\Products::query(['source' => 'curated', 'product_ids' => [$b->get_id(), $hidden->get_id(), $a->get_id(), $draft->get_id(), $out->get_id()], 'limit' => 8]);
$check(array_map(static fn($p) => $p->get_id(), $curated) === [$b->get_id(), $a->get_id()], 'Curated products preserve order and exclude hidden, draft and unavailable products');
$category = AGF\Products::query(['source' => 'category', 'category_ids' => [$cat_id]]);
$check(in_array($a->get_id(), wp_list_pluck($category, 'id'), true) || in_array($a->get_id(), array_map(static fn($p) => $p->get_id(), $category), true), 'Category selection reads actual WooCommerce products');
$brands = AGF\Products::query(['source' => 'brand', 'brand_ids' => [$brand_id]]);
$check(in_array($a->get_id(), array_map(static fn($p) => $p->get_id(), $brands), true), 'Brand selection reads actual WooCommerce taxonomy');
$a->set_sale_price('39.90'); $a->save(); wc_delete_product_transients($a->get_id());
$promos = AGF\Products::query(['source' => 'on_sale']);
$check(in_array($a->get_id(), array_map(static fn($p) => $p->get_id(), $promos), true), 'Sale section uses genuine WooCommerce sale prices');
$a->set_total_sales(20); $a->save();
$popular = AGF\Products::query(['source' => 'best_selling']);
$check($popular && $popular[0]->get_id() === $a->get_id(), 'Best-selling selection respects actual sales totals');
$found = array_map(static fn($p) => $p->get_id(), AGF\Products::public_search('AGF Shampoo', 20));
$check(in_array($a->get_id(), $found, true) && !in_array($hidden->get_id(), $found, true) && !in_array($draft->get_id(), $found, true), 'Public search never exposes hidden or draft products');
$data = AGF\Products::data($variable);
$check(!$data['can_add'], 'Variable products require native variation selection');
$settings = AGF\Settings::all(); $settings['guide_lavagem'] = [$b->get_id(), $a->get_id()]; update_option('agf_settings', $settings);
$guide = AGF\Products::guide_products('lavagem');
$check(array_map(static fn($p) => $p->get_id(), $guide) === [$b->get_id(), $a->get_id()], 'Guide uses configured products in selected order');
$check(AGF\Products::guide_products('invalid') === [], 'Guide rejects unknown objectives');

if (!WC()->cart) { wc_load_cart(); }
$key = WC()->cart->add_to_cart($a->get_id(), 2);
$check((bool) $key && AGF\Cart::count() === 2, 'Native WooCommerce cart adds actual products');
ob_start(); AGF\Cart::render(); $html = ob_get_clean();
$check(str_contains($html, 'AGF Shampoo A') && str_contains($html, $key), 'Mini-cart displays the real WooCommerce session');
$fragments = AGF\Cart::fragments([]);
$check(isset($fragments['#agf-mini-cart'], $fragments['span.agf-cart-count']), 'WooCommerce fragments refresh drawer and all cart badges');
WC()->cart->empty_cart();

$original_settings = AGF\Settings::all();
$other = array_values(array_filter(array_keys(wp_get_themes()), static fn($slug) => $slug !== 'agf'))[0] ?? '';
$style = get_theme_root() . '/agf/style.css'; $original_style = file_get_contents($style);
if ($other) {
    switch_theme($other);
    file_put_contents($style, str_replace('Version: ' . AGF_VERSION, 'Version: 0.9.0', $original_style)); wp_clean_themes_cache(true);
    $result = AGF\Theme_Installer::sync(false);
    $check($result === true && wp_get_theme('agf')->get('Version') === AGF_VERSION && get_stylesheet() === $other, 'Bundled theme update preserves a separately selected theme');
    $check(AGF\Settings::all() === $original_settings, 'Theme update preserves database settings');
    $check(is_readable(get_theme_root() . '/agf/assets/css/commerce.css') && is_readable(get_theme_root() . '/agf/theme.json'), 'Theme synchronization includes commerce styles and block design tokens');
}
file_put_contents($style, str_replace('AGF Managed: yes', 'AGF Managed: no', $original_style)); wp_clean_themes_cache(true);
$result = AGF\Theme_Installer::sync(false);
$check(is_wp_error($result) && $result->get_error_code() === 'agf_theme_unmanaged', 'Installer protects an unrelated theme named agf');
file_put_contents($style, $original_style); wp_clean_themes_cache(true); AGF\Theme_Installer::sync(true);
$hero = AGF\Sections::first('hero');
$check($hero['title'] === 'SEU CARRO.' && $hero['accent'] === 'OUTRO NÍVEL.', 'Approved hero copy remains intact');
$tokens_settings = AGF\Settings::all(); $tokens_settings['primary_color'] = '#123abc'; update_option('agf_settings', $tokens_settings);
$tokens = AGF\Commerce::theme_tokens(new WP_Theme_JSON_Data(['version' => 3]));
$palette = $tokens->get_data()['settings']['color']['palette'];
$palette = $palette['theme'] ?? $palette;
$check(in_array('#123abc', array_column($palette, 'color'), true), 'Block design tokens reflect the identity configured in the plugin');

foreach (wc_get_products(['limit' => -1]) as $p) { $p->delete(true); }
wp_delete_post($draft->get_id(), true);
update_option('agf_settings', AGF\Settings::defaults());
return ['passed' => count($checks), 'checks' => $checks, 'wordpress' => get_bloginfo('version'), 'woocommerce' => WC_VERSION, 'php' => PHP_VERSION];
