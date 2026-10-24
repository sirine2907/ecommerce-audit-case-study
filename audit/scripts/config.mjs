// Shared settings for the audit scripts.
// SITE    base URL of the shop (default: the local "before" site)
// LABEL   folder name for the results, "before" or "after"
// CHROME  path to a Chrome/Chromium binary (Playwright's own is used if empty)
import path from 'node:path';
import fs from 'node:fs';
import { fileURLToPath } from 'node:url';

export const SITE = ( process.env.SITE || 'http://localhost:8082' ).replace( /\/$/, '' );
export const LABEL = process.env.LABEL || 'before';
export const CHROME = process.env.CHROME || undefined;

// On Windows, Chromium tries IPv6 first for "localhost" and waits about 2 s
// for each refused connection before falling back to IPv4. The local PHP
// server only listens on IPv4, so send "localhost" straight there. Without
// this, every request gets slower and the numbers measure Windows, not the shop.
export const CHROME_ARGS = [ '--host-resolver-rules=MAP localhost 127.0.0.1' ];

const here = path.dirname( fileURLToPath( import.meta.url ) );
export const RESULTS = path.join( here, '..', 'results', LABEL );
fs.mkdirSync( RESULTS, { recursive: true } );

// The pages a customer goes through when buying.
// Paths are found by scripts/find-pages.mjs and saved in pages.json,
// because the "before" and "after" sites do not use the same URLs.
const pagesFile = path.join( RESULTS, 'pages.json' );
export function getPages() {
	if ( ! fs.existsSync( pagesFile ) ) {
		throw new Error( 'Run scripts/find-pages.mjs first.' );
	}
	return JSON.parse( fs.readFileSync( pagesFile, 'utf8' ) );
}
export function savePages( pages ) {
	fs.writeFileSync( pagesFile, JSON.stringify( pages, null, 2 ) + '\n' );
}

export function saveJson( name, data ) {
	const file = path.join( RESULTS, name );
	fs.mkdirSync( path.dirname( file ), { recursive: true } );
	fs.writeFileSync( file, JSON.stringify( data, null, 2 ) + '\n' );
	console.log( 'saved', path.relative( process.cwd(), file ) );
}

// Phone and desktop sizes used for screenshots and the responsive check.
export const BREAKPOINTS = [ 360, 768, 1024, 1440 ];
