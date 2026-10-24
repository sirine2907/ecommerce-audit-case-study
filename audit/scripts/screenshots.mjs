// Screenshots of every page at 360, 768, 1024 and 1440 px wide.
// Usage: node scripts/screenshots.mjs [--full]
//   default: what you see without scrolling   --full: the whole page
// Also checks the responsive basics: sideways scrolling and small tap targets.
// Saves results/<LABEL>/screenshots/*.png and results/<LABEL>/responsive.json
import fs from 'node:fs';
import path from 'node:path';
import { chromium } from 'playwright';
import { SITE, CHROME, CHROME_ARGS, RESULTS, BREAKPOINTS, getPages, saveJson } from './config.mjs';

const full = process.argv.includes( '--full' );
const pages = getPages();
const dir = path.join( RESULTS, 'screenshots' );
fs.mkdirSync( dir, { recursive: true } );

const browser = await chromium.launch( { executablePath: CHROME, args: CHROME_ARGS } );
const report = {};

for ( const width of BREAKPOINTS ) {
	const phone = width < 768;
	const context = await browser.newContext( {
		viewport: { width, height: phone ? 780 : 900 },
		deviceScaleFactor: phone ? 2 : 1,
		isMobile: phone,
		hasTouch: width < 1024,
	} );
	const page = await context.newPage();
	report[ width ] = {};
	for ( const [ name, url ] of Object.entries( pages ) ) {
		if ( name === 'cart' || name === 'checkout' ) {
			await page.goto( SITE + pages.product );
			await page.locator( 'button.single_add_to_cart_button' ).click();
			await page.waitForLoadState( 'domcontentloaded' );
		}
		await page.goto( SITE + url, { waitUntil: 'load', timeout: 120000 } );
		await page.waitForTimeout( 1500 );

		report[ width ][ name ] = await page.evaluate( () => {
			// Links and buttons smaller than 24 x 24 px are hard to tap (WCAG 2.5.8).
			const small = [ ...document.querySelectorAll( 'a, button, input, select, [role="button"]' ) ].filter( ( el ) => {
				const box = el.getBoundingClientRect();
				const style = getComputedStyle( el );
				return box.width > 0 && box.height > 0 && style.visibility !== 'hidden' && ( box.width < 24 || box.height < 24 );
			} );
			return {
				sidewaysScroll: document.documentElement.scrollWidth > window.innerWidth,
				pageHeight: document.documentElement.scrollHeight,
				smallTapTargets: small.length,
			};
		} );

		await page.screenshot( { path: path.join( dir, `${ name }-${ width }${ full ? '-full' : '' }.png` ), fullPage: full } );
		console.log( 'shot', name, width );
	}
	await context.close();
}

saveJson( 'responsive.json', report );
await browser.close();
