<?php defined('ABSPATH') || exit; get_header(); ?>
<main id="main" class="wrap section agf-page-content">
    <?php if (is_archive()) : ?><h1><?php the_archive_title(); ?></h1><?php elseif (is_search()) : ?><h1>Resultados para: <?php echo esc_html(get_search_query()); ?></h1><?php endif; ?>
    <?php if (have_posts()) : while (have_posts()) : the_post(); ?>
        <article <?php post_class(); ?>><h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2><?php the_excerpt(); ?></article>
    <?php endwhile; the_posts_pagination(); else : ?><p>Nenhum conteúdo encontrado.</p><?php endif; ?>
</main>
<?php get_footer(); ?>
