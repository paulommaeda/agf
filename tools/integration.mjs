import { runCLI } from '@wp-playground/cli';
import { mkdir, readFile, mkdtemp, rm, writeFile } from 'node:fs/promises';
import { tmpdir } from 'node:os';
import { join, resolve, dirname } from 'node:path';
import { fileURLToPath } from 'node:url';
import { execFileSync } from 'node:child_process';
const root = resolve(dirname(fileURLToPath(import.meta.url)), '..');
const work = await mkdtemp(join(tmpdir(), 'agf-integration-'));
const unpack = (zip, dest) => execFileSync('python3', ['-c', 'import zipfile,sys;zipfile.ZipFile(sys.argv[1]).extractall(sys.argv[2])', zip, dest]);
let app;
try {
    await mkdir(join(work, 'plugins'), { recursive: true });
    unpack(join(root, 'build/agf.zip'), join(work, 'plugins'));
    let woo = process.env.AGF_WOOCOMMERCE_PATH;
    if (!woo) {
        const response = await fetch('https://downloads.wordpress.org/plugin/woocommerce.latest-stable.zip');
        if (!response.ok) throw new Error('Unable to download WooCommerce: ' + response.status);
        const zip = join(work, 'woocommerce.zip'); await writeFile(zip, new Uint8Array(await response.arrayBuffer()));
        unpack(zip, join(work, 'plugins')); woo = join(work, 'plugins/woocommerce');
    }
    app = await runCLI({ command: 'server', port: Number(process.env.AGF_TEST_PORT || 9401), wp: process.env.AGF_WP_VERSION || 'latest', php: '8.3', workers: 1, verbosity: 'quiet', mount: [
        { hostPath: join(work, 'plugins/agf'), vfsPath: '/wordpress/wp-content/plugins/agf' },
        { hostPath: woo, vfsPath: '/wordpress/wp-content/plugins/woocommerce' }
    ] });
    async function php(code) {
        const result = await app.playground.run({ code: '<?php ' + code });
        const text = new TextDecoder().decode(result.bytes);
        if (result.exitCode || result.errors || /Fatal error|Parse error/.test(text)) throw new Error(text + '\n' + result.errors);
        return text;
    }
    await php(`$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator('/wordpress/wp-content/plugins/agf')); foreach($it as $f) { if ($f->getExtension() === 'php') { token_get_all(file_get_contents($f->getPathname()), TOKEN_PARSE); } } echo 'PHP package syntax OK';`);
    await php(`require '/wordpress/wp-load.php'; require_once ABSPATH.'wp-admin/includes/plugin.php'; wp_set_current_user(1); $r=activate_plugin('woocommerce/woocommerce.php'); if(is_wp_error($r)) throw new RuntimeException($r->get_error_message());`);
    await php(`require '/wordpress/wp-load.php'; require_once ABSPATH.'wp-admin/includes/plugin.php'; wp_set_current_user(1); $r=activate_plugin('agf/agf.php'); if(is_wp_error($r)) throw new RuntimeException($r->get_error_message());`);
    await app.playground.writeFile('/wordpress/agf-integration.php', await readFile(join(root, 'tests/integration.php')));
    const report = JSON.parse(await php(`define('AGF_INTEGRATION_TEST', true); require '/wordpress/wp-load.php'; require_once ABSPATH.'wp-admin/includes/plugin.php'; wp_set_current_user(1); echo json_encode(require '/wordpress/agf-integration.php');`));
    const home = await app.playground.request({ url: '/' });
    const homeHtml = new TextDecoder().decode(home.bytes);
    if (home.httpStatusCode !== 200 || !homeHtml.includes('hero-photo') || !homeHtml.includes('agf-storefront-js') || !homeHtml.includes('agf-cart-dialog') || /Fatal error|Warning:|Parse error/.test(homeHtml)) throw new Error('AGF home did not render correctly');
    const rest = await app.playground.request({ url: '/?rest_route=/agf/v1/search&q=AGF' });
    if (rest.httpStatusCode !== 200 || !JSON.parse(new TextDecoder().decode(rest.bytes)).products) throw new Error('Public search route did not respond');
    report.checks.push('Full WordPress front-page request renders AGF and WooCommerce without PHP errors', 'REST search supports default WordPress permalinks');
    report.passed += 2;
    const fixture = JSON.parse(await php(`require '/wordpress/wp-load.php';update_option('woocommerce_coming_soon','no'); $p=new WC_Product_Simple();$p->set_name('AGF AJAX');$p->set_status('publish');$p->set_regular_price('25');$p->set_manage_stock(true);$p->set_stock_quantity(3);$p->save();$second=new WC_Product_Simple();$second->set_name('AGF AJAX extra');$second->set_status('publish');$second->set_regular_price('30');$second->save();$s=AGF\\Settings::all();$s['guide_lavagem']=[$p->get_id()];update_option('agf_settings',$s);wp_set_current_user(0);echo json_encode(['id'=>$p->get_id(),'nonce'=>wp_create_nonce('agf_cart')]);`));
    const cookies = new Map();
    async function ajax(values) {
        const res = await app.playground.request({ url: '/wp-admin/admin-ajax.php', method: 'POST', headers: { 'content-type': 'application/x-www-form-urlencoded', cookie: [...cookies].map(([k,v])=>k+'='+v).join('; ') }, body: new TextEncoder().encode(new URLSearchParams({ nonce: fixture.nonce, ...values }).toString()) });
        for (const line of res.headers['set-cookie'] || []) { const pair=line.split(';')[0]; const i=pair.indexOf('=');cookies.set(pair.slice(0,i),pair.slice(i+1)); }
        const json = JSON.parse(new TextDecoder().decode(res.bytes));
        return { code: res.httpStatusCode, ...json };
    }
    const added = await ajax({ action: 'agf_add_combo', goal: 'lavagem' });
    if (!added.success || added.data.count !== 1) throw new Error('AJAX combo did not add a real product');
    const key = added.data.fragments['#agf-mini-cart'].match(/data-cart-quantity="([a-z0-9]+)"/)[1];
    const rejected = await ajax({ action: 'agf_cart_quantity', key, quantity: '4' });
    if (rejected.success || rejected.code !== 400) throw new Error('Stock limit not enforced');
    const badNonce = await ajax({ action: 'agf_cart_quantity', key, quantity: '2', nonce: 'invalid' });
    if (badNonce.success || badNonce.code !== 403) throw new Error('Cart nonce validation failed');
    const updated = await ajax({ action: 'agf_cart_quantity', key, quantity: '2' });
    if (!updated.success || updated.data.count !== 2) throw new Error('AJAX cart did not preserve its session');
    const removed = await ajax({ action: 'agf_cart_quantity', key, quantity: '0' });
    if (!removed.success || removed.data.count !== 0) throw new Error('AJAX removal failed');
    report.checks.push('AJAX guide adds real WooCommerce products', 'AJAX quantity changes reject excess stock', 'AJAX cart rejects invalid nonces', 'Guest cart session persists across quantity changes', 'AJAX cart removes items');
    report.passed += 5;
    const pages = JSON.parse(await php(`require '/wordpress/wp-load.php'; WC_Install::create_pages(); echo json_encode(['shop'=>wc_get_page_id('shop'),'cart'=>wc_get_page_id('cart'),'checkout'=>wc_get_page_id('checkout'),'account'=>wc_get_page_id('myaccount')]);`));
    const urls = ['/?post_type=product&s=AGF+AJAX', '/?post_type=product&p='+fixture.id, '/?page_id='+pages.shop, '/?page_id='+pages.cart, '/?page_id='+pages.checkout, '/?page_id='+pages.account];
    for (const [index, url] of urls.entries()) {
        const res = await app.playground.request({ url });
        const body = new TextDecoder().decode(res.bytes);
        if (res.httpStatusCode >= 400 || /Fatal error|Warning:|Parse error/.test(body)) throw new Error('WooCommerce page failed: '+url);
        if (index === 0 && !body.includes('agf-shop-results')) throw new Error('Search is missing the approved catalog layout');
    }
    report.checks.push('Native product search uses the AGF catalog layout', 'Product, catalog, cart, checkout and account requests render without PHP errors');
    report.passed += 2;
    async function brandedPage(url, marker, useCartSession = false) {
        let res;
        for (let redirects = 0; redirects < 4; redirects++) {
            res = await app.playground.request({ url, headers: useCartSession ? {cookie: [...cookies].map(([k,v])=>k+'='+v).join('; ')} : {} });
            if (![301,302,303,307,308].includes(res.httpStatusCode) || !res.headers.location?.[0]) break;
            const target = new URL(res.headers.location[0], app.serverUrl);
            if (target.origin !== new URL(app.serverUrl).origin) throw new Error('Unexpected external redirect during page tests');
            url = target.pathname + target.search;
        }
        const body = new TextDecoder().decode(res.bytes);
        if (res.httpStatusCode !== 200 || /Fatal error|Warning:|Parse error/.test(body) || !body.includes(marker) || !body.includes('agf-commerce-css')) throw new Error('Branded page failed: '+url+' expected '+marker+' status '+res.httpStatusCode);
        return body;
    }
    await php(`require '/wordpress/wp-load.php';wp_update_post(['ID'=>${pages.cart},'post_content'=>'[woocommerce_cart]']);wp_update_post(['ID'=>${pages.checkout},'post_content'=>'[woocommerce_checkout]']);`);
    await brandedPage('/?page_id='+pages.cart, 'agf-commerce-cart');
    const again = await ajax({action:'agf_add_combo',goal:'lavagem'});
    if (!again.success) throw new Error('Could not populate cart for page tests');
    const classicCart = await brandedPage('/?page_id='+pages.cart, 'woocommerce-cart-form', true);
    if (!classicCart.includes('agf-purchase-steps') || classicCart.includes('class="mobile-bottom"')) throw new Error('Cart purchase navigation does not match the branded flow');
    const classicCheckout = await brandedPage('/?page_id='+pages.checkout, 'woocommerce-checkout', true);
    if (!classicCheckout.includes('agf-commerce-checkout') || !classicCheckout.includes('name="billing_first_name"') || !classicCheckout.includes('woocommerce-process-checkout-nonce')) throw new Error('Native checkout fields or nonce missing');
    report.checks.push('Empty and populated classic cart render with AGF identity', 'Populated checkout preserves native billing fields and checkout nonce', 'Purchase progress is present and mobile navigation cannot obscure checkout actions');
    report.passed += 3;
    await php(`require '/wordpress/wp-load.php';wp_update_post(['ID'=>${pages.cart},'post_content'=>(new ReflectionMethod('WC_Install','get_cart_block_content'))->invoke(null)]);wp_update_post(['ID'=>${pages.checkout},'post_content'=>(new ReflectionMethod('WC_Install','get_checkout_block_content'))->invoke(null)]);`);
    await brandedPage('/?page_id='+pages.cart, 'wp-block-woocommerce-cart', true);
    await brandedPage('/?page_id='+pages.checkout, 'wp-block-woocommerce-checkout', true);
    const blockState = JSON.parse(await php(`require '/wordpress/wp-load.php';$s=AGF\\Settings::all();$s['cart_title']='Carrinho personalizado';update_option('agf_settings',$s);AGF\\Commerce::provision();echo json_encode([has_block('woocommerce/cart',get_post(${pages.cart})),has_block('woocommerce/checkout',get_post(${pages.checkout}))]);`));
    if (!blockState.every(Boolean)) throw new Error('Existing WooCommerce blocks were replaced');
    const personalized = await brandedPage('/?page_id='+pages.cart, 'Carrinho personalizado', true);
    if (!personalized.includes('agf-flow-heading')) throw new Error('Purchase title is not configurable');
    report.checks.push('Cart and checkout blocks remain in assigned page content with AGF wrapper', 'Page provisioning preserves existing WooCommerce blocks', 'Purchase headings use the settings saved in the plugin');
    report.passed += 3;
    const category = JSON.parse(await php(`require '/wordpress/wp-load.php';$term=get_term_by('slug','lavagem','product_cat');wp_update_term($term->term_id,'product_cat',['description'=>'Descrição da categoria de teste']);$child=wp_insert_term('Shampoos AGF','product_cat',['slug'=>'shampoos-agf','parent'=>$term->term_id]);wp_set_object_terms(${fixture.id},[(int)$term->term_id],'product_cat');$s=AGF\\Settings::all();$s['show_subcategories']=1;update_option('agf_settings',$s);echo json_encode(['parent'=>$term->slug,'child'=>is_wp_error($child)?0:$child['term_id']]);`));
    const archive = await brandedPage('/?product_cat='+category.parent, 'agf-category-heading');
    if (!archive.includes('agf-subcategories') || !archive.includes('Shampoos AGF') || !archive.includes('AGF AJAX') || !archive.includes('agf-shop-filters') || !archive.includes('Descrição da categoria de teste')) throw new Error('Category content, subcategories, filters or actual products missing');
    await brandedPage('/?product_cat=shampoos-agf', 'agf-category-heading');
    await php(`require '/wordpress/wp-load.php';$s=AGF\\Settings::all();$s['show_subcategories']=0;update_option('agf_settings',$s);`);
    const noChildren = await brandedPage('/?product_cat='+category.parent, 'agf-category-heading');
    if (noChildren.includes('class="agf-subcategories"')) throw new Error('Subcategory visibility preference was ignored');
    report.checks.push('Category archives show AGF header, native description, actual products, filters and subcategory navigation', 'Empty category archives retain the AGF identity', 'Subcategory visibility follows plugin settings');
    report.passed += 3;
    console.log(JSON.stringify(report, null, 2));
    if (report.passed < 25) throw new Error('Integration checks did not complete');
} finally {
    if (app) await app[Symbol.asyncDispose]();
    await rm(work, { recursive: true, force: true });
}
