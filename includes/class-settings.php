<?php
namespace AGF;

defined('ABSPATH') || exit;

final class Settings
{
    public static function fields(): array
    {
        return [
            'identity' => [
                'label' => 'Identidade visual',
                'fields' => [
                    'brand_name' => ['Nome da loja', 'text', 'AGF Garage'],
                    'tagline' => ['Assinatura da marca', 'textarea', 'A loja de quem leva a estética automotiva a sério.'],
                    'logo_id' => ['Logo no cabeçalho', 'media', 0],
                    'footer_logo_id' => ['Logo no rodapé', 'media', 0],
                    'primary_color' => ['Cor principal', 'color', '#007cf6'],
                    'dark_color' => ['Cor escura', 'color', '#090d14'],
                    'light_color' => ['Fundo claro', 'color', '#f5f7fa'],
                    'text_color' => ['Cor do texto', 'color', '#0a0e15'],
                    'content_width' => ['Largura máxima do conteúdo (px)', 'width', 1280],
                ],
            ],
            'header' => [
                'label' => 'Cabeçalho e navegação',
                'fields' => [
                    'show_topbar' => ['Exibir faixa superior', 'checkbox', 1],
                    'topbar_left' => ['Texto à esquerda da faixa', 'text', 'De Curitiba para quem é apaixonado por carro.'],
                    'topbar_right' => ['Texto à direita da faixa', 'text', 'Produtos de estética automotiva • Envio para todo o Brasil'],
                    'search_placeholder' => ['Texto da busca', 'text', 'Qual o próximo cuidado com seu carro?'],
                    'support_kicker' => ['Chamada do atendimento', 'text', 'Precisa de uma mão?'],
                    'support_label' => ['Botão de atendimento', 'text', 'Fale com a garagem'],
                    'show_favorites' => ['Exibir favoritos', 'checkbox', 1],
                    'show_guide' => ['Exibir guia de combinações', 'checkbox', 1],
                    'show_mobile_bar' => ['Exibir navegação inferior no celular', 'checkbox', 1],
                    'open_cart_after_add' => ['Abrir o carrinho após adicionar um produto', 'checkbox', 1],
                ],
            ],
            'contact' => [
                'label' => 'Contato e rodapé',
                'fields' => [
                    'whatsapp' => ['WhatsApp (com DDI e DDD)', 'phone', '5541989005740'],
                    'phone_label' => ['Telefone para exibição', 'text', '(41) 98900-5740'],
                    'email' => ['E-mail de atendimento', 'email', 'loja.agfgarage@gmail.com'],
                    'location' => ['Cidade e estado', 'text', 'Curitiba, Paraná'],
                    'address' => ['Endereço da loja', 'textarea', ''],
                    'company_document' => ['CNPJ para exibição', 'text', ''],
                    'business_hours' => ['Horário de atendimento', 'text', ''],
                    'instagram_url' => ['Instagram', 'url', ''],
                    'facebook_url' => ['Facebook', 'url', ''],
                    'tiktok_url' => ['TikTok', 'url', ''],
                    'footer_payment_text' => ['Informação de pagamento', 'textarea', 'Consulte as condições de pagamento na finalização da compra.'],
                    'footer_copyright' => ['Texto de direitos autorais', 'text', 'AGF Garage. Todos os direitos reservados.'],
                ],
            ],
            'store' => [
                'label' => 'Loja e catálogo',
                'fields' => [
                    'shop_kicker' => ['Chamada do catálogo', 'text', 'Encontre seu próximo cuidado.'],
                    'shop_description' => ['Descrição do catálogo', 'textarea', 'Produtos selecionados para cada etapa do cuidado com seu carro.'],
                    'category_kicker' => ['Chamada das páginas de categoria', 'text', 'CADA DETALHE MERECE O CUIDADO CERTO.'],
                    'show_category_image' => ['Exibir imagem cadastrada na categoria', 'checkbox', 1],
                    'show_subcategories' => ['Exibir navegação por subcategorias', 'checkbox', 1],
                    'price_caption' => ['Complemento do preço', 'text', ''],
                    'show_brand' => ['Exibir marca nos cards', 'checkbox', 1],
                    'hide_unavailable' => ['Ocultar produtos esgotados nas seleções automáticas da home', 'checkbox', 1],
                    'brand_taxonomy' => ['Taxonomia de marcas (opcional)', 'taxonomy', ''],
                    'products_per_page' => ['Produtos por página no catálogo', 'quantity', 12],
                    'guide_title' => ['Título do guia', 'text', 'Encontre sua combinação.'],
                    'guide_intro' => ['Introdução do resultado do guia', 'textarea', 'Uma seleção inicial para o seu objetivo. Confira a indicação dos produtos para as superfícies e o processo que você pretende realizar.'],
                    'guide_lavagem' => ['Guia: produtos de lavagem', 'products', []],
                    'guide_protecao' => ['Guia: produtos de proteção', 'products', []],
                    'guide_interior' => ['Guia: produtos para interior', 'products', []],
                    'guide_pneus' => ['Guia: produtos para pneus', 'products', []],
                ],
            ],
            'commerce' => [
                'label' => 'Carrinho e checkout',
                'fields' => [
                    'cart_kicker' => ['Chamada do carrinho', 'text', 'SEU PRÓXIMO CUIDADO ESTÁ AQUI.'],
                    'cart_title' => ['Título do carrinho', 'text', 'Seu carrinho.'],
                    'cart_intro' => ['Descrição do carrinho', 'textarea', 'Confira sua seleção e prepare o próximo cuidado com seu carro.'],
                    'checkout_kicker' => ['Chamada da finalização', 'text', 'FALTA POUCO PARA O PRÓXIMO CUIDADO.'],
                    'checkout_title' => ['Título da finalização', 'text', 'Vamos finalizar.'],
                    'checkout_intro' => ['Descrição da finalização', 'textarea', 'Preencha seus dados, confira a entrega e escolha como pagar.'],
                    'show_purchase_steps' => ['Exibir etapas da compra', 'checkbox', 1],
                    'purchase_help_title' => ['Título do atendimento na compra', 'text', 'A garagem está com você.'],
                    'purchase_help_text' => ['Texto do atendimento na compra', 'textarea', 'Precisa de ajuda com seu pedido? Fale com a equipe AGF.'],
                    'purchase_note' => ['Observação abaixo da compra', 'textarea', 'Frete, descontos e condições de pagamento são apresentados pelo WooCommerce antes da confirmação do pedido.'],
                ],
            ],
            'system' => [
                'label' => 'Sistema e atualizações',
                'fields' => [
                    'automatic_updates' => ['Instalar automaticamente novas versões do AGF', 'checkbox', 1],
                ],
            ],
        ];
    }

    public static function defaults(): array
    {
        $out = [];
        foreach (self::fields() as $group) {
            foreach ($group['fields'] as $key => $field) {
                $out[$key] = $field[2];
            }
        }
        return $out;
    }

    public static function all(): array
    {
        $saved = get_option('agf_settings', []);
        return array_replace(self::defaults(), is_array($saved) ? $saved : []);
    }

    public static function get(string $key, $fallback = '')
    {
        $all = self::all();
        return $all[$key] ?? $fallback;
    }

    public static function ids($value, int $limit = 48): array
    {
        $raw = is_array($value) ? array_filter($value, 'is_scalar') : explode(',', is_scalar($value) ? (string) $value : '');
        return array_slice(array_values(array_unique(array_filter(array_map('absint', $raw)))), 0, $limit);
    }

    public static function sanitize($input): array
    {
        $input = is_array($input) ? $input : [];
        $out = self::defaults();
        foreach (self::fields() as $group) {
            foreach ($group['fields'] as $key => $field) {
                $value = $input[$key] ?? $field[2];
                if ($field[1] !== 'products' && !is_scalar($value)) { $value = $field[2]; }
                switch ($field[1]) {
                    case 'checkbox': $out[$key] = empty($value) ? 0 : 1; break;
                    case 'media': $out[$key] = absint($value); break;
                    case 'products': $out[$key] = self::ids($value); break;
                    case 'color': $out[$key] = sanitize_hex_color((string) $value) ?: $field[2]; break;
                    case 'email': $out[$key] = sanitize_email((string) $value); break;
                    case 'url': $out[$key] = esc_url_raw((string) $value, ['http', 'https']); break;
                    case 'phone': $out[$key] = substr(preg_replace('/[^0-9]/', '', (string) $value), 0, 18); break;
                    case 'width': $out[$key] = max(960, min(1600, absint($value))); break;
                    case 'quantity': $out[$key] = max(4, min(48, absint($value))); break;
                    case 'taxonomy': $out[$key] = sanitize_key((string) $value); break;
                    case 'textarea': $out[$key] = sanitize_textarea_field((string) $value); break;
                    default: $out[$key] = sanitize_text_field((string) $value);
                }
            }
        }
        return $out;
    }

    public static function whatsapp_url(string $message = ''): string
    {
        $phone = preg_replace('/[^0-9]/', '', (string) self::get('whatsapp'));
        if (!$phone) {
            return '';
        }
        return 'https://wa.me/' . $phone . ($message ? '?text=' . rawurlencode($message) : '');
    }

    public static function image(int $id, string $fallback = '', string $size = 'full'): string
    {
        $url = $id ? wp_get_attachment_image_url($id, $size) : false;
        return $url ?: ($fallback ? AGF_URL . 'assets/images/' . $fallback : '');
    }
}
