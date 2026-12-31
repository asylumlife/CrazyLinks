/**
 * Amazon product field: takes a product id (ASIN) or a pasted Amazon product link, stores the id,
 * and shows what Amazon returned for it (GET /crazylinks/v1/amazon/item), or why there is no
 * picture yet.
 */
import { __ } from '@wordpress/i18n';
import { useEffect, useState } from '@wordpress/element';
import { TextControl } from '@wordpress/components';
import FieldError from './FieldError';
import { api } from '../lib/api';
import type { AmazonLookup } from '../lib/api';
import { asinFrom } from '../lib/asin';

interface Props {
	label: string;
	value: string;
	onChange: ( asin: string | undefined ) => void;
	error?: string;
}

const LOOKUP_DEBOUNCE_MS = 400;

/** The line under the field for a stored id: what Amazon knows, or what is missing. */
export function amazonNote( res: AmazonLookup ): string {
	if ( res.item && res.item.title ) {
		return res.item.title;
	}
	if ( res.item ) {
		return __( 'Amazon found the product.', 'crazylinks' );
	}
	if ( ! res.has_tag ) {
		return __(
			'No partner tag is saved, so the link earns nothing. Add it under CrazyLinks → Settings → Amazon.',
			'crazylinks'
		);
	}
	if ( ! res.connected ) {
		return __(
			'The link works. To show Amazon’s picture and title, add Creators API credentials under CrazyLinks → Settings → Amazon.',
			'crazylinks'
		);
	}
	return res.message
		? `${ __(
				'The link works, but Amazon gave no picture:',
				'crazylinks'
			) } ${ res.message }`
		: __(
				'The link works, but Amazon returned nothing for this product.',
				'crazylinks'
			);
}

export default function AmazonField( {
	label,
	value,
	onChange,
	error,
}: Props ) {
	// What is in the box: the stored id, or text that is not an id yet.
	const [ text, setText ] = useState( value );
	const [ res, setRes ] = useState< AmazonLookup | null >( null );
	const [ failed, setFailed ] = useState( false );

	// Undo, redo and AI edits change the stored id from outside.
	useEffect( () => {
		setText( ( current ) =>
			asinFrom( current ) === value ? current : value
		);
	}, [ value ] );

	useEffect( () => {
		setRes( null );
		setFailed( false );
		if ( ! value ) {
			return;
		}
		const controller = new AbortController();
		const timer = window.setTimeout( () => {
			api.amazonItem( value, controller.signal )
				.then( setRes )
				.catch( () => {
					if ( ! controller.signal.aborted ) {
						setFailed( true );
					}
				} );
		}, LOOKUP_DEBOUNCE_MS );
		return () => {
			controller.abort();
			window.clearTimeout( timer );
		};
	}, [ value ] );

	let note: string = __(
		'The ten-character product ID, or paste the product’s Amazon link.',
		'crazylinks'
	);
	if ( text.trim() && ! asinFrom( text ) ) {
		note = __(
			'No product ID found. Paste the full product link (short amzn.to links have no ID) or the ten-character ID.',
			'crazylinks'
		);
	} else if ( failed ) {
		note = __( 'Could not ask Amazon about this product.', 'crazylinks' );
	} else if ( value && res ) {
		note = amazonNote( res );
	}

	return (
		<div className="cl-field cl-amazon-field">
			<TextControl
				__next40pxDefaultSize
				__nextHasNoMarginBottom
				label={ label }
				value={ text }
				help={ note }
				placeholder="B09B2SBHQK"
				onChange={ ( next: string ) => {
					const asin = asinFrom( next );
					// A pasted link becomes its id; anything else stays as typed until it is one.
					setText( asin && next.trim().length > 10 ? asin : next );
					onChange( asin || undefined );
				} }
			/>
			{ value && res?.item?.image && (
				<img
					className="cl-amazon-field__img"
					src={ res.item.image }
					alt=""
					width={ 72 }
					height={ 72 }
					referrerPolicy="no-referrer"
				/>
			) }
			<FieldError message={ error } />
		</div>
	);
}
