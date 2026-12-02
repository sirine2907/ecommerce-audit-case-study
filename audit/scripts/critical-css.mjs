// Finds the "critical CSS" of each kind of page: the rules from the theme's and
// plugins' stylesheets that style what is on the first screen, on a phone and on
// a desktop. Fix 08 prints these in the page and loads the full files later,
// so the page can show without waiting for about 500 KB of CSS.
//
// Usage: SITE=http://localhost:8083 node scripts/critical-css.mjs
// Writes after/critical-css/<name>.css. Run it again after a theme or plugin
// update, then copy the files to the site (after/fixes/08-render-blocking.sh).
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { chromium } from 'playwright';
import { SITE, CHROME, CHROME_ARGS } from './config.mjs';

const here = path.dirname( fileURLToPath( import.meta.url ) );
const out = path.join( here, '..', '..', 'after', 'critical-css' );
fs.mkdirSync( out, { recursive: true } );

// One file per kind of page. Pages of the same kind share a file.
const kinds = {
	home: [ '/' ],
	shop: [ '/boutique/', '/categorie-produit/carreaux/' ],
	product: [ '/produit/frise-florale/' ],
	cart: [ '/panier/' ],
	checkout: [ '/commande/' ],
	page: [ '/a-propos/', '/contact/', '/livraison-et-retours/' ],
};
const needsCart = [ 'cart', 'checkout' ];

// The screen sizes Lighthouse uses for its phone and desktop tests.
const screens = [
	{ viewport: { width: 412, height: 823 }, isMobile: true, hasTouch: true },
	{ viewport: { width: 1350, height: 940 } },
];

// Runs in the page. Returns the rules that apply to something on the first screen.
// When it isn't sure (a selector it can't test), it keeps the rule: a rule too
// many costs a few bytes, a rule missing makes the page jump when the rest loads.
function findCriticalRules() {
	// Not only the first screen: Chrome starts loading lazy images up to about
	// 2500 px below it on a slow connection. If that part isn't laid out yet,
	// it loads extra photos, and loads some twice at two sizes.
	const fold = window.innerHeight + 2500;
	const rules = [];

	// "a:hover::before" -> "a": test the element, whatever its state.
	function simplify( selector ) {
		let s = selector;
		let before;
		do {
			before = s;
			s = s.replace( /::?[\w-]+\([^()]*\)/g, '' );
		} while ( s !== before );
		return s.replace( /::?[\w-]+/g, '' ).trim();
	}

	function onFirstScreen( selector ) {
		const simple = simplify( selector );
		if ( ! simple ) {
			return true;
		}
		let elements;
		try {
			elements = document.querySelectorAll( simple );
		} catch ( error ) {
			return true;
		}
		for ( const el of elements ) {
			// Hidden elements (menus, pop-ups) measure 0 and count as on screen:
			// the rule that hides them must be there from the start.
			if ( el.getBoundingClientRect().top < fold ) {
				return true;
			}
		}
		return false;
	}

	// The fonts, weights and styles the page's text really uses.
	const used = new Set();
	for ( const el of document.querySelectorAll( 'body, body *' ) ) {
		const style = getComputedStyle( el );
		const family = style.fontFamily.split( ',' )[ 0 ].replace( /["']/g, '' ).trim().toLowerCase();
		used.add( `${ family }|${ style.fontWeight }|${ style.fontStyle }` );
	}

	function keepFontFace( rule ) {
		// Google font files come in one block per alphabet. Only Latin is used.
		// Chrome writes the Latin range as "U+0-FF", the file as "U+0000-00FF".
		const range = rule.style.getPropertyValue( 'unicode-range' );
		if ( range && ! /U\+0+-0*FF\b/i.test( range ) ) {
			return false;
		}
		// Icon fonts have no range: keep them. Text fonts: only the weights in use.
		if ( ! range ) {
			return true;
		}
		const family = rule.style.getPropertyValue( 'font-family' ).replace( /["']/g, '' ).trim().toLowerCase();
		const weight = rule.style.getPropertyValue( 'font-weight' ) || '400';
		const style = rule.style.getPropertyValue( 'font-style' ) || 'normal';
		return used.has( `${ family }|${ weight }|${ style }` );
	}

	// url(../fonts/x.woff2) is relative to the CSS file. Once the rule is in the
	// page, it must be relative to the site instead.
	function fixUrls( text, base ) {
		return text.replace( /url\((['"]?)([^'")]+)\1\)/g, ( match, quote, url ) => {
			if ( url.startsWith( 'data:' ) ) {
				return match;
			}
			const absolute = new URL( url, base );
			return `url("${ absolute.pathname }${ absolute.search }")`;
		} );
	}

	for ( const sheet of document.styleSheets ) {
		// Only files: the CSS already inside the page stays where it is.
		if ( ! sheet.href || sheet.ownerNode.tagName !== 'LINK' ) {
			continue;
		}
		let list;
		try {
			list = sheet.cssRules;
		} catch ( error ) {
			continue;
		}
		const file = new URL( sheet.href ).pathname;
		const add = ( i, j, rule, wrapper ) =>
			rules.push( { file, i, j, wrapper, text: fixUrls( rule.cssText, sheet.href ) } );

		[ ...list ].forEach( ( rule, i ) => {
			if ( rule instanceof CSSStyleRule ) {
				if ( onFirstScreen( rule.selectorText ) ) {
					add( i, -1, rule, null );
				}
			} else if ( rule instanceof CSSFontFaceRule ) {
				if ( keepFontFace( rule ) ) {
					add( i, -1, rule, null );
				}
			} else if ( rule instanceof CSSMediaRule || rule instanceof CSSSupportsRule ) {
				const wrapper = rule instanceof CSSMediaRule ? '@media ' + rule.conditionText : '@supports ' + rule.conditionText;
				if ( rule instanceof CSSMediaRule && ! window.matchMedia( rule.conditionText ).matches ) {
					return; // Doesn't apply at this screen size.
				}
				[ ...rule.cssRules ].forEach( ( inner, j ) => {
					if ( inner instanceof CSSStyleRule && onFirstScreen( inner.selectorText ) ) {
						add( i, j, inner, wrapper );
					}
				} );
			}
			// @keyframes, @import and the rest are left to the full file.
		} );
	}
	return rules;
}

async function fillCart( context ) {
	const page = await context.newPage();
	await page.goto( SITE + kinds.product[ 0 ], { waitUntil: 'domcontentloaded' } );
	await page.locator( 'button.single_add_to_cart_button' ).click();
	await page.waitForLoadState( 'domcontentloaded' );
	await page.close();
}

const browser = await chromium.launch( { executablePath: CHROME, args: CHROME_ARGS } );

for ( const [ name, urls ] of Object.entries( kinds ) ) {
	const found = new Map();
	const fileOrder = [];
	for ( const screen of screens ) {
		const context = await browser.newContext( screen );
		if ( needsCart.includes( name ) ) {
			await fillCart( context );
		}
		const page = await context.newPage();
		for ( const url of urls ) {
			// "?critical" skips the page cache, so the page has its normal stylesheets.
			await page.goto( SITE + url + '?critical', { waitUntil: 'load' } );
			for ( const rule of await page.evaluate( findCriticalRules ) ) {
				if ( ! fileOrder.includes( rule.file ) ) {
					fileOrder.push( rule.file );
				}
				found.set( `${ rule.file }|${ rule.i }|${ rule.j }`, rule );
			}
		}
		await context.close();
	}

	// Put the rules back in the order of the files, so the cascade is unchanged.
	const rules = [ ...found.values() ].sort( ( a, b ) =>
		fileOrder.indexOf( a.file ) - fileOrder.indexOf( b.file ) || a.i - b.i || a.j - b.j );
	let css = '';
	let open = null;
	for ( const rule of rules ) {
		const block = rule.wrapper ? `${ rule.file }|${ rule.i }` : null;
		if ( open && open !== block ) {
			css += '}\n';
			open = null;
		}
		if ( block && open !== block ) {
			css += rule.wrapper + '{\n';
			open = block;
		}
		css += rule.text + '\n';
	}
	if ( open ) {
		css += '}\n';
	}
	// The browser writes rules with spaces for reading; the page doesn't need them.
	css = css.replace( /\s*([{};,])\s*/g, '$1' ).replace( /}/g, '}\n' );
	fs.writeFileSync( path.join( out, name + '.css' ), css );
	console.log( `${ name }: ${ rules.length } rules, ${ Math.round( css.length / 1024 ) } KB` );
}

await browser.close();
