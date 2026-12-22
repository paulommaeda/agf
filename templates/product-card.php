<?php
defined('ABSPATH') || exit;
$brands = \AGF\Products::brands($product);
$brand_names = wp_list_pluck($brands, 'name');
$brand_slugs = wp_list_pluck($brands, 'slug');
$categories = get_the_terms($product->get_id(), 'product_cat');
$category = is_array($categories) && $categories ? $categories[0]->name : '';
$subtitle = (string) $product->get_meta('_agf_subtitle');
$volume = (string) $product->get_meta('_agf_volume');
if (!$volume) { $volume = $product->get_attribute('pa_volume') ?: $product->get_attribute('volume'); }
$can_ajax = $product->is_type('simple') && $product->is_purchasable() && $product->is_in_stock();
$classes = 'product-card product type-' . sanitize_html_class($product->get_type());
?>
<<?php echo $tag; ?> class="<?php echo esc_attr($classes); ?>" data-product-id="<?php echo esc_attr($product->get_id()); ?>" data-brands="<?php echo esc_attr(implode(' ', $brand_slugs)); ?>">
    <?php if ($category) : ?><span class="product-tag"><?php echo esc_html($category); ?></span><?php endif; ?>
    <?php if (\AGF\Settings::get('show_favorites')) : ?><button type="button" class="product-favorite" data-favorite="<?php echo esc_attr($product->get_id()); ?>" aria-label="<?php echo esc_attr('Salvar ' . $product->get_name() . ' nos favoritos'); ?>" aria-pressed="false"><?php echo \AGF\Frontend::icon('heart'); ?></button><?php endif; ?>
    <a class="product-image-button" href="<?php echo esc_url($product->get_permalink()); ?>" aria-label="<?php echo esc_attr('Ver ' . $product->get_name()); ?>"><?php echo wp_kses_post($product->get_image('woocommerce_thumbnail', ['loading' => 'lazy', 'decoding' => 'async'])); ?></a>
    <div class="product-details">
        <?php if ($brand_names && \AGF\Settings::get('show_brand')) : ?><div class="product-brand"><?php echo esc_html(implode(' / ', $brand_names)); ?></div><?php endif; ?>
        <a class="product-title" href="<?php echo esc_url($product->get_permalink()); ?>"><?php if ($subtitle) : ?><span><?php echo esc_html($subtitle); ?></span><?php endif; ?><?php echo esc_html($product->get_name()); ?></a>
        <?php if ($volume) : ?><p class="product-size"><?php echo esc_html($volume); ?></p><?php endif; ?>
        <div class="product-price"><?php echo wp_kses_post($product->get_price_html() ?: '<span>Consulte</span>'); ?></div>
        <?php if (\AGF\Settings::get('price_caption')) : ?><span class="credit-price"><?php echo esc_html(\AGF\Settings::get('price_caption')); ?></span><?php endif; ?>
        <a href="<?php echo esc_url($product->add_to_cart_url()); ?>" class="add-button <?php echo $can_ajax ? 'add_to_cart_button ajax_add_to_cart product_type_simple' : ''; ?>" data-quantity="1" data-product_id="<?php echo esc_attr($product->get_id()); ?>" data-product_sku="<?php echo esc_attr($product->get_sku()); ?>" aria-label="<?php echo esc_attr(wp_strip_all_tags($product->add_to_cart_description())); ?>" rel="nofollow"><?php echo esc_html($can_ajax ? 'Adicionar' : $product->add_to_cart_text()); ?><?php echo \AGF\Frontend::icon('plus'); ?></a>
    </div>
</<?php echo $tag; ?>>
