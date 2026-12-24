<?php
defined('ABSPATH') || exit;
get_header();
?>
<main id="main" class="wrap agf-woocommerce-main">
<?php if (is_singular('product')) : ?>
    <?php woocommerce_breadcrumb(); ?>
    <?php while (have_posts()) : the_post(); wc_get_template_part('content', 'single-product'); endwhile; ?>
<?php else : ?>
    <?php woocommerce_breadcrumb(); ?>
    <?php if (is_product_taxonomy() && class_exists('AGF\\Commerce')) : AGF\Commerce::category_header(); else : ?>
    <div class="section-heading agf-shop-heading"><div><p class="eyebrow blue"><?php echo esc_html(class_exists('AGF\\Settings') ? AGF\Settings::get('shop_kicker') : 'ENCONTRE SEU PRÓXIMO CUIDADO.'); ?></p><h1><?php if (isset($_GET['agf_favorites'])) : ?>Seus favoritos<?php else : woocommerce_page_title(); endif; ?></h1><?php if (class_exists('AGF\\Settings') && !is_product_taxonomy()) : ?><p><?php echo esc_html(AGF\Settings::get('shop_description')); ?></p><?php endif; do_action('woocommerce_archive_description'); ?></div></div>
    <?php endif; ?>
    <button type="button" class="mobile-filter-toggle" data-toggle-filters aria-controls="agf-shop-filters" aria-expanded="false">Filtrar produtos</button>
    <div class="shop-layout">
        <?php if (class_exists('AGF\\Frontend')) { AGF\Frontend::template('shop-filters'); } ?>
        <div class="agf-shop-results">
            <?php if (woocommerce_product_loop()) : ?>
                <?php do_action('woocommerce_before_shop_loop'); ?>
                <?php woocommerce_product_loop_start(); ?>
                <?php if (wc_get_loop_prop('total')) : while (have_posts()) : the_post(); do_action('woocommerce_shop_loop'); $agf_product = wc_get_product(get_the_ID()); if (class_exists('AGF\\Products')) { AGF\Products::card($agf_product, 'li'); } else { wc_get_template_part('content', 'product'); } endwhile; endif; ?>
                <?php woocommerce_product_loop_end(); do_action('woocommerce_after_shop_loop'); ?>
            <?php else : ?>
                <?php do_action('woocommerce_no_products_found'); ?><a class="button primary" href="<?php echo esc_url(wc_get_page_permalink('shop')); ?>">Explorar todos os produtos</a>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>
</main>
<?php get_footer(); ?>
