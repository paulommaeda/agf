<?php
defined('ABSPATH') || exit;
global $product;
if (class_exists('AGF\\Products')) {
    AGF\Products::card($product, 'li');
} elseif ($product && $product->is_visible()) {
    echo '<li '; wc_product_class('', $product); echo '>';
    do_action('woocommerce_before_shop_loop_item');
    do_action('woocommerce_before_shop_loop_item_title');
    do_action('woocommerce_shop_loop_item_title');
    do_action('woocommerce_after_shop_loop_item_title');
    do_action('woocommerce_after_shop_loop_item');
    echo '</li>';
}
