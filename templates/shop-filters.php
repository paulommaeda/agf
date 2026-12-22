<?php
defined('ABSPATH') || exit;
$categories = get_terms(['taxonomy' => 'product_cat', 'hide_empty' => true]);
$brands = \AGF\Frontend::brands();
$selected_cat = isset($_GET['product_cat']) && is_string($_GET['product_cat']) ? sanitize_title(wp_unslash($_GET['product_cat'])) : (is_product_category() ? get_queried_object()->slug : '');
$selected_brand = isset($_GET['agf_brand']) && is_scalar($_GET['agf_brand']) ? absint($_GET['agf_brand']) : (is_tax(\AGF\Products::brand_taxonomy()) ? get_queried_object_id() : 0);
?>
<aside class="shop-filters" id="agf-shop-filters" aria-label="Filtros de produtos"><h2>Refine sua busca</h2>
<form method="get" action="<?php echo esc_url(\AGF\Products::shop_url()); ?>">
    <?php if (is_search()) : ?><input type="hidden" name="s" value="<?php echo esc_attr(get_search_query()); ?>"><input type="hidden" name="post_type" value="product"><?php endif; ?>
    <label for="agf-category-filter">Categoria</label><select id="agf-category-filter" name="product_cat"><option value="">Todas</option><?php if (is_array($categories)) : foreach ($categories as $term) : ?><option value="<?php echo esc_attr($term->slug); ?>" <?php selected($selected_cat, $term->slug); ?>><?php echo esc_html($term->name); ?></option><?php endforeach; endif; ?></select>
    <?php if ($brands) : ?><label for="agf-brand-filter">Marca</label><select id="agf-brand-filter" name="agf_brand"><option value="">Todas</option><?php foreach ($brands as $term) : ?><option value="<?php echo esc_attr($term->term_id); ?>" <?php selected($selected_brand, $term->term_id); ?>><?php echo esc_html($term->name); ?></option><?php endforeach; ?></select><?php endif; ?>
    <div class="agf-price-filter"><label for="agf-min-price">Preço mínimo</label><input type="number" step="0.01" min="0" name="min_price" id="agf-min-price" value="<?php echo isset($_GET['min_price']) && is_scalar($_GET['min_price']) ? esc_attr(wc_format_decimal(wp_unslash($_GET['min_price']))) : ''; ?>"><label for="agf-max-price">Preço máximo</label><input type="number" step="0.01" min="0" name="max_price" id="agf-max-price" value="<?php echo isset($_GET['max_price']) && is_scalar($_GET['max_price']) ? esc_attr(wc_format_decimal(wp_unslash($_GET['max_price']))) : ''; ?>"></div>
    <?php if (isset($_GET['agf_favorites']) && is_scalar($_GET['agf_favorites'])) : ?><input type="hidden" name="agf_favorites" value="<?php echo esc_attr(implode(',', \AGF\Settings::ids(wp_unslash($_GET['agf_favorites']), 100))); ?>"><?php endif; ?>
    <button class="button primary" type="submit">Aplicar filtros</button><a class="text-button clear-filter" href="<?php echo esc_url(\AGF\Products::shop_url()); ?>">Limpar filtros</a>
</form>
<?php if (\AGF\Settings::whatsapp_url()) : ?><div class="filter-help"><?php echo \AGF\Frontend::icon('chat'); ?><strong>Ficou na dúvida?</strong><p>A gente ajuda na escolha.</p><a href="<?php echo esc_url(\AGF\Settings::whatsapp_url()); ?>" target="_blank" rel="noopener">Fale com a AGF</a></div><?php endif; ?>
</aside>
