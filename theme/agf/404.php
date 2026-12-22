<?php defined('ABSPATH') || exit; get_header(); ?>
<main id="main" class="wrap section agf-page-content"><p class="eyebrow blue">VAMOS ENCONTRAR OUTRO CAMINHO.</p><h1>Essa página não está na garagem.</h1><p>Explore os produtos ou volte para o início.</p><a class="button primary" href="<?php echo esc_url(class_exists('AGF\\Products') ? AGF\Products::shop_url() : home_url('/')); ?>">Explorar a garagem</a></main>
<?php get_footer(); ?>
