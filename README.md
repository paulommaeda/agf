# AGF Garage · WordPress + WooCommerce

Plugin **AGF** e tema gerenciado **AGF**, com a composição da proposta aprovada: abertura com o cupê, azul elétrico e grafite, marcas, categorias, vitrines, chamada de kits, conteúdo e rodapé. Os produtos, preços, estoque, variações, pedidos e pagamentos usam o WooCommerce.

## Instalação

1. Use WordPress 6.6 ou superior e PHP 8.1 ou superior. Instale e configure o WooCommerce.
2. Baixe **agf.zip** na [última release](https://github.com/paulommaeda/agf/releases/latest). Envie em **Plugins → Adicionar plugin → Enviar plugin** e ative.
3. Na primeira ativação, o plugin instala e ativa o tema AGF incluído, sem outro download. É necessária permissão de escrita em `wp-content/themes`.
4. Abra **AGF → Configurações** e ajuste identidade visual, contato, catálogo e guia. Em **AGF → Visão geral**, configure, oculte e reordene as seções. Novas vitrines e banners podem ser adicionados.
5. Vincule categorias e marcas existentes e selecione os produtos nas vitrines. A seleção manual preserva a ordem escolhida. Também há seleção por categoria, marca, destaque, novidades, promoção e vendas.

A ativação cria as seções da proposta uma única vez e **não cria produtos, pedidos, descontos nem gateways**. Se não houver produtos, a vitrine não é mostrada aos visitantes. O WooCommerce pode ser ativado depois, sem impedir a preparação do layout. Menus próprios podem ser associados em **Aparência → Menus**.

## O que fica parametrizado

- Logo, cores, largura, faixa superior, textos, contato, redes sociais e rodapé.
- Ordem, visibilidade, tipo, títulos, textos, imagens, links e botões das seções.
- Cards de categorias, marcas e conteúdo; artigos publicados ou conteúdo editável nos cards.
- Produtos e ordem de cada vitrine, quantidade, colunas e filtro por marcas.
- Produtos do guia por objetivo e complemento do preço. O guia oferece uma seleção comercial; não substitui instruções de uso do fabricante.
- Atualizações automáticas, ativadas inicialmente e desativáveis no painel AGF.

Campos opcionais **AGF: finalidade no card** e **AGF: volume no card** ficam no cadastro do produto. Marcas nativas do WooCommerce são detectadas; instalações anteriores com `pa_marca` também são suportadas. É possível indicar outra taxonomia de produto no painel.

Os favoritos ficam no navegador do visitante. A busca consulta somente produtos públicos. O carrinho usa sessão, estoque e validações do WooCommerce. Produtos variáveis levam à página do produto para escolha das opções. Pagamentos, frete, impostos, cupons e condições de Pix devem ser configurados no WooCommerce e em seus gateways; o AGF exibe os valores efetivos da loja.

## Carrinho, finalização e categorias

As páginas de carrinho e finalização usam o cabeçalho, tipografia, cores e rodapé da AGF. O conteúdo nativo é mantido: a apresentação funciona com shortcodes clássicos e com os blocos de Carrinho/Finalização do WooCommerce. Campos, cupons, frete, pagamento e validações continuam sob controle do WooCommerce e de suas integrações.

Se uma página obrigatória estiver ausente, o AGF cria ou reaproveita uma página compatível e a associa ao WooCommerce. Páginas atribuídas e seus conteúdos não são substituídos. Uma página atribuída completamente vazia recebe o formulário nativo ao ser exibida. A mesma preparação é executada na ativação e no próximo acesso administrativo após uma atualização.

Em **AGF → Configurações → Carrinho e checkout**, edite chamadas, títulos, descrições, etapas e atendimento. Em **Loja e catálogo**, controle a imagem da categoria e a navegação por subcategorias. Títulos, descrições e imagens das categorias usam os cadastros reais em **Produtos → Categorias**.

A barra de navegação inferior AGF fica oculta durante a compra para não se sobrepor ao botão móvel nativo do WooCommerce.

## Tema e atualizações

As configurações ficam no banco de dados, não nos arquivos do tema. O plugin usa **Plugin Update Checker 6.0**, distribuído com sua licença. Novas releases `vX.Y.Z` com o arquivo **agf.zip** são verificadas pelo WordPress. A opção do painel habilita a instalação automática quando as rotinas de atualização do WordPress estiverem disponíveis. O ambiente precisa alcançar o GitHub e executar WP-Cron, ou um cron equivalente.

Cada atualização do plugin contém a mesma versão do tema. O tema é sincronizado no próximo acesso administrativo ou pela tarefa agendada. Um tema de outra autoria chamado `agf` é preservado, com aviso no painel. Se o administrador selecionar outro tema após a instalação inicial, uma atualização não troca essa escolha. **AGF → Ferramentas** permite sincronizar e ativar o tema manualmente, além de exportar/importar as configurações em JSON.

Para personalizar código do tema, use um tema filho: os arquivos do tema AGF gerenciado são substituídos nas atualizações. Desativar o plugin não exclui configurações nem seções. O tema mantém páginas básicas enquanto o plugin está desativado.

## Publicar uma nova versão

1. Altere a versão em `agf.php`, `theme/agf/style.css`, `readme.txt` e `CHANGELOG.md`.
2. Faça commit e envie para `main`.
3. O workflow valida PHP/JavaScript, executa a integração em WordPress com WooCommerce e constrói os ZIPs.
4. Se a versão ainda não tiver release, o workflow cria `vX.Y.Z` e anexa **agf.zip**, **agf-theme.zip** e **checksums.json**. Commits sem mudança de versão são validados e não substituem uma release publicada.

A instalação deve usar o **agf.zip da release**. O ZIP do código-fonte também inclui o tema em `theme/agf`; o plugin consegue prepará-lo localmente, mas a release contém o pacote pronto.

## Desenvolvimento e testes

```sh
python3 tools/build.py
find . -name '*.php' -not -path './build/*' -print0 | xargs -0 -n1 php -l
node --check assets/js/storefront.js
node --check assets/js/admin.js
```

`tests/integration.php` é executado em uma instalação descartável, nunca na loja de produção. Valida instalação/ativação do tema, persistência de configuração, importação, visibilidade e ordem dos produtos, busca pública, guias e atualização do tema. O workflow usa WordPress Playground oficial com PHP 8.3 e SQLite; pagamentos reais, frete e integrações externas precisam ser homologados na hospedagem com a configuração final da loja.

## Licenças

Código: GPL-2.0-or-later. Fontes Manrope e Barlow Condensed: SIL Open Font License, incluídas no tema. Identidade visual e imagens da AGF Garage permanecem sujeitas aos direitos de seus titulares.
