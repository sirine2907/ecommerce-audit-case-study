// Finds the URLs of the pages to measure by clicking through the shop
// like a customer: home -> shop -> a category -> a product.
// Usage: node scripts/find-pages.mjs
import { chromium } from 'playwright';
import { SITE, CHROME, CHROME_ARGS, savePages } from './config.mjs';

const browser = await chromium.launch( { executablePath: CHROME, args: CHROME_ARGS } );
const page = await browser.newPage();

await page.goto( SITE + '/', { waitUntil: 'domcontentloaded' } );

// WooCommerce adds these classes to its links, whatever the theme.
const productUrl = await page.locator( 'a.woocommerce-LoopProduct-link' ).first().getAttribute( 'href' );
await page.goto( productUrl, { waitUntil: 'domcontentloaded' } );
const categoryUrl = await page.locator( '.posted_in a' ).first().getAttribute( 'href' );

// Shop, cart and checkout pages come from the WooCommerce settings, shown in the body class
// on the page itself, so we read them from the links WooCommerce prints.
const shopUrl = await page.evaluate( () => {
	const crumbs = [ ...document.querySelectorAll( '.woocommerce-breadcrumb a, nav a' ) ];
	const link = crumbs.find( ( a ) => /boutique|shop/i.test( a.textContent ) );
	return link ? link.href : null;
} );

// Add the product to the cart, then follow the links to the cart and the checkout.
await page.locator( 'button.single_add_to_cart_button' ).click();
await page.waitForLoadState( 'domcontentloaded' );
await page.locator( 'a.wc-forward:visible' ).first().click();
await page.waitForLoadState( 'domcontentloaded' );
const cartUrl = page.url();
await page.locator( 'a.checkout-button:visible, .wc-block-cart__submit-button:visible' ).first().click();
await page.waitForLoadState( 'domcontentloaded' );
const checkoutUrl = page.url();

const toPath = ( url ) => new URL( url ).pathname + new URL( url ).search;
const pages = {
	home: '/',
	shop: toPath( shopUrl || SITE + '/boutique/' ),
	category: toPath( categoryUrl ),
	product: toPath( productUrl ),
	cart: toPath( cartUrl ),
	checkout: toPath( checkoutUrl ),
};
console.log( pages );
savePages( pages );
await browser.close();
