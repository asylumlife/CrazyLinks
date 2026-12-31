<?php
/**
 * Named QR codes of a link page.
 *
 * @package CrazyLinks
 */

namespace CrazyLinks\Analytics;

use CrazyLinks\PageStore;

defined( 'ABSPATH' ) || exit;

/**
 * A page can have several QR codes, one per place it is printed (a conference badge, a flyer, a
 * business card). They all open the same page; each carries its own campaign tag so its scans show
 * up as their own traffic source. The codes live in the page document under `settings.qr_codes`
 * and the images are drawn in the editor, so nothing here generates a picture.
 *
 * The tag is `utm_source=qr-{code}`. A code is set once when the QR code is created and never
 * changes, so renaming a QR code keeps its printed copies and its history.
 */
final class QrCodes {

	/**
	 * Prefix of the `utm_source` value a QR code carries.
	 */
	public const SOURCE_PREFIX = 'qr-';

	/**
	 * The `utm_medium` value a QR code carries.
	 */
	public const MEDIUM = 'qr';

	/**
	 * The address a QR code points at.
	 *
	 * @param int    $page_id Page id.
	 * @param string $code    The QR code's code.
	 */
	public static function url( int $page_id, string $code ): string {
		return add_query_arg(
			[
				'utm_source' => self::SOURCE_PREFIX . $code,
				'utm_medium' => self::MEDIUM,
			],
			(string) get_permalink( $page_id )
		);
	}

	/**
	 * Names of a page's QR codes, keyed by code.
	 *
	 * @param int $page_id Page id.
	 * @return array<string, string>
	 */
	public static function names( int $page_id ): array {
		$doc   = PageStore::get_document( $page_id ) ?? [];
		$names = [];
		foreach ( (array) ( $doc['settings']['qr_codes'] ?? [] ) as $qr ) {
			if ( is_array( $qr ) && isset( $qr['code'], $qr['name'] ) ) {
				$names[ (string) $qr['code'] ] = (string) $qr['name'];
			}
		}
		return $names;
	}

	/**
	 * The traffic source for a `utm_source` value, when it belongs to a QR code.
	 *
	 * @param string                $utm_source Lower-cased `utm_source`.
	 * @param array<string, string> $names      Names from names(); a code that was since deleted is shown by its code.
	 * @return array{0:string, 1:string}|null Source key and label, or null when the value is not a QR code's.
	 */
	public static function source( string $utm_source, array $names = [] ): ?array {
		if ( ! str_starts_with( $utm_source, self::SOURCE_PREFIX ) ) {
			return null;
		}
		$code = substr( $utm_source, strlen( self::SOURCE_PREFIX ) );
		if ( '' === $code ) {
			return null;
		}
		/* translators: %s: the name the owner gave a QR code, for example "Conference badge". */
		return [ 'qr:' . $code, sprintf( __( 'QR code: %s', 'crazylinks' ), $names[ $code ] ?? $code ) ];
	}
}
