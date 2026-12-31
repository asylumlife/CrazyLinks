/**
 * QR codes panel: one named QR code per place the page is printed, each counted as its own
 * traffic source.
 */
import { __, sprintf } from '@wordpress/i18n';
import { useMemo, useState } from '@wordpress/element';
import { Button, TextControl } from '@wordpress/components';
import type { JsonValue } from '../types';
import { useEditor, useEditorDispatch } from '../hooks';
import { boot } from '../boot';
import { ulid } from '../lib/ulid';
import {
	QR_CODES_MAX,
	QR_NAME_MAX,
	codeFor,
	qrMatrix,
	qrPath,
	qrSize,
	qrSvg,
	qrUrl,
	readQrCodes,
	type QrCode,
} from '../lib/qr';

/** Side length of the downloaded PNG, enough for a sharp print at poster size. */
const PNG_PIXELS = 2048;

/**
 * Hands a file to the browser's download handling.
 *
 * @param blob Blob.
 * @param name File name.
 */
function saveBlob( blob: Blob, name: string ) {
	const url = URL.createObjectURL( blob );
	const link = document.createElement( 'a' );
	link.href = url;
	link.download = name;
	document.body.appendChild( link );
	link.click();
	link.remove();
	URL.revokeObjectURL( url );
}

/**
 * Draws a symbol on a canvas and downloads it as a PNG.
 *
 * @param matrix Modules.
 * @param name   File name.
 */
function savePng( matrix: boolean[][], name: string ) {
	const size = qrSize( matrix );
	const scale = Math.max( 1, Math.floor( PNG_PIXELS / size ) );
	const offset = ( size - matrix.length ) / 2;
	const canvas = document.createElement( 'canvas' );
	canvas.width = canvas.height = size * scale;
	const ctx = canvas.getContext( '2d' );
	if ( ! ctx ) {
		return;
	}
	ctx.fillStyle = '#fff';
	ctx.fillRect( 0, 0, canvas.width, canvas.height );
	ctx.fillStyle = '#000';
	matrix.forEach( ( row, r ) =>
		row.forEach( ( dark, c ) => {
			if ( dark ) {
				ctx.fillRect(
					( c + offset ) * scale,
					( r + offset ) * scale,
					scale,
					scale
				);
			}
		} )
	);
	canvas.toBlob( ( blob ) => blob && saveBlob( blob, name ), 'image/png' );
}

function QrRow( {
	qr,
	pageUrl,
	slug,
	onRename,
	onRemove,
}: {
	qr: QrCode;
	pageUrl: string;
	slug: string;
	onRename: ( name: string ) => void;
	onRemove: () => void;
} ) {
	const [ copied, setCopied ] = useState( false );
	const url = qrUrl( pageUrl, qr.code );
	const matrix = useMemo( () => qrMatrix( url ), [ url ] );
	const size = qrSize( matrix );
	const file = `${ slug }-${ qr.code }`;
	return (
		<li className="cl-qr">
			<svg
				className="cl-qr__image"
				viewBox={ `0 0 ${ size } ${ size }` }
				shapeRendering="crispEdges"
				role="img"
				aria-label={ sprintf(
					/* translators: %s: name of a QR code. */
					__( 'QR code: %s', 'crazylinks' ),
					qr.name
				) }
			>
				<rect width={ size } height={ size } fill="#fff" />
				<path fill="#000" d={ qrPath( matrix ) } />
			</svg>
			<div className="cl-qr__body">
				<TextControl
					__next40pxDefaultSize
					__nextHasNoMarginBottom
					label={ __( 'Name', 'crazylinks' ) }
					value={ qr.name }
					maxLength={ QR_NAME_MAX }
					onChange={ ( v: string ) => v !== '' && onRename( v ) }
				/>
				<p className="cl-qr__url">{ url }</p>
				<div className="cl-qr__actions">
					<Button
						variant="secondary"
						size="small"
						onClick={ () => savePng( matrix, `${ file }.png` ) }
					>
						{ __( 'Download PNG', 'crazylinks' ) }
					</Button>
					<Button
						variant="secondary"
						size="small"
						onClick={ () =>
							saveBlob(
								new Blob( [ qrSvg( matrix ) ], {
									type: 'image/svg+xml',
								} ),
								`${ file }.svg`
							)
						}
					>
						{ __( 'Download SVG', 'crazylinks' ) }
					</Button>
					<Button
						variant="tertiary"
						size="small"
						onClick={ () => {
							window.navigator.clipboard
								?.writeText( url )
								.then( () => setCopied( true ) )
								.catch( () => setCopied( false ) );
						} }
					>
						{ copied
							? __( 'Link copied', 'crazylinks' )
							: __( 'Copy link', 'crazylinks' ) }
					</Button>
					<Button
						variant="tertiary"
						size="small"
						isDestructive
						onClick={ onRemove }
					>
						{ __( 'Remove', 'crazylinks' ) }
					</Button>
				</div>
			</div>
		</li>
	);
}

export default function QrCodes() {
	const stored = useEditor( ( s ) => s.getDoc().settings.qr_codes, [] );
	const slug = useEditor( ( s ) => s.getMeta().slug, [] );
	const { setSection } = useEditorDispatch();
	const [ name, setName ] = useState( '' );
	const codes = readQrCodes( stored );
	const pageUrl = slug ? `${ boot().post.baseUrl }${ slug }/` : '';
	const save = ( next: QrCode[] ) =>
		setSection(
			'settings',
			[ 'qr_codes' ],
			next.length ? ( next as unknown as JsonValue ) : undefined
		);
	const add = () => {
		const trimmed = name.trim();
		if ( trimmed === '' || codes.length >= QR_CODES_MAX ) {
			return;
		}
		save( [
			...codes,
			{
				id: ulid(),
				name: trimmed,
				code: codeFor(
					trimmed,
					codes.map( ( qr ) => qr.code )
				),
			},
		] );
		setName( '' );
	};

	if ( pageUrl === '' ) {
		return (
			<p className="cl-qr-note">
				{ __(
					'Give the page an address and save it first; QR codes point at that address.',
					'crazylinks'
				) }
			</p>
		);
	}
	return (
		<div className="cl-qr-codes">
			<p className="cl-qr-note">
				{ __(
					'Make one QR code for each place you print it: a conference badge, a flyer, a business card. They all open this page, and Analytics counts each one as its own source, so you can see which brought visitors and what they tapped. Renaming a QR code later does not change its picture. Changing the page address does, so already printed codes would stop working.',
					'crazylinks'
				) }
			</p>
			{ codes.length > 0 && (
				<ul className="cl-qr-list">
					{ codes.map( ( qr ) => (
						<QrRow
							key={ qr.id }
							qr={ qr }
							pageUrl={ pageUrl }
							slug={ slug }
							onRename={ ( v ) =>
								save(
									codes.map( ( other ) =>
										other.id === qr.id
											? { ...other, name: v }
											: other
									)
								)
							}
							onRemove={ () =>
								save(
									codes.filter(
										( other ) => other.id !== qr.id
									)
								)
							}
						/>
					) ) }
				</ul>
			) }
			{ codes.length < QR_CODES_MAX && (
				<form
					className="cl-qr-add"
					onSubmit={ ( event ) => {
						event.preventDefault();
						add();
					} }
				>
					<TextControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( 'New QR code', 'crazylinks' ) }
						placeholder={ __(
							'For example: Conference badge',
							'crazylinks'
						) }
						value={ name }
						maxLength={ QR_NAME_MAX }
						onChange={ setName }
					/>
					<Button
						variant="primary"
						type="submit"
						disabled={ name.trim() === '' }
					>
						{ __( 'Add QR code', 'crazylinks' ) }
					</Button>
				</form>
			) }
		</div>
	);
}
