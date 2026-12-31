/**
 * QR codes: codes derived from names, tagged addresses and the symbol itself.
 */
import { describe, expect, it } from 'vitest';
import {
	QR_CODE_MAX,
	codeFor,
	qrMatrix,
	qrPath,
	qrSize,
	qrSvg,
	qrUrl,
	readQrCodes,
} from '../../assets/src/editor/lib/qr';

describe( 'codeFor', () => {
	it( 'turns a name into a lower-case slug', () => {
		expect( codeFor( 'CES 2027: Booth #12', [] ) ).toBe(
			'ces-2027-booth-12'
		);
		expect( codeFor( '  Café  flyer ', [] ) ).toBe( 'cafe-flyer' );
	} );

	it( 'falls back when nothing usable is left', () => {
		expect( codeFor( '🎉', [] ) ).toBe( 'code' );
	} );

	it( 'keeps codes unique on the page', () => {
		expect( codeFor( 'Badge', [ 'badge' ] ) ).toBe( 'badge-2' );
		expect( codeFor( 'Badge', [ 'badge', 'badge-2' ] ) ).toBe( 'badge-3' );
	} );

	it( 'stays within the length the schema allows, suffix included', () => {
		const long = 'a'.repeat( 80 );
		const first = codeFor( long, [] );
		expect( first ).toHaveLength( QR_CODE_MAX );
		const second = codeFor( long, [ first ] );
		expect( second ).toHaveLength( QR_CODE_MAX );
		expect( second.endsWith( '-2' ) ).toBe( true );
		expect( second ).toMatch( /^[a-z0-9]+(-[a-z0-9]+)*$/ );
	} );
} );

describe( 'qrUrl', () => {
	it( 'tags the page address with the code as its source', () => {
		expect( qrUrl( 'https://example.com/l/me/', 'badge' ) ).toBe(
			'https://example.com/l/me/?utm_source=qr-badge&utm_medium=qr'
		);
	} );

	it( 'extends an address that already has a query string', () => {
		expect( qrUrl( 'https://example.com/?crazylinks=me', 'flyer' ) ).toBe(
			'https://example.com/?crazylinks=me&utm_source=qr-flyer&utm_medium=qr'
		);
	} );
} );

describe( 'the symbol', () => {
	const matrix = qrMatrix( 'https://example.com/l/me/?utm_source=qr-badge' );

	it( 'is square and starts with a finder pattern', () => {
		expect( matrix.length ).toBeGreaterThanOrEqual( 21 );
		matrix.forEach( ( row ) =>
			expect( row ).toHaveLength( matrix.length )
		);
		// The top-left finder pattern: a dark 7-module edge, then a light separator.
		expect( matrix[ 0 ].slice( 0, 8 ) ).toEqual( [
			true,
			true,
			true,
			true,
			true,
			true,
			true,
			false,
		] );
	} );

	it( 'differs between two codes of the same page', () => {
		const other = qrMatrix(
			'https://example.com/l/me/?utm_source=qr-flyer'
		);
		expect( qrPath( other ) ).not.toBe( qrPath( matrix ) );
	} );

	it( 'is drawn with a quiet zone of four modules', () => {
		expect( qrSize( matrix ) ).toBe( matrix.length + 8 );
		expect( qrPath( matrix ).startsWith( 'M4 4h7v1h-7z' ) ).toBe( true );
		const svg = qrSvg( matrix );
		expect( svg ).toContain( `viewBox="0 0 ${ qrSize( matrix ) } ` );
		expect( svg ).toContain( 'fill="#fff"' );
	} );
} );

describe( 'readQrCodes', () => {
	it( 'keeps well-formed entries only', () => {
		const good = {
			id: '01HZZZZZZZZZZZZZZZZZZZZZZA',
			name: 'Badge',
			code: 'badge',
		};
		expect( readQrCodes( [ good, { name: 'x' }, null, 'no' ] ) ).toEqual( [
			good,
		] );
		expect( readQrCodes( undefined ) ).toEqual( [] );
	} );
} );
