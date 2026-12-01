// Accessibility scan with axe-core on every page, on a phone and a desktop.
// Usage: node scripts/axe.mjs
// Saves results/<LABEL>/axe.json: the number of problems per page and the details.
import { chromium } from 'playwright';
import { AxeBuilder } from '@axe-core/playwright';
import { SITE, CHROME, CHROME_ARGS, getPages, saveJson } from './config.mjs';

const pages = getPages();
const browser = await chromium.launch( { executablePath: CHROME, args: CHROME_ARGS } );
const results = {};

for ( const [ device, viewport ] of [ [ 'mobile', { width: 360, height: 780 } ], [ 'desktop', { width: 1440, height: 900 } ] ] ) {
	const context = await browser.newContext( { viewport } );
	const page = await context.newPage();
	results[ device ] = {};
	for ( const [ name, url ] of Object.entries( pages ) ) {
		if ( name === 'cart' || name === 'checkout' ) {
			// Put a product in the cart first, or these pages are empty.
			await page.goto( SITE + pages.product );
			await page.locator( 'button.single_add_to_cart_button' ).click();
			await page.waitForLoadState( 'domcontentloaded' );
		}
		await page.goto( SITE + url, { waitUntil: 'load', timeout: 120000 } );
		// Wait for fade-ins (the cookie banner) to finish: half-transparent text
		// would be measured as low contrast.
		await page.waitForFunction( () => document.getAnimations().every( ( a ) => a.playState !== 'running' ), null, { timeout: 10000 } ).catch( () => {} );
		const scan = await new AxeBuilder( { page } ).withTags( [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ] ).analyze();
		results[ device ][ name ] = {
			violations: scan.violations.length,
			nodes: scan.violations.reduce( ( sum, v ) => sum + v.nodes.length, 0 ),
			byImpact: scan.violations.reduce( ( acc, v ) => {
				acc[ v.impact ] = ( acc[ v.impact ] || 0 ) + v.nodes.length;
				return acc;
			}, {} ),
			issues: scan.violations.map( ( v ) => ( {
				id: v.id,
				impact: v.impact,
				help: v.help,
				count: v.nodes.length,
				examples: v.nodes.slice( 0, 3 ).map( ( n ) => n.target.join( ' ' ) ),
			} ) ),
		};
		console.log( device, name, scan.violations.length, 'rules failed' );
	}
	await context.close();
}

saveJson( 'axe.json', results );
await browser.close();
