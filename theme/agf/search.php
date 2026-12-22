<?php
defined('ABSPATH') || exit;
if (function_exists('woocommerce_product_loop') && get_query_var('post_type') === 'product') {
    require __DIR__ . '/woocommerce.php';
} else {
    require __DIR__ . '/index.php';
}
