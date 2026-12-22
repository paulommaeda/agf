<?php
namespace AGF;

defined('ABSPATH') || exit;

final class Cart
{
    public static function boot(): void
    {
        add_filter('woocommerce_add_to_cart_fragments', [self::class, 'fragments']);
        foreach (['agf_cart_quantity' => 'quantity', 'agf_add_combo' => 'combo'] as $action => $method) {
            add_action('wp_ajax_' . $action, [self::class, $method]);
            add_action('wp_ajax_nopriv_' . $action, [self::class, $method]);
        }
    }

    public static function count(): int
    {
        return function_exists('WC') && WC()->cart ? WC()->cart->get_cart_contents_count() : 0;
    }

    public static function render(): void
    {
        echo '<div id="agf-mini-cart">';
        if (function_exists('WC') && WC()->cart) { include AGF_PATH . 'templates/mini-cart.php'; }
        else { echo '<p class="cart-summary-note">O carrinho estará disponível assim que a loja estiver configurada.</p>'; }
        echo '</div>';
    }

    public static function fragments(array $fragments): array
    {
        ob_start(); self::render(); $fragments['#agf-mini-cart'] = ob_get_clean();
        $fragments['span.agf-cart-count'] = '<span class="cart-count agf-cart-count">' . esc_html((string) self::count()) . '</span>';
        return $fragments;
    }

    private static function prepare(): void
    {
        if (!check_ajax_referer('agf_cart', 'nonce', false)) { wp_send_json_error(['message' => 'Atualize a página e tente novamente.'], 403); }
        if (!Products::available()) { wp_send_json_error(['message' => 'A loja não está disponível no momento.'], 400); }
        if (!WC()->cart) { wc_load_cart(); }
        if (!WC()->cart) { wp_send_json_error(['message' => 'Não foi possível iniciar o carrinho.'], 400); }
    }

    private static function result(): void
    {
        WC()->cart->calculate_totals();
        WC()->cart->set_session();
        wp_send_json_success(['fragments' => self::fragments([]), 'count' => self::count()]);
    }

    public static function quantity(): void
    {
        self::prepare();
        $key = isset($_POST['key']) && is_string($_POST['key']) ? sanitize_text_field(wp_unslash($_POST['key'])) : '';
        $qty = isset($_POST['quantity']) && is_scalar($_POST['quantity']) ? filter_var($_POST['quantity'], FILTER_VALIDATE_INT) : false;
        if (!preg_match('/^[a-zA-Z0-9_-]{1,80}$/', $key) || $qty === false || $qty < 0 || $qty > 999) { wp_send_json_error(['message' => 'Quantidade ou item inválido.'], 400); }
        $item = WC()->cart->get_cart_item($key);
        if (!$item || empty($item['data'])) { wp_send_json_error(['message' => 'Esse item não está mais no carrinho.'], 404); }
        $product = $item['data'];
        if ($qty > 0 && $product->is_sold_individually() && $qty > 1) { wp_send_json_error(['message' => 'Este produto é vendido individualmente.'], 400); }
        if ($qty > 0 && (!$product->is_purchasable() || !$product->is_in_stock())) { wp_send_json_error(['message' => 'O produto não está disponível para compra.'], 400); }
        $max = $product->get_max_purchase_quantity();
        $stock_id = $product->get_stock_managed_by_id();
        $quantities = WC()->cart->get_cart_item_quantities();
        $total_requested = ($quantities[$stock_id] ?? $item['quantity']) - $item['quantity'] + $qty;
        if ($qty > 0 && !$product->has_enough_stock($total_requested)) { wp_send_json_error(['message' => 'A quantidade solicitada ultrapassa o estoque disponível.'], 400); }
        if ($qty > 0 && $max > -1 && $qty > $max) { wp_send_json_error(['message' => 'A quantidade solicitada ultrapassa o estoque disponível.'], 400); }
        if (!apply_filters('woocommerce_update_cart_validation', true, $key, $item, $qty)) { wp_send_json_error(['message' => 'Não foi possível atualizar essa quantidade. Confira as condições do produto.'], 400); }
        if ($qty === 0) { WC()->cart->remove_cart_item($key); }
        else { WC()->cart->set_quantity($key, $qty); }
        self::result();
    }

    public static function combo(): void
    {
        self::prepare();
        $goal = isset($_POST['goal']) && is_string($_POST['goal']) ? sanitize_key(wp_unslash($_POST['goal'])) : '';
        $products = Products::guide_products($goal);
        if (!$products) { wp_send_json_error(['message' => 'A combinação não está disponível. Converse com a AGF para receber uma indicação.'], 400); }
        foreach ($products as $p) {
            if (!$p->is_type('simple') || !$p->is_purchasable() || !$p->is_in_stock()) { wp_send_json_error(['message' => 'Abra o produto para selecionar as opções antes de adicionar ao carrinho.'], 400); }
        }
        $before = WC()->cart->get_cart();
        try {
            foreach ($products as $product) {
                $id = $product->get_id();
                if (!apply_filters('woocommerce_add_to_cart_validation', true, $id, 1) || !WC()->cart->add_to_cart($id, 1)) {
                    throw new \RuntimeException('Um produto da combinação não pôde ser adicionado. Confira as opções e o estoque.');
                }
            }
        } catch (\Throwable $error) {
            // Restaura apenas as quantidades alteradas por esta solicitação.
            foreach (WC()->cart->get_cart() as $key => $item) {
                if (!isset($before[$key])) { WC()->cart->remove_cart_item($key); }
                elseif ($item['quantity'] !== $before[$key]['quantity']) { WC()->cart->set_quantity($key, $before[$key]['quantity'], false); }
            }
            WC()->cart->calculate_totals();
            wp_send_json_error(['message' => wp_strip_all_tags($error->getMessage())], 400);
        }
        self::result();
    }
}
