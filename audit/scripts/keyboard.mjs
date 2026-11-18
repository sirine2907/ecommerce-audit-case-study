// Keyboard test: can someone who doesn't use a mouse see where they are, and
// change the quantity on a product page?
// Usage: node scripts/keyboard.mjs
// Saves results/<LABEL>/keyboard.json and keyboard-focus-home.png
import path from 'node:path';
import { chromium } from 'playwright';
import { SITE, CHROME, CHROME_ARGS, RESULTS, getPages, saveJson } from './config.mjs';

const pages = getPages();
const browser = await chromium.launch( { executablePath: CHROME, args: CHROME_ARGS } );
const page = await ( await browser.newContext( { viewport: { width: 1440, height: 900 } } ) ).newPage();

// What the focused element looks like: its name and whether it has an outline.
function focusedStyle() {
	const el = document.activeElement;
	const style = getComputedStyle( el );
	return {
		element: ( el.innerText || el.getAttribute( 'aria-label' ) || el.value || el.tagName ).trim().slice( 0, 40 ),
		outline: style.outlineStyle === 'none' || style.outlineWidth === '0px' ? 'none' : `${ style.outlineWidth } ${ style.outlineStyle } ${ style.outlineColor }`,
		boxShadow: style.boxShadow.startsWith( 'rgba(0, 0, 0, 0)' ) ? 'none' : style.boxShadow,
	};
}

// 1. Press Tab six times on the home page and look at each focused element.
await page.goto( SITE + pages.home, { waitUntil: 'load' } );
// The theme animates links for 0.3 s, and headless Chrome doesn't always move
// the animation forward. Turn animations off to read the final style.
await page.addStyleTag( { content: '*, *::before, *::after { transition: none !important; }' } );
const steps = [];
for ( let i = 0; i < 6; i++ ) {
	await page.keyboard.press( 'Tab' );
	steps.push( await page.evaluate( focusedStyle ) );
}
await page.screenshot( { path: path.join( RESULTS, 'keyboard-focus-home.png' ) } );

// 2. On a product page, Tab to the quantity "+" and press Enter.
await page.goto( SITE + pages.product, { waitUntil: 'load' } );
const quantity = page.locator( 'form.cart .qty' ).first();
const before = await quantity.inputValue();
let reachedPlus = false;
for ( let i = 0; i < 60 && ! reachedPlus; i++ ) {
	await page.keyboard.press( 'Tab' );
	reachedPlus = await page.evaluate( () => document.activeElement.matches( 'form.cart .plus' ) );
}
if ( reachedPlus ) {
	await page.keyboard.press( 'Enter' );
}
const after = await quantity.inputValue();

const report = {
	focusVisible: steps.every( ( s ) => s.outline !== 'none' || s.boxShadow !== 'none' ),
	steps,
	quantity: {
		plusReachableWithTab: reachedPlus,
		valueBefore: before,
		valueAfterEnter: after,
		works: reachedPlus && Number( after ) === Number( before ) + 1,
		javascriptLinks: await page.locator( 'a[href^="javascript:"]' ).count(),
	},
};
console.log( JSON.stringify( report, null, 2 ) );
saveJson( 'keyboard.json', report );
await browser.close();
