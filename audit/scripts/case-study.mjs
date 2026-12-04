// Builds the files of the case study page in case-study/.
// Usage:
//   node scripts/case-study.mjs images          JPEGs for the page, from the final results
//   node scripts/case-study.mjs pdf             case-study/fakhar-case-study.pdf (A4)
//   node scripts/case-study.mjs preview <dir>   screenshots of the page, phone and desktop
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath, pathToFileURL } from 'node:url';
import { chromium } from 'playwright';
import { CHROME } from './config.mjs';

const here = path.dirname( fileURLToPath( import.meta.url ) );
const results = path.join( here, '..', 'results' );
const site = path.join( here, '..', '..', 'case-study' );
const page = pathToFileURL( path.join( site, 'index.html' ) ).href;

// Which screenshot becomes which image. crop is in the screenshot's own pixels.
const header = { x: 540, y: 40, w: 840, h: 95 };
const images = [
	{ out: 'home-before.jpg', src: 'final-before/screenshots/home-1440.png', width: 800 },
	{ out: 'home-after.jpg', src: 'final-after/screenshots/home-1440.png', width: 800 },
	{ out: 'checkout-before.jpg', src: 'final-before/checkout/3-checkout.png', width: 390 },
	{ out: 'checkout-after.jpg', src: 'final-after/checkout/3-checkout.png', width: 390 },
	{ out: 'focus-before.jpg', src: 'final-before/keyboard-focus-home.png', width: 840, crop: header },
	{ out: 'focus-after.jpg', src: 'final-after/keyboard-focus-home.png', width: 840, crop: header },
];

const browser = await chromium.launch( { executablePath: CHROME } );
const [ task, arg ] = process.argv.slice( 2 );

if ( task === 'images' ) {
	const tab = await browser.newPage();
	fs.mkdirSync( path.join( site, 'img' ), { recursive: true } );
	for ( const image of images ) {
		const data = fs.readFileSync( path.join( results, image.src ) ).toString( 'base64' );
		await tab.setContent( `<body style="margin:0"><div id="box" style="overflow:hidden"><img id="img" src="data:image/png;base64,${ data }" style="display:block"></div></body>` );
		// Scale the screenshot to the wanted width, then cut out the crop.
		const size = await tab.evaluate( ( { width, crop } ) => {
			const img = document.getElementById( 'img' );
			const box = document.getElementById( 'box' );
			const c = crop || { x: 0, y: 0, w: img.naturalWidth, h: img.naturalHeight };
			const scale = width / c.w;
			img.style.width = img.naturalWidth * scale + 'px';
			img.style.margin = `${ -c.y * scale }px 0 0 ${ -c.x * scale }px`;
			box.style.width = width + 'px';
			box.style.height = Math.round( c.h * scale ) + 'px';
			return { width, height: Math.round( c.h * scale ) };
		}, image );
		await tab.setViewportSize( { width: size.width, height: Math.min( size.height, 16000 ) } );
		await tab.locator( '#box' ).screenshot( { path: path.join( site, 'img', image.out ), type: 'jpeg', quality: 80 } );
		console.log( image.out, size.width + 'x' + size.height );
	}
}

if ( task === 'pdf' ) {
	const tab = await browser.newPage();
	await tab.goto( page, { waitUntil: 'load' } );
	await tab.evaluate( () => document.fonts.ready );
	const file = path.join( site, 'fakhar-case-study.pdf' );
	await tab.pdf( { path: file, preferCSSPageSize: true, printBackground: true } );
	console.log( 'saved', file );
}

if ( task === 'preview' ) {
	const dir = arg || '.';
	fs.mkdirSync( dir, { recursive: true } );
	for ( const width of [ 390, 1440 ] ) {
		const context = await browser.newContext( { viewport: { width, height: 900 }, deviceScaleFactor: 1 } );
		const tab = await context.newPage();
		await tab.goto( page, { waitUntil: 'load' } );
		await tab.evaluate( () => document.fonts.ready );
		await tab.screenshot( { path: path.join( dir, `page-${ width }.png` ), fullPage: true } );
		await context.close();
	}
	console.log( 'saved previews in', dir );
}

await browser.close();
