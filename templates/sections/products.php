<?php
defined('ABSPATH') || exit;
$products = \AGF\Products::query($s);
if (!$products && !current_user_can('manage_options')) { return; }
$brands = [];
foreach ($products as $p) { foreach (\AGF\Products::brands($p) as $term) { $brands[$term->slug] = $term->name; } }
?>
<section class="section products-section agf-tone-<?php echo esc_attr($s['tone']); ?>" id="agf-section-<?php echo (int) $section_id; ?>"><div class="wrap"><div class="section-heading"><div><p class="eyebrow blue"><?php echo esc_html($s['kicker']); ?></p><h2><?php echo esc_html($s['title']); ?></h2></div><a class="text-button" href="<?php echo esc_url(\AGF\Products::shop_url()); ?>">Explorar catálogo <?php echo \AGF\Frontend::icon('plus'); ?></a></div>
    <?php if ($s['brand_tabs'] && $brands) : ?><div class="product-tabs" role="group" aria-label="Filtrar seleção por marca"><button type="button" class="active" data-home-brand="" aria-pressed="true">Todos</button><?php foreach ($brands as $slug => $name) : ?><button type="button" data-home-brand="<?php echo esc_attr($slug); ?>" aria-pressed="false"><?php echo esc_html($name); ?></button><?php endforeach; ?></div><?php endif; ?>
    <div class="product-grid agf-columns-<?php echo (int) $s['columns']; ?>"><?php foreach ($products as $product) { \AGF\Products::card($product); } ?></div>
    <?php if (!$products && current_user_can('manage_options')) : ?><div class="agf-editor-hint">Selecione os produtos desta vitrine no painel AGF. Apenas administradores veem esta orientação. <a href="<?php echo esc_url(get_edit_post_link($section_id)); ?>">Configurar vitrine</a></div><?php endif; ?>
</div></section>
