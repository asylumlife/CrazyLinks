/**
 * QR codes for a link page: the tagged address each one opens, and its picture.
 *
 * Every QR code of a page opens the same page with `utm_source=qr-{code}`, which the analytics
 * report as its own traffic source (see Analytics\QrCodes in PHP). The code is derived from the
 * name once, when the QR code is created, and kept when the name changes.
 */
import qrcode from 'qrcode-generator';

export const QR_SOURCE_PREFIX = 'qr-';
export const QR_MEDIUM = 'qr';
export const QR_NAME_MAX = 60;
export const QR_CODE_MAX = 40;
export const QR_CODES_MAX = 50;

/** Light modules around the symbol, as the QR standard asks for. */
const QUIET_ZONE = 4;

export interface QrCode {
	id: string;
	name: string;
	code: string;
}

/**
 * A code for a new QR code: the name as a slug, made unique among the codes already used.
 *
 * @param name  Name the owner typed.
 * @param taken Codes already in use on the page.
 */
export function codeFor( name: string, taken: string[] ): string {
	const base =
		name
			.normalize( 'NFKD' )
			.replace( /[̀-ͯ]/g, '' )
			.toLowerCase()
			.replace( /[^a-z0-9]+/g, '-' )
			.replace( /^-+|-+$/g, '' )
			.slice( 0, QR_CODE_MAX )
			.replace( /-+$/, '' ) || 'code';
	let code = base;
	for ( let n = 2; taken.includes( code ); n++ ) {
		const suffix = `-${ n }`;
		code = base.slice( 0, QR_CODE_MAX - suffix.length ) + suffix;
	}
	return code;
}

/**
 * The address a QR code opens.
 *
 * @param pageUrl Public address of the page.
 * @param code    The QR code's code.
 */
export function qrUrl( pageUrl: string, code: string ): string {
	const glue = pageUrl.includes( '?' ) ? '&' : '?';
	return `${ pageUrl }${ glue }utm_source=${ QR_SOURCE_PREFIX }${ encodeURIComponent(
		code
	) }&utm_medium=${ QR_MEDIUM }`;
}

/**
 * The QR symbol for a text as rows of modules (true = dark), without the quiet zone.
 * Error correction level M: about 15% of the symbol can be damaged and it still scans.
 *
 * @param text Text to encode.
 */
export function qrMatrix( text: string ): boolean[][] {
	const qr = qrcode( 0, 'M' );
	qr.addData( text );
	qr.make();
	const count = qr.getModuleCount();
	return Array.from( { length: count }, ( _row, r ) =>
		Array.from( { length: count }, ( _cell, c ) => qr.isDark( r, c ) )
	);
}

/**
 * Side length of a symbol in modules, quiet zone included.
 *
 * @param matrix Modules from qrMatrix().
 */
export function qrSize( matrix: boolean[][] ): number {
	return matrix.length + 2 * QUIET_ZONE;
}

/**
 * SVG path data for the dark modules, in module units with the quiet zone as offset.
 *
 * @param matrix Modules from qrMatrix().
 */
export function qrPath( matrix: boolean[][] ): string {
	const parts: string[] = [];
	matrix.forEach( ( row, r ) => {
		let start = -1;
		for ( let c = 0; c <= row.length; c++ ) {
			const dark = c < row.length && row[ c ];
			if ( dark && start < 0 ) {
				start = c;
			} else if ( ! dark && start >= 0 ) {
				parts.push(
					`M${ start + QUIET_ZONE } ${ r + QUIET_ZONE }h${
						c - start
					}v1h-${ c - start }z`
				);
				start = -1;
			}
		}
	} );
	return parts.join( '' );
}

/**
 * A complete SVG document for a symbol: black on white, scalable to any print size.
 *
 * @param matrix Modules from qrMatrix().
 */
export function qrSvg( matrix: boolean[][] ): string {
	const size = qrSize( matrix );
	return (
		`<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ${ size } ${ size }" shape-rendering="crispEdges">` +
		`<rect width="${ size }" height="${ size }" fill="#fff"/>` +
		`<path fill="#000" d="${ qrPath( matrix ) }"/></svg>`
	);
}

/**
 * Reads the QR codes out of the page settings, dropping anything malformed.
 *
 * @param value `settings.qr_codes` as stored.
 */
export function readQrCodes( value: unknown ): QrCode[] {
	if ( ! Array.isArray( value ) ) {
		return [];
	}
	return value.filter(
		( item ): item is QrCode =>
			!! item &&
			typeof item === 'object' &&
			typeof ( item as QrCode ).id === 'string' &&
			typeof ( item as QrCode ).name === 'string' &&
			typeof ( item as QrCode ).code === 'string'
	);
}
