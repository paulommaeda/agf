<?php defined('ABSPATH') || exit; get_header(); ?>
<main id="main" class="wrap section agf-page-content">
<?php if (have_posts()) : while (have_posts()) : the_post(); ?><article <?php post_class(); ?>><h1><?php the_title(); ?></h1><?php the_content(); wp_link_pages(); ?></article><?php endwhile; endif; ?>
</main>
<?php get_footer(); ?>
