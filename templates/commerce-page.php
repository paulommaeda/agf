<?php defined('ABSPATH') || exit; ?>
<main id="main" class="agf-commerce-page agf-commerce-<?php echo esc_attr($kind); ?>">
    <section class="agf-flow-heading">
        <div class="wrap">
            <nav class="agf-flow-breadcrumb" aria-label="Caminho da página"><a href="<?php echo esc_url(home_url('/')); ?>">Início</a><span aria-hidden="true">/</span><a href="<?php echo esc_url(\AGF\Products::shop_url()); ?>">Loja</a><span aria-hidden="true">/</span><span><?php echo esc_html($kind === 'cart' ? 'Carrinho' : ($kind === 'confirmation' ? 'Pedido' : 'Finalização')); ?></span></nav>
            <div class="agf-flow-heading-row"><div><p class="eyebrow"><?php echo esc_html(\AGF\Settings::get($prefix . '_kicker')); ?></p><h1><?php echo esc_html($title); ?></h1><p class="agf-flow-intro"><?php echo esc_html($intro); ?></p></div><a class="agf-back-to-shop" href="<?php echo esc_url(\AGF\Products::shop_url()); ?>"><?php echo \AGF\Frontend::icon('grid'); ?>Continuar comprando</a></div>
            <?php if (\AGF\Settings::get('show_purchase_steps')) : ?>
            <ol class="agf-purchase-steps" aria-label="Etapas da compra">
                <?php foreach (['cart' => ['Carrinho', wc_get_cart_url()], 'checkout' => ['Finalização', wc_get_checkout_url()], 'confirmation' => ['Confirmação', '']] as $step => [$label, $url]) : $active = $step === $kind || ($step === 'checkout' && $kind === 'payment'); ?>
                <li class="<?php echo $active ? 'is-current' : ''; ?>"<?php echo $active ? ' aria-current="step"' : ''; ?>><span class="agf-step-mark" aria-hidden="true"><?php echo \AGF\Frontend::icon($active ? 'check' : ($step === 'cart' ? 'bag' : ($step === 'checkout' ? 'user' : 'check'))); ?></span><?php if ($url && $step === 'cart') : ?><a href="<?php echo esc_url($url); ?>"><?php echo esc_html($label); ?></a><?php else : ?><span><?php echo esc_html($label); ?></span><?php endif; ?></li>
                <?php endforeach; ?>
            </ol>
            <?php endif; ?>
        </div>
    </section>
    <div class="wrap agf-commerce-body">
        <?php while (have_posts()) : the_post(); ?>
            <?php if (!post_password_required() && trim(get_the_content()) === '' && in_array($kind, ['cart', 'checkout'], true)) { echo do_shortcode('[woocommerce_' . $kind . ']'); } else { the_content(); } ?>
        <?php endwhile; ?>
        <div class="agf-purchase-aftercare"><div><?php echo \AGF\Frontend::icon('chat'); ?><div><h2><?php echo esc_html(\AGF\Settings::get('purchase_help_title')); ?></h2><p><?php echo esc_html(\AGF\Settings::get('purchase_help_text')); ?></p></div></div><?php if (\AGF\Settings::whatsapp_url()) : ?><a href="<?php echo esc_url(\AGF\Settings::whatsapp_url('Olá, AGF! Preciso de ajuda com meu pedido.')); ?>" target="_blank" rel="noopener">Falar com a AGF</a><?php endif; ?></div>
        <?php if (\AGF\Settings::get('purchase_note')) : ?><p class="agf-purchase-note"><?php echo esc_html(\AGF\Settings::get('purchase_note')); ?></p><?php endif; ?>
    </div>
</main>
