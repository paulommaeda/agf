<?php defined('ABSPATH') || exit; ?>
<a class="skip-link" href="#main">Pular para o conteúdo</a>
<?php if (\AGF\Settings::get('show_topbar')) : ?><div class="topline"><div class="wrap"><span><?php echo esc_html(\AGF\Settings::get('topbar_left')); ?></span><span><?php echo esc_html(\AGF\Settings::get('topbar_right')); ?></span></div></div><?php endif; ?>
<header class="site-header">
    <div class="wrap header-main">
        <button type="button" class="icon-button mobile-menu-button" aria-label="Abrir menu" data-open-menu><?php echo \AGF\Frontend::icon('menu'); ?></button>
        <a class="logo" href="<?php echo esc_url(home_url('/')); ?>" aria-label="<?php echo esc_attr(\AGF\Settings::get('brand_name') . ', início'); ?>"><img src="<?php echo esc_url(\AGF\Settings::image((int) \AGF\Settings::get('logo_id'), 'logo.svg')); ?>" alt="<?php echo esc_attr(\AGF\Settings::get('brand_name')); ?>" width="140" height="76"></a>
        <form class="search" role="search" id="agf-search-form" action="<?php echo esc_url(home_url('/')); ?>" method="get">
            <?php echo \AGF\Frontend::icon('search'); ?><input type="hidden" name="post_type" value="product"><input id="agf-search" name="s" type="search" placeholder="<?php echo esc_attr(\AGF\Settings::get('search_placeholder')); ?>" aria-label="Buscar produtos" aria-controls="agf-search-results" aria-expanded="false" autocomplete="off" value="<?php echo esc_attr(is_search() ? get_search_query() : ''); ?>"><button type="submit" class="agf-search-submit" aria-label="Buscar">Buscar</button><div class="search-results" id="agf-search-results" hidden></div>
        </form>
        <?php if (\AGF\Settings::whatsapp_url()) : ?><a class="header-support" href="<?php echo esc_url(\AGF\Settings::whatsapp_url()); ?>" target="_blank" rel="noopener"><?php echo \AGF\Frontend::icon('chat'); ?><span><?php echo esc_html(\AGF\Settings::get('support_kicker')); ?><strong><?php echo esc_html(\AGF\Settings::get('support_label')); ?></strong></span></a><?php endif; ?>
        <?php if (\AGF\Settings::get('show_favorites')) : ?><a class="icon-button favorite-button" aria-label="Ver favoritos" data-favorites href="<?php echo esc_url(add_query_arg('agf_favorites', '', \AGF\Products::shop_url())); ?>"><?php echo \AGF\Frontend::icon('heart'); ?></a><?php endif; ?>
        <?php if (\AGF\Products::available()) : ?><a class="icon-button cart-button" aria-label="Abrir carrinho" <?php if (!\AGF\Commerce::kind()) : ?>data-open-cart <?php endif; ?>href="<?php echo esc_url(wc_get_cart_url()); ?>"><?php echo \AGF\Frontend::icon('bag'); ?><span class="cart-count agf-cart-count"><?php echo esc_html(\AGF\Cart::count()); ?></span></a><?php endif; ?>
    </div>
    <nav class="desktop-nav wrap" aria-label="Navegação principal"><?php \AGF\Frontend::navigation(); ?></nav>
</header>
