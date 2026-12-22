<?php defined('ABSPATH') || exit; $items = \AGF\Frontend::editorial_items($s); if (!$items) { return; } ?>
<section class="section wrap editorial-section" id="agf-section-<?php echo (int) $section_id; ?>"><div class="section-heading"><div><p class="eyebrow blue"><?php echo esc_html($s['kicker']); ?></p><h2><?php echo esc_html($s['title']); ?></h2></div><p><?php echo \AGF\Frontend::lines($s['description']); ?></p></div><div class="editorial-grid">
<?php foreach ($items as $index => $item) :
    $class = ['editorial-main', 'editorial-blue', 'editorial-gray'][$index] ?? 'editorial-gray';
    $tag = !empty($item['url']) || !empty($item['post_id']) ? 'a' : 'button';
    $template_id = 'agf-article-' . $section_id . '-' . $index;
    ?>
    <<?php echo $tag; ?> class="editorial-card <?php echo esc_attr($class); ?>" <?php if ($tag === 'a') : ?>href="<?php echo esc_url(\AGF\Products::item_url($item)); ?>"<?php else : ?>type="button" data-article="<?php echo esc_attr($template_id); ?>" data-title="<?php echo esc_attr($item['label']); ?>"<?php endif; ?>>
        <?php if ($index === 0) : ?><div class="editorial-image car-image"<?php if (!empty($item['image_id'])) : ?> style="background-image:linear-gradient(0deg,#050b15,#050b1550),url('<?php echo esc_url(\AGF\Settings::image((int) $item['image_id'])); ?>')"<?php endif; ?>></div><?php else : ?><span class="editorial-big-icon"><?php echo \AGF\Frontend::icon($item['icon']); ?></span><?php endif; ?>
        <div class="editorial-body"><span class="article-tag"><?php echo esc_html($item['kicker']); ?></span><h3><?php echo \AGF\Frontend::lines($item['label']); ?></h3><p><?php echo \AGF\Frontend::lines($item['description']); ?></p><span class="article-link">Saiba mais <?php echo \AGF\Frontend::icon('plus'); ?></span></div>
    </<?php echo $tag; ?>>
    <?php if ($tag === 'button') : ?><template id="<?php echo esc_attr($template_id); ?>"><?php if (!empty($item['content'])) : echo wp_kses_post($item['content']); else : ?><p><?php echo \AGF\Frontend::lines($item['description']); ?></p><p>Uma boa escolha começa por identificar a superfície e o objetivo do cuidado. Consulte o rótulo e as orientações do fabricante para verificar a indicação, o modo de uso e a compatibilidade de cada produto.</p><p>A equipe da AGF pode ajudar você a encontrar os produtos para o próximo passo.</p><?php endif; ?><a class="button primary" href="<?php echo esc_url(\AGF\Products::shop_url()); ?>">Explorar produtos</a></template><?php endif; ?>
<?php endforeach; ?>
</div></section>
