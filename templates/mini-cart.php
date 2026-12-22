<?php defined('ABSPATH') || exit; ?>
<?php if (WC()->cart->is_empty()) : ?>
<div class="cart-empty"><?php echo \AGF\Frontend::icon('bag'); ?><h3>Uma garagem de possibilidades.</h3><p>Escolha os produtos para o próximo cuidado com seu carro.</p><a class="button primary" href="<?php echo esc_url(\AGF\Products::shop_url()); ?>">Explorar produtos</a></div>
<?php else : ?>
<div class="cart-items">
<?php foreach (WC()->cart->get_cart() as $key => $item) :
    $p = apply_filters('woocommerce_cart_item_product', $item['data'], $item, $key);
    if (!$p || !$p->exists() || $item['quantity'] <= 0 || !apply_filters('woocommerce_widget_cart_item_visible', true, $item, $key)) { continue; }
    $url = $p->is_visible() ? $p->get_permalink($item) : '';
    $name = apply_filters('woocommerce_cart_item_name', $p->get_name(), $item, $key);
    ?>
    <article class="cart-item">
        <?php echo wp_kses_post($p->get_image('woocommerce_thumbnail')); ?>
        <div><h3><?php if ($url) : ?><a href="<?php echo esc_url($url); ?>"><?php echo wp_kses_post($name); ?></a><?php else : echo wp_kses_post($name); endif; ?></h3>
            <?php echo wp_kses_post(wc_get_formatted_cart_item_data($item)); ?>
            <p><?php echo wp_kses_post(WC()->cart->get_product_subtotal($p, $item['quantity'])); ?></p>
            <div class="quantity-control"><button type="button" data-cart-quantity="<?php echo esc_attr($key); ?>" data-value="<?php echo esc_attr(max(0, $item['quantity'] - 1)); ?>" aria-label="<?php echo esc_attr('Diminuir quantidade de ' . wp_strip_all_tags($name)); ?>"><?php echo \AGF\Frontend::icon('minus'); ?></button><span aria-live="polite"><?php echo esc_html($item['quantity']); ?></span><button type="button" data-cart-quantity="<?php echo esc_attr($key); ?>" data-value="<?php echo esc_attr($item['quantity'] + 1); ?>" aria-label="<?php echo esc_attr('Aumentar quantidade de ' . wp_strip_all_tags($name)); ?>"><?php echo \AGF\Frontend::icon('plus'); ?></button></div>
        </div>
        <button class="remove-item" type="button" data-cart-quantity="<?php echo esc_attr($key); ?>" data-value="0" aria-label="<?php echo esc_attr('Remover ' . wp_strip_all_tags($name)); ?>"><?php echo \AGF\Frontend::icon('close'); ?></button>
    </article>
<?php endforeach; ?>
</div>
<div class="cart-total"><span>Subtotal</span><strong><?php echo wp_kses_post(WC()->cart->get_cart_subtotal()); ?></strong></div>
<p class="cart-summary-note">Frete, descontos e condições de pagamento são calculados na finalização da compra.</p>
<a class="button primary" href="<?php echo esc_url(wc_get_checkout_url()); ?>">Finalizar compra</a>
<a class="button agf-button-secondary" href="<?php echo esc_url(wc_get_cart_url()); ?>">Ver carrinho</a>
<?php endif; ?>
