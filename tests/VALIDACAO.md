# Validação da versão 1.1.0

Executada em 23/12/2026 em uma instalação descartável do WordPress Playground oficial, com WordPress 7.2, WooCommerce 11.4.1, PHP 8.3.37 e banco SQLite.

**53 verificações passaram.** A suíte mantém as verificações da versão anterior e acrescenta cobertura para as páginas de compra e categorias:

- Instalação automática do tema, atualização e preservação das configurações.
- Criação de páginas de carrinho e checkout ausentes, reaproveitamento e preservação de páginas personalizadas.
- Carrinho vazio e preenchido com a estrutura AGF, sessão real de visitante, quantidades e estoque.
- Checkout preenchido com campos nativos de cobrança e nonce de finalização.
- Carrinho e checkout com os blocos fornecidos pelo WooCommerce, preservados no conteúdo das páginas.
- Títulos de compra e cores dos blocos provenientes das configurações do plugin.
- Categorias com cabeçalho AGF, descrição nativa, produtos reais, filtros e subcategorias; categoria vazia e opção de ocultar subcategorias.
- Busca, vitrines, marcas, promoções e demais integrações de catálogo da versão anterior.

As requisições seguem os redirecionamentos canônicos do WordPress para validar a página efetivamente exibida. Não são feitas transmissões de pagamento nem pedidos reais. O conteúdo padrão dos blocos usado nos testes vem do WooCommerce instalado e não é distribuído pelo plugin.

A sintaxe do CSS da nova apresentação e o JSON de estilos dos blocos também foram verificados. A conferência visual e a interação dos blocos pelo navegador ficaram pendentes: o navegador recebeu `ERR_CONNECTION_REFUSED` ao acessar a rota de prévia gerenciada deste ambiente. Pagamentos, frete e integrações externas devem ser homologados com a configuração final da loja.

Todos os produtos e dados de teste ficam na instalação descartável. A ativação do plugin não cria produtos de demonstração.
