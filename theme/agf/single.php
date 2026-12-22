<?php defined('ABSPATH') || exit; get_header(); ?>
<main id="main" class="wrap section agf-page-content agf-article-page">
<?php if (have_posts()) : while (have_posts()) : the_post(); ?><article <?php post_class(); ?>><p class="eyebrow blue">DENTRO DA GARAGEM</p><h1><?php the_title(); ?></h1><?php if (has_post_thumbnail()) { the_post_thumbnail('large'); } the_content(); wp_link_pages(); ?></article><?php endwhile; endif; ?>
</main>
<?php get_footer(); ?>
