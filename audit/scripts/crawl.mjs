// Small SEO crawler: starts on the home page, follows every link on the
// same site (up to MAX pages) and checks each page.
// Usage: node scripts/crawl.mjs
// Saves results/<LABEL>/crawl.json
import { SITE, saveJson } from './config.mjs';

const MAX = parseInt( process.env.MAX || '80', 10 );
const queue = [ SITE + '/' ];
const seen = new Set( queue );
const pages = [];
const broken = [];

const attr = ( html, regex ) => ( html.match( regex ) || [] )[ 1 ];

while ( queue.length && pages.length < MAX ) {
	const url = queue.shift();
	let res;
	try {
		res = await fetch( url, { redirect: 'manual' } );
	} catch ( error ) {
		broken.push( { url, status: 'error' } );
		continue;
	}
	if ( res.status >= 300 && res.status < 400 ) {
		const target = new URL( res.headers.get( 'location' ), url ).href;
		if ( ! seen.has( target ) && target.startsWith( SITE ) ) {
			seen.add( target );
			queue.push( target );
		}
		continue;
	}
	if ( res.status >= 400 ) {
		broken.push( { url, status: res.status } );
		continue;
	}
	if ( ! ( res.headers.get( 'content-type' ) || '' ).includes( 'text/html' ) ) {
		continue;
	}
	const html = await res.text();
	const imgs = html.match( /<img\b[^>]*>/gi ) || [];
	pages.push( {
		url: url.replace( SITE, '' ),
		title: ( attr( html, /<title[^>]*>([^<]*)<\/title>/i ) || '' ).trim(),
		description: attr( html, /<meta[^>]+name=["']description["'][^>]+content=["']([^"']*)/i ) || null,
		canonical: attr( html, /<link[^>]+rel=["']canonical["'][^>]+href=["']([^"']*)/i ) || null,
		noindex: /<meta[^>]+name=["']robots["'][^>]+content=["'][^"']*noindex/i.test( html ),
		h1: ( html.match( /<h1\b/gi ) || [] ).length,
		productSchema: /"@type"\s*:\s*"Product"/.test( html ),
		openGraph: /property=["']og:title/.test( html ),
		images: imgs.length,
		imagesWithoutAlt: imgs.filter( ( tag ) => ! /\balt=["'][^"']+["']/i.test( tag ) ).length,
	} );

	// Follow links to pages on the same site, but not to the cart actions or the admin.
	for ( const match of html.matchAll( /<a\b[^>]*href=["']([^"'#]+)["']/gi ) ) {
		let link;
		try {
			link = new URL( match[ 1 ].replace( /&amp;/g, '&' ), url );
		} catch {
			continue;
		}
		link.hash = '';
		const href = link.href;
		if ( href.startsWith( SITE ) && ! /add-to-cart|wp-admin|wp-login|remove_item|\/feed|wp-json|xmlrpc|filter_|orderby=|add_to_wishlist|\.(jpe?g|png|webp)$/i.test( href ) && ! seen.has( href ) ) {
			seen.add( href );
			queue.push( href );
		}
	}
}

const titles = {};
for ( const page of pages ) {
	titles[ page.title ] = ( titles[ page.title ] || 0 ) + 1;
}

const robots = await fetch( SITE + '/robots.txt' ).then( ( r ) => r.text() ).catch( () => '' );
const sitemap = await fetch( SITE + '/wp-sitemap.xml' ).then( ( r ) => r.status ).catch( () => 'error' );

const summary = {
	pagesCrawled: pages.length,
	brokenLinks: broken.length,
	missingDescription: pages.filter( ( p ) => ! p.description ).length,
	missingCanonical: pages.filter( ( p ) => ! p.canonical ).length,
	duplicateTitles: Object.entries( titles ).filter( ( [ , n ] ) => n > 1 ).map( ( [ title, n ] ) => ( { title, pages: n } ) ),
	noindexPages: pages.filter( ( p ) => p.noindex ).length,
	pagesWithoutOneH1: pages.filter( ( p ) => p.h1 !== 1 ).length,
	productPagesWithSchema: pages.filter( ( p ) => p.productSchema ).length,
	pagesWithOpenGraph: pages.filter( ( p ) => p.openGraph ).length,
	imagesWithoutAlt: pages.reduce( ( sum, p ) => sum + p.imagesWithoutAlt, 0 ),
	robotsTxt: robots.trim(),
	sitemapStatus: sitemap,
};
console.log( summary );
saveJson( 'crawl.json', { summary, broken, pages } );
