<?php defined('ABSPATH') || exit; ?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head><meta charset="<?php bloginfo('charset'); ?>"><meta name="viewport" content="width=device-width,initial-scale=1"><?php wp_head(); ?></head>
<body <?php body_class('agf-store'); ?>>
<?php wp_body_open(); ?>
<?php if (class_exists('AGF\\Frontend')) : AGF\Frontend::template('header'); else : ?>
<header class="site-header"><div class="wrap header-main"><a href="<?php echo esc_url(home_url('/')); ?>"><?php bloginfo('name'); ?></a></div></header>
<?php endif; ?>
