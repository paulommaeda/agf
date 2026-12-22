<?php defined('ABSPATH') || exit; get_header(); ?>
<main id="main">
<?php if (class_exists('AGF\\Sections')) : AGF\Sections::render(); else : ?>
<section class="section wrap agf-page-content"><h1><?php bloginfo('name'); ?></h1><?php if (have_posts()) : while (have_posts()) : the_post(); the_content(); endwhile; endif; ?></section>
<?php endif; ?>
</main>
<?php get_footer(); ?>
