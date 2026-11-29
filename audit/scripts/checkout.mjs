// Buys one product like a customer on a phone and counts the effort:
// pages loaded, form fields shown, required fields, and the time it took.
// Usage: node scripts/checkout.mjs
// Saves results/<LABEL>/checkout.json and a screenshot of each step.
import fs from 'node:fs';
import path from 'node:path';
import { chromium } from 'playwright';
import { SITE, CHROME, CHROME_ARGS, RESULTS, getPages, saveJson } from './config.mjs';

const pages = getPages();
const dir = path.join( RESULTS, 'checkout' );
fs.mkdirSync( dir, { recursive: true } );

const browser = await chromium.launch( { executablePath: CHROME, args: CHROME_ARGS } );
const context = await browser.newContext( { viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true, deviceScaleFactor: 2 } );
const page = await context.newPage();

const steps = [];
let loads = 0;
page.on( 'load', () => loads++ );
const start = Date.now();

async function step( name ) {
	await page.screenshot( { path: path.join( dir, `${ steps.length + 1 }-${ name }.png`, ), fullPage: true } );
	steps.push( { step: name, url: page.url().replace( SITE, '' ) } );
}

// What a customer types in each kind of field.
const unique = Date.now();
const answers = {
	email: `client${ unique }@example.com`,
	email_confirm: `client${ unique }@example.com`,
	first_name: 'Amira',
	last_name: 'Ben Salah',
	company: 'Particulier',
	address_1: '5 rue de la Kasbah',
	address_2: 'Appartement 3',
	city: 'Tunis',
	state: 'Tunis',
	postcode: '1000',
	phone: '22123456',
	birthday: '01/01/1990',
	username: `amira${ unique }`,
	password: 'Un-mot-de-passe-long-2026',
};

await page.goto( SITE + pages.product, { waitUntil: 'load' } );
await step( 'product' );
await page.locator( 'button.single_add_to_cart_button' ).click();
await page.waitForLoadState( 'load' );
await page.locator( 'a.wc-forward:visible' ).first().click();
await page.waitForLoadState( 'load' );
await step( 'cart' );
await page.locator( 'a.checkout-button:visible, .wc-block-cart__submit-button:visible' ).first().click();
await page.waitForLoadState( 'load' );
await page.waitForTimeout( 2000 );
await step( 'checkout' );

// Count the fields the customer can see on the checkout page.
const fields = await page.evaluate( () => {
	const visible = ( el ) => el.offsetParent !== null && el.type !== 'hidden' && el.type !== 'submit';
	// Only the checkout form: the classic "form.checkout" or the checkout block.
	const form = document.querySelector( 'form.checkout, .wp-block-woocommerce-checkout' );
	const all = [ ...form.querySelectorAll( 'input, select, textarea' ) ].filter( visible );
	const named = all.filter( ( el ) => ! /payment_method|shipping_method|coupon|terms|createaccount|ship-to-different|ship_to_different|wc-block-components-checkbox/.test( el.name + el.id + el.className ) );
	return {
		shown: named.length,
		required: named.filter( ( el ) => el.required || el.closest( '.validate-required' ) || el.getAttribute( 'aria-required' ) === 'true' ).length,
		names: named.map( ( el ) => el.name || el.id ),
		accountRequired: !! document.querySelector( '#account_username, #account_password' ) && ! document.querySelector( '#createaccount' ),
		countryOptions: document.querySelector( '#billing_country' )?.options.length || null,
	};
} );

// Fill every visible field we know.
for ( const name of fields.names ) {
	const el = page.locator( `[name="${ name }"]` ).first();
	const tag = await el.evaluate( ( e ) => e.tagName );
	const key = Object.keys( answers ).find( ( k ) => name.replace( /^(billing|shipping|account|order)[_-]?/, '' ) === k );
	if ( tag === 'SELECT' ) {
		const options = await el.locator( 'option' ).evaluateAll( ( opts ) => opts.map( ( o ) => o.value ).filter( Boolean ) );
		if ( ! ( await el.inputValue() ) && options.length ) {
			await el.selectOption( options[ 0 ] );
		}
	} else if ( key && ! ( await el.inputValue() ) ) {
		await el.fill( answers[ key ] );
	}
}
await page.keyboard.press( 'Escape' ); // Close the date picker if it opened.
// After the address changes, WooCommerce recalculates the order and covers it
// with a "processing" layer. Wait for it to go, as a customer would.
await page.waitForTimeout( 500 );
await page.waitForFunction( () => ! document.querySelector( '.blockUI.blockOverlay' ), null, { timeout: 30000 } );
const terms = page.locator( '#terms' );
if ( await terms.count() ) {
	await terms.check( { force: true } );
}
await page.locator( '#place_order, .wc-block-components-checkout-place-order-button' ).first().click();
await page.waitForURL( /order-received|commande-recue|commande\/.+key=/, { timeout: 60000 } ).catch( () => {} );
await page.waitForLoadState( 'load' );
const ordered = /order-received|key=wc_order/.test( page.url() );
const errors = ordered ? [] : await page.locator( '.woocommerce-error li, .wc-block-components-validation-error' ).allInnerTexts();
await step( ordered ? 'order-received' : 'checkout-error' );

const result = {
	ordered,
	errors,
	pagesLoaded: loads,
	steps,
	fieldsShown: fields.shown,
	requiredFields: fields.required,
	accountRequired: fields.accountRequired,
	countryOptions: fields.countryOptions,
	fieldNames: fields.names,
	seconds: Math.round( ( Date.now() - start ) / 1000 ),
};
console.log( result );
saveJson( 'checkout.json', result );
await browser.close();
