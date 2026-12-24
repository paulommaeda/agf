<?php defined('ABSPATH') || exit; ?>
<section class="agf-category-heading<?php echo $image_id ? ' has-image' : ''; ?>" aria-labelledby="agf-category-title">
    <div class="agf-category-copy"><p class="eyebrow"><?php echo esc_html(\AGF\Settings::get('category_kicker')); ?></p><h1 id="agf-category-title"><?php echo esc_html($term->name); ?></h1><div class="agf-category-description"><?php do_action('woocommerce_archive_description'); ?></div><span class="agf-category-signature"><?php echo \AGF\Frontend::icon('spark'); ?>Seleção AGF Garage</span></div>
    <?php if ($image_id) : ?><div class="agf-category-image"><?php echo wp_kses_post(wp_get_attachment_image($image_id, 'large', false, ['alt' => $term->name])); ?></div><?php endif; ?>
</section>
<?php if ($children) : ?><nav class="agf-subcategories" aria-label="Subcategorias de <?php echo esc_attr($term->name); ?>"><?php foreach ($children as $child) : $url = get_term_link($child); if (is_wp_error($url)) { continue; } ?><a href="<?php echo esc_url($url); ?>"><?php echo esc_html($child->name); ?><span><?php echo \AGF\Frontend::icon('plus'); ?></span></a><?php endforeach; ?></nav><?php endif; ?>
