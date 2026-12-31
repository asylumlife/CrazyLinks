import { describe, expect, it } from 'vitest';
import { asinFrom, isAsin } from '../../assets/src/editor/lib/asin';

describe( 'asinFrom', () => {
	it( 'accepts a bare id in any letter case', () => {
		expect( asinFrom( ' b09b2sbhqk ' ) ).toBe( 'B09B2SBHQK' );
		expect( asinFrom( '0306406152' ) ).toBe( '0306406152' );
	} );

	it( 'finds the id in product links', () => {
		expect(
			asinFrom(
				'https://www.amazon.com/Echo-Show-5/dp/B09B2SBHQK/ref=sr_1_1?keywords=echo'
			)
		).toBe( 'B09B2SBHQK' );
		expect( asinFrom( 'https://www.amazon.co.uk/dp/B09B2SBHQK' ) ).toBe(
			'B09B2SBHQK'
		);
		expect(
			asinFrom( 'https://www.amazon.de/gp/product/B09B2SBHQK?th=1' )
		).toBe( 'B09B2SBHQK' );
		expect( asinFrom( 'amazon.com/gp/aw/d/b09b2sbhqk' ) ).toBe(
			'B09B2SBHQK'
		);
	} );

	it( 'gives nothing for text without an id', () => {
		expect( asinFrom( '' ) ).toBe( '' );
		expect( asinFrom( 'B09B2SBHQ' ) ).toBe( '' );
		expect( asinFrom( 'https://amzn.to/3abcdEF' ) ).toBe( '' );
		expect( asinFrom( 'https://www.amazon.com/s?k=echo' ) ).toBe( '' );
		expect( asinFrom( 'https://example.com/dp/B09B2SBHQK' ) ).toBe( '' );
		expect( asinFrom( 'https://www.amazon.com/dp/B09B2SBHQKX' ) ).toBe(
			''
		);
	} );
} );

describe( 'isAsin', () => {
	it( 'is strict about case and length', () => {
		expect( isAsin( 'B09B2SBHQK' ) ).toBe( true );
		expect( isAsin( 'b09b2sbhqk' ) ).toBe( false );
		expect( isAsin( 'B09B2SBHQKX' ) ).toBe( false );
	} );
} );
