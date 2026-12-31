/**
 * Amazon product ids (ASINs): ten capital letters and digits. People paste whole product links,
 * so the id is picked out of the link's path.
 */

const ASIN = /^[A-Z0-9]{10}$/;

/** Path forms that carry the id: /dp/ID, /gp/product/ID, /gp/aw/d/ID, /exec/obidos/ASIN/ID, /o/ASIN/ID. */
const IN_PATH =
	/\/(?:dp|gp\/product|gp\/aw\/d|exec\/obidos\/asin|o\/asin|product)\/([A-Za-z0-9]{10})(?=[/?#]|$)/i;

/** Whether a value is an ASIN. */
export function isAsin( value: string ): boolean {
	return ASIN.test( value );
}

/**
 * The ASIN in what someone typed or pasted: the id itself (any letter case) or an Amazon product
 * link. '' when there is none. Short links (amzn.to) carry no id and give ''.
 * @param input Typed or pasted text.
 */
export function asinFrom( input: string ): string {
	const text = input.trim();
	if ( ASIN.test( text.toUpperCase() ) ) {
		return text.toUpperCase();
	}
	if ( ! /amazon\.|amzn\./i.test( text ) ) {
		return '';
	}
	const match = IN_PATH.exec( text );
	return match ? match[ 1 ].toUpperCase() : '';
}
