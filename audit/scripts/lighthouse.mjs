// Runs Lighthouse on every page, on a phone and on a desktop.
// Each page is measured RUNS times (default 3) and the median run is kept,
// because one Lighthouse run can be off by several points.
//
// Usage: node scripts/lighthouse.mjs [pageName ...]
//   FORMS=desktop measures only the desktop (or FORMS=mobile).
// Saves results/<LABEL>/lighthouse.json and an HTML report per page.
import fs from 'node:fs';
import path from 'node:path';
import lighthouse from 'lighthouse';
import desktopConfig from 'lighthouse/core/config/desktop-config.js';
import * as chromeLauncher from 'chrome-launcher';
import { chromium } from 'playwright';
import { SITE, CHROME, CHROME_ARGS, RESULTS, getPages, saveJson } from './config.mjs';

const RUNS = parseInt( process.env.RUNS || '3', 10 );
const pages = getPages();
const only = process.argv.slice( 2 );
const names = Object.keys( pages ).filter( ( name ) => ! only.length || only.includes( name ) );

const forms = ( process.env.FORMS || 'mobile,desktop' ).split( ',' );

const launch = () => chromeLauncher.launch( {
	chromePath: CHROME || chromium.executablePath(),
	chromeFlags: [ '--headless=new', ...CHROME_ARGS ],
} );
let chrome = await launch();

// Cart and checkout are empty (or redirect) without a product in the cart.
// We connect to the same Chrome, add a product, and tell Lighthouse to keep the cookies.
async function fillCart() {
	const browser = await chromium.connectOverCDP( `http://127.0.0.1:${ chrome.port }` );
	const context = browser.contexts()[ 0 ];
	const page = await context.newPage();
	await page.goto( SITE + pages.product, { waitUntil: 'domcontentloaded' } );
	await page.locator( 'button.single_add_to_cart_button' ).click();
	await page.waitForLoadState( 'domcontentloaded' );
	// Empty the HTTP cache so the measured page still loads everything from the network.
	const cdp = await context.newCDPSession( page );
	await cdp.send( 'Network.clearBrowserCache' );
	await page.close();
	await browser.close();
}

// The other pages are measured as a new visitor: without the cart cookies
// left by fillCart(). Since fix 07, a visitor with a cart skips the page cache,
// so leftover cookies would measure the wrong thing.
async function clearCookies() {
	const browser = await chromium.connectOverCDP( `http://127.0.0.1:${ chrome.port }` );
	await browser.contexts()[ 0 ].clearCookies();
	await browser.close();
}

function median( runs ) {
	const sorted = [ ...runs ].sort( ( a, b ) => a.categories.performance.score - b.categories.performance.score );
	return sorted[ Math.floor( sorted.length / 2 ) ];
}

function summary( lhr ) {
	const audit = ( id ) => lhr.audits[ id ] || {};
	const resources = {};
	for ( const item of audit( 'resource-summary' ).details?.items || [] ) {
		resources[ item.resourceType ] = { requests: item.requestCount, kb: Math.round( item.transferSize / 1024 ) };
	}
	const score = ( id ) => Math.round( ( lhr.categories[ id ]?.score || 0 ) * 100 );
	return {
		performance: score( 'performance' ),
		accessibility: score( 'accessibility' ),
		bestPractices: score( 'best-practices' ),
		seo: score( 'seo' ),
		fcp: +( audit( 'first-contentful-paint' ).numericValue / 1000 ).toFixed( 2 ),
		lcp: +( audit( 'largest-contentful-paint' ).numericValue / 1000 ).toFixed( 2 ),
		tbt: Math.round( audit( 'total-blocking-time' ).numericValue ),
		cls: +audit( 'cumulative-layout-shift' ).numericValue.toFixed( 3 ),
		speedIndex: +( audit( 'speed-index' ).numericValue / 1000 ).toFixed( 2 ),
		serverResponseMs: Math.round( audit( 'server-response-time' ).numericValue || 0 ),
		pageWeightKb: Math.round( audit( 'total-byte-weight' ).numericValue / 1024 ),
		requests: resources.total?.requests,
		resources,
		renderBlocking: ( audit( 'render-blocking-resources' ).details?.items || audit( 'render-blocking-insight' ).details?.items || [] ).length,
		unusedJsKb: Math.round( ( audit( 'unused-javascript' ).details?.overallSavingsBytes || 0 ) / 1024 ),
		unusedCssKb: Math.round( ( audit( 'unused-css-rules' ).details?.overallSavingsBytes || 0 ) / 1024 ),
		failedAudits: Object.values( lhr.audits )
			.filter( ( a ) => a.score !== null && a.score < 0.9 && a.scoreDisplayMode !== 'informative' && a.scoreDisplayMode !== 'manual' )
			.map( ( a ) => a.id ),
	};
}

const resultsFile = path.join( RESULTS, 'lighthouse.json' );
const results = fs.existsSync( resultsFile ) ? JSON.parse( fs.readFileSync( resultsFile, 'utf8' ) ) : {};
fs.mkdirSync( path.join( RESULTS, 'lighthouse' ), { recursive: true } );

for ( const formFactor of forms ) {
	results[ formFactor ] = results[ formFactor ] || {};
	for ( const name of names ) {
		const needsCart = name === 'cart' || name === 'checkout';
		const runs = [];
		for ( let i = 0, tries = 0; i < RUNS; i++ ) {
			let result;
			try {
				if ( needsCart ) {
					await fillCart();
				} else {
					await clearCookies();
				}
				const options = { port: chrome.port, output: 'html', logLevel: 'error', disableStorageReset: needsCart };
				result = await lighthouse( SITE + pages[ name ], options, formFactor === 'desktop' ? desktopConfig : undefined );
			} catch ( error ) {
				// The before site sometimes stalls long enough for Chrome to drop the
				// connection. Start a new Chrome and do this run again (twice at most).
				if ( ++tries > 2 ) {
					throw error;
				}
				console.log( `${ formFactor } ${ name } run ${ i + 1 } failed (${ error.message }), trying again` );
				await chrome.kill();
				chrome = await launch();
				i--;
				continue;
			}
			runs.push( { lhr: result.lhr, html: result.report } );
			console.log( `${ formFactor } ${ name } run ${ i + 1 }: ${ Math.round( result.lhr.categories.performance.score * 100 ) }` );
		}
		const best = median( runs.map( ( r ) => r.lhr ) );
		const html = runs.find( ( r ) => r.lhr === best ).html;
		fs.writeFileSync( path.join( RESULTS, 'lighthouse', `${ formFactor }-${ name }.html` ), html );
		results[ formFactor ][ name ] = summary( best );
		// Save after each page, so a crash halfway keeps what was measured.
		// Run again with only the missing pages, e.g. "node scripts/lighthouse.mjs checkout".
		saveJson( 'lighthouse.json', results );
	}
}

await chrome.kill();
