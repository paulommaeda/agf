<?php defined('ABSPATH') || exit; ?>
<?php if (class_exists('AGF\\Frontend')) : AGF\Frontend::template('footer'); AGF\Frontend::template('dialogs'); else : ?>
<footer class="site-footer"><div class="wrap footer-bottom"><?php bloginfo('name'); ?></div></footer>
<?php endif; ?>
<?php wp_footer(); ?>
</body></html>
