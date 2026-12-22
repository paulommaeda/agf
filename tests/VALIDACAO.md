# Validação da versão 1.0.0

Executada em 22/12/2026 em uma instalação descartável do WordPress Playground oficial, com WordPress 7.2, WooCommerce 11.4.1, PHP 8.3.37 e banco SQLite.

**39 verificações passaram**, incluindo instalação e ativação automática do tema a partir do ZIP distribuído, persistência das configurações, proteção de tema de outra autoria, atualização do tema, exportação/importação, produtos por categoria/marca/vendas, preços reais, ordem manual, visibilidade, busca pública, guias e carrinho.

As requisições reais de front-end e REST renderizaram sem erros PHP. As requisições AJAX verificaram adição, persistência da sessão de visitante, quantidade, estoque, remoção e rejeição de nonce inválido. A sintaxe PHP do pacote e os dois scripts JavaScript também foram verificados.

A conferência visual no navegador ficou pendente porque a rota de prévia não pôde ser acessada pelo navegador deste ambiente. O CSS, fontes, logo e imagens da proposta aprovada foram reaproveitados. Pagamentos, frete, integrações e comportamento na hospedagem final devem ser homologados com os dados e configurações reais da loja.

Os testes criam produtos somente no ambiente descartável. A instalação do plugin não inclui esses produtos.
