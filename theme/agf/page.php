<?php defined('ABSPATH') || exit; get_header(); ?>
<?php if (class_exists('AGF\\Commerce') && AGF\Commerce::kind()) : AGF\Commerce::page(); else : ?>
<main id="main" class="wrap section agf-page-content">
<?php if (have_posts()) : while (have_posts()) : the_post(); ?><article <?php post_class(); ?>><h1><?php the_title(); ?></h1><?php the_content(); wp_link_pages(); ?></article><?php endwhile; endif; ?>
</main>
<?php endif; ?>
<?php get_footer(); ?>
