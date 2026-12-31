<?php
/**
 * Product data for the Amazon product block, from Amazon's Creators API.
 *
 * @package CrazyLinks
 */

namespace CrazyLinks\Amazon;

use CrazyLinks\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * The one place that talks to Amazon. Two fixed addresses are requested and nothing else: the
 * Login with Amazon token endpoint of the marketplace's region, and the Creators API `getItems`
 * operation. Block props only ever supply a product id (ASIN, ten letters and digits), which
 * travels in the request body; the host and path never come from a page or a visitor.
 *
 * The link to the product is built here from the marketplace, the ASIN and the partner tag, so a
 * block works as an affiliate link with or without API access. The API adds the product's title
 * and image, which Amazon serves from its own image hosts. Both are kept for 12 hours and a
 * rendered page for at most 12 more, so nothing is shown past 24 hours (the Associates Program
 * limit for product content), and never as a "last good" copy: when Amazon does not answer, the
 * block falls back to its own title and no image.
 *
 * Normalized item: `asin` string, `title` string (plain text, '' if none), `image` string (https on
 * an Amazon image host, '' if none), `width` int, `height` int.
 */
final class Products {

	public const API_URL     = 'https://creatorsapi.amazon/catalog/v1/getItems';
	public const GEN_OPTION  = 'crazylinks_amazon_gen';
	public const TTL         = 12 * HOUR_IN_SECONDS;
	public const MISS_TTL    = 15 * MINUTE_IN_SECONDS;
	public const BACKOFF     = 5 * MINUTE_IN_SECONDS;
	public const MAX_IDS     = 10;
	private const ASIN       = '/^[A-Z0-9]{10}$/';
	private const SCOPE      = 'creatorsapi::default';
	private const STATUS_KEY = 'crazylinks_amazon_status';

	/**
	 * Seconds to wait for Amazon.
	 */
	private const REQUEST_TIMEOUT = 5;

	/**
	 * Marketplace host => region of its token endpoint.
	 */
	public const MARKETPLACES = [
		'www.amazon.com'    => 'na',
		'www.amazon.ca'     => 'na',
		'www.amazon.com.mx' => 'na',
		'www.amazon.com.br' => 'na',
		'www.amazon.co.uk'  => 'eu',
		'www.amazon.de'     => 'eu',
		'www.amazon.fr'     => 'eu',
		'www.amazon.it'     => 'eu',
		'www.amazon.es'     => 'eu',
		'www.amazon.nl'     => 'eu',
		'www.amazon.com.be' => 'eu',
		'www.amazon.ie'     => 'eu',
		'www.amazon.pl'     => 'eu',
		'www.amazon.se'     => 'eu',
		'www.amazon.com.tr' => 'eu',
		'www.amazon.in'     => 'eu',
		'www.amazon.ae'     => 'eu',
		'www.amazon.sa'     => 'eu',
		'www.amazon.eg'     => 'eu',
		'www.amazon.co.jp'  => 'fe',
		'www.amazon.sg'     => 'fe',
		'www.amazon.com.au' => 'fe',
	];

	/**
	 * Token endpoint per region.
	 */
	private const TOKEN_URLS = [
		'na' => 'https://api.amazon.com/auth/o2/token',
		'eu' => 'https://api.amazon.co.uk/auth/o2/token',
		'fe' => 'https://api.amazon.co.jp/auth/o2/token',
	];

	/**
	 * Hosts Amazon serves product images from. An image anywhere else is dropped.
	 */
	private const IMAGE_HOSTS = [ 'media-amazon.com', 'ssl-images-amazon.com' ];

	/**
	 * Items fetched or found missing during this request, by ASIN (null = no data).
	 *
	 * @var array<string, array<string, mixed>|null>
	 */
	private static array $memo = [];

	// ---------------------------------------------------------------------------------------------
	// Settings.

	/**
	 * A product id in canonical form, or '' when the value is not an ASIN.
	 *
	 * @param mixed $value Raw value.
	 */
	public static function sanitize_asin( $value ): string {
		$asin = is_string( $value ) ? strtoupper( trim( $value ) ) : '';
		return preg_match( self::ASIN, $asin ) ? $asin : '';
	}

	/**
	 * A partner (tracking) tag such as `mysite-20`, or '' when the value is not one.
	 *
	 * @param mixed $value Raw value.
	 */
	public static function sanitize_tag( $value ): string {
		$tag = is_string( $value ) ? trim( $value ) : '';
		return preg_match( '/^[A-Za-z0-9][A-Za-z0-9_-]{0,62}$/', $tag ) ? $tag : '';
	}

	/**
	 * A credential id or secret: one unbroken run of printable characters, or ''.
	 *
	 * @param mixed $value Raw value.
	 */
	public static function sanitize_credential( $value ): string {
		$value = is_string( $value ) ? trim( $value ) : '';
		return preg_match( '/^[A-Za-z0-9._|~+\/=-]{8,400}$/', $value ) ? $value : '';
	}

	/**
	 * The marketplace host, always one of MARKETPLACES.
	 */
	public static function marketplace(): string {
		$host = (string) Settings::get( 'amazon_marketplace' );
		return isset( self::MARKETPLACES[ $host ] ) ? $host : 'www.amazon.com';
	}

	/**
	 * The saved partner tag ('' when none).
	 */
	public static function partner_tag(): string {
		return self::sanitize_tag( Settings::get( 'amazon_partner_tag' ) );
	}

	/**
	 * Whether the API can be asked: a partner tag and both credentials are saved.
	 */
	public static function is_connected(): bool {
		return '' !== self::partner_tag() && '' !== self::credential_id() && '' !== self::credential_secret();
	}

	/**
	 * Saved credential id ('' when none).
	 */
	private static function credential_id(): string {
		return self::sanitize_credential( Settings::get( 'amazon_credential_id' ) );
	}

	/**
	 * Saved credential secret ('' when none). Never sent to the browser.
	 */
	public static function credential_secret(): string {
		return self::sanitize_credential( Settings::get( 'amazon_credential_secret' ) );
	}

	// ---------------------------------------------------------------------------------------------
	// Link and data.

	/**
	 * The product page for an ASIN on the saved marketplace, carrying the partner tag when one is
	 * saved. '' for anything that is not an ASIN.
	 *
	 * @param string $asin Product id.
	 */
	public static function url( string $asin ): string {
		$asin = self::sanitize_asin( $asin );
		if ( '' === $asin ) {
			return '';
		}
		$url = 'https://' . self::marketplace() . '/dp/' . $asin;
		$tag = self::partner_tag();
		return '' !== $tag ? $url . '?tag=' . rawurlencode( $tag ) : $url;
	}

	/**
	 * Title and image of one product, or null when the API is not connected, does not know the
	 * product or did not answer.
	 *
	 * @param string $asin Product id.
	 * @return array<string, mixed>|null
	 */
	public static function item( string $asin ): ?array {
		$asin = self::sanitize_asin( $asin );
		if ( '' === $asin ) {
			return null;
		}
		self::prime( [ $asin ] );
		return self::$memo[ $asin ] ?? null;
	}

	/**
	 * Loads several products with as few requests as possible (ten ids per request), so a page with
	 * several Amazon blocks costs one request. item() then answers from memory.
	 *
	 * @param array<int, mixed> $asins Product ids.
	 */
	public static function prime( array $asins ): void {
		$wanted = [];
		foreach ( $asins as $asin ) {
			$asin = self::sanitize_asin( $asin );
			if ( '' === $asin || array_key_exists( $asin, self::$memo ) ) {
				continue;
			}
			$hit = get_transient( self::cache_key( $asin ) );
			if ( is_array( $hit ) ) {
				// An empty array is a remembered miss.
				self::$memo[ $asin ] = $hit ? $hit : null;
				continue;
			}
			$wanted[ $asin ] = true;
		}
		if ( ! $wanted ) {
			return;
		}
		$wanted = array_keys( $wanted );
		if ( ! self::is_connected() || get_transient( self::backoff_key() ) ) {
			foreach ( $wanted as $asin ) {
				self::$memo[ $asin ] = null;
			}
			return;
		}
		foreach ( array_chunk( $wanted, self::MAX_IDS ) as $chunk ) {
			$found = self::fetch( $chunk );
			foreach ( $chunk as $asin ) {
				$item                = null === $found ? null : ( $found[ $asin ] ?? null );
				self::$memo[ $asin ] = $item;
				if ( null !== $found ) {
					// A product Amazon does not return is not asked for again for a while.
					set_transient( self::cache_key( $asin ), $item ?? [], $item ? self::TTL : self::MISS_TTL );
				}
			}
			if ( null === $found ) {
				// Amazon refused or did not answer: nothing is asked again for a few minutes.
				set_transient( self::backoff_key(), 1, self::BACKOFF );
				foreach ( $wanted as $asin ) {
					self::$memo[ $asin ] = self::$memo[ $asin ] ?? null;
				}
				return;
			}
		}
	}

	/**
	 * What Amazon said last time it was asked, for the settings screen and the editor.
	 *
	 * @return array{ok:bool, message:string, at:int}|null Null when it has not been asked yet.
	 */
	public static function status(): ?array {
		$status = get_transient( self::status_key() );
		return is_array( $status ) && isset( $status['ok'], $status['message'], $status['at'] ) ? [
			'ok'      => (bool) $status['ok'],
			'message' => (string) $status['message'],
			'at'      => (int) $status['at'],
		] : null;
	}

	/**
	 * Forgets cached products, the access token and the last status (a new generation number
	 * orphans every transient, which then expires on its own).
	 */
	public static function flush(): void {
		update_option( self::GEN_OPTION, self::generation() + 1, true );
		self::$memo = [];
	}

	/**
	 * Forgets what this request has already loaded, so the next read goes back to the cache. For
	 * long-running processes (WP-CLI, tests); a page view never needs it.
	 */
	public static function reset_memory(): void {
		self::$memo = [];
	}

	// ---------------------------------------------------------------------------------------------
	// Requests.

	/**
	 * Asks the Creators API for up to ten products. Returns items by ASIN, or null when the request
	 * failed (no token, refused, not eligible, down).
	 *
	 * @param string[] $asins Product ids.
	 * @return array<string, array<string, mixed>>|null
	 */
	private static function fetch( array $asins ): ?array {
		$token = self::token();
		if ( '' === $token ) {
			return null;
		}
		$marketplace = self::marketplace();
		$response    = self::post(
			self::API_URL,
			[
				'itemIds'     => array_values( $asins ),
				'itemIdType'  => 'ASIN',
				'marketplace' => $marketplace,
				'partnerTag'  => self::partner_tag(),
				'resources'   => [ 'images.primary.large', 'images.primary.medium', 'itemInfo.title' ],
			],
			[
				'Authorization' => 'Bearer ' . $token,
				'x-marketplace' => $marketplace,
			]
		);
		if ( null === $response ) {
			self::remember_status( false, __( 'Amazon did not answer.', 'crazylinks' ) );
			return null;
		}
		$data = $response['data'];
		// The documentation shows the list under both names.
		$list = $data['itemsResult']['items'] ?? $data['itemResults']['items'] ?? null;
		if ( 200 !== $response['code'] || ! is_array( $list ) ) {
			if ( 401 === $response['code'] ) {
				delete_transient( self::token_key() );
			}
			$message = self::error_text( $data );
			// A request that only names products Amazon does not offer is an answer, not a failure.
			if ( is_array( $data['errors'] ?? null ) && in_array( $response['code'], [ 200, 404 ], true ) ) {
				self::remember_status( true, $message );
				return [];
			}
			self::remember_status(
				false,
				'' !== $message ? $message : sprintf(
					/* translators: %d: HTTP status code. */
					__( 'Amazon answered with error %d.', 'crazylinks' ),
					$response['code']
				)
			);
			return null;
		}
		$out = [];
		foreach ( $list as $row ) {
			$item = is_array( $row ) ? self::normalize( $row ) : null;
			if ( null !== $item && in_array( $item['asin'], $asins, true ) ) {
				$out[ $item['asin'] ] = $item;
			}
		}
		self::remember_status( true, '' );
		return $out;
	}

	/**
	 * An access token, cached until shortly before it expires. '' when Amazon refuses the
	 * credentials or does not answer.
	 */
	private static function token(): string {
		$key = self::token_key();
		$hit = get_transient( $key );
		if ( is_string( $hit ) && '' !== $hit ) {
			return $hit;
		}
		$response = self::post(
			self::TOKEN_URLS[ self::MARKETPLACES[ self::marketplace() ] ],
			[
				'grant_type'    => 'client_credentials',
				'client_id'     => self::credential_id(),
				'client_secret' => self::credential_secret(),
				'scope'         => self::SCOPE,
			]
		);
		if ( null === $response ) {
			self::remember_status( false, __( 'Amazon did not answer.', 'crazylinks' ) );
			return '';
		}
		$token = $response['data']['access_token'] ?? '';
		if ( 200 !== $response['code'] || ! is_string( $token ) || '' === $token || strlen( $token ) > 4000 ) {
			$message = self::error_text( $response['data'] );
			self::remember_status( false, __( 'Amazon did not accept the credential ID and secret.', 'crazylinks' ) . ( '' !== $message ? ' ' . $message : '' ) );
			return '';
		}
		$expires = isset( $response['data']['expires_in'] ) && is_numeric( $response['data']['expires_in'] ) ? (int) $response['data']['expires_in'] : HOUR_IN_SECONDS;
		set_transient( $key, $token, max( MINUTE_IN_SECONDS, min( HOUR_IN_SECONDS, $expires ) - MINUTE_IN_SECONDS ) );
		return $token;
	}

	/**
	 * JSON POST to one of the fixed Amazon addresses. Returns the status code and the decoded body,
	 * or null when there was no usable answer.
	 *
	 * @param string                $url     One of TOKEN_URLS or API_URL.
	 * @param array<string, mixed>  $body    Request body.
	 * @param array<string, string> $headers Extra headers.
	 * @return array{code:int, data:array<mixed>}|null
	 */
	private static function post( string $url, array $body, array $headers = [] ): ?array {
		if ( self::API_URL !== $url && ! in_array( $url, self::TOKEN_URLS, true ) ) {
			return null;
		}
		$response = wp_remote_post(
			$url,
			[
				'timeout'             => self::REQUEST_TIMEOUT,
				'redirection'         => 0,
				'user-agent'          => 'CrazyLinks/' . CRAZYLINKS_VERSION,
				'headers'             => [
					'Content-Type' => 'application/json',
					'Accept'       => 'application/json',
				] + $headers,
				'body'                => (string) wp_json_encode( $body ),
				'reject_unsafe_urls'  => true,
				'limit_response_size' => MB_IN_BYTES,
			]
		);
		if ( is_wp_error( $response ) ) {
			return null;
		}
		$data = json_decode( (string) wp_remote_retrieve_body( $response ), true, 32 );
		return [
			'code' => (int) wp_remote_retrieve_response_code( $response ),
			'data' => is_array( $data ) ? $data : [],
		];
	}

	/**
	 * One API item into the plugin's shape; null without an ASIN.
	 *
	 * @param array<mixed> $row API item.
	 * @return array<string, mixed>|null
	 */
	private static function normalize( array $row ): ?array {
		$asin = self::sanitize_asin( $row['asin'] ?? '' );
		if ( '' === $asin ) {
			return null;
		}
		$out     = [
			'asin'   => $asin,
			'title'  => self::text( $row['itemInfo']['title']['displayValue'] ?? '', 200 ),
			'image'  => '',
			'width'  => 0,
			'height' => 0,
		];
		$primary = isset( $row['images']['primary'] ) && is_array( $row['images']['primary'] ) ? $row['images']['primary'] : [];
		foreach ( [ 'large', 'medium' ] as $size ) {
			$image = isset( $primary[ $size ] ) && is_array( $primary[ $size ] ) ? $primary[ $size ] : [];
			$url   = self::image_url( $image['url'] ?? '' );
			if ( '' !== $url ) {
				$out['image']  = $url;
				$out['width']  = isset( $image['width'] ) && is_numeric( $image['width'] ) ? max( 0, min( 5000, (int) $image['width'] ) ) : 0;
				$out['height'] = isset( $image['height'] ) && is_numeric( $image['height'] ) ? max( 0, min( 5000, (int) $image['height'] ) ) : 0;
				break;
			}
		}
		return $out;
	}

	/**
	 * An https image address on one of Amazon's image hosts, or ''.
	 *
	 * @param mixed $url Raw URL.
	 */
	private static function image_url( $url ): string {
		$clean = is_string( $url ) ? esc_url_raw( $url, [ 'https' ] ) : '';
		$parts = '' !== $clean ? wp_parse_url( $clean ) : false;
		if ( ! is_array( $parts ) || empty( $parts['host'] ) || ! empty( $parts['user'] ) || ! empty( $parts['pass'] ) || ! empty( $parts['port'] ) ) {
			return '';
		}
		$host = strtolower( (string) $parts['host'] );
		foreach ( self::IMAGE_HOSTS as $allowed ) {
			if ( $host === $allowed || str_ends_with( $host, '.' . $allowed ) ) {
				return $clean;
			}
		}
		return '';
	}

	/**
	 * The first error message in an API or token answer, as plain text ('' when there is none).
	 *
	 * @param array<mixed> $data Decoded body.
	 */
	private static function error_text( array $data ): string {
		$candidates = [
			$data['errors'][0]['message'] ?? null,
			$data['message'] ?? null,
			$data['error_description'] ?? null,
			$data['error'] ?? null,
		];
		foreach ( $candidates as $candidate ) {
			$text = self::text( $candidate, 300 );
			if ( '' !== $text ) {
				return $text;
			}
		}
		return '';
	}

	/**
	 * Plain text from Amazon's data: no tags, entities decoded (templates escape on output).
	 *
	 * @param mixed $value Raw value.
	 * @param int   $max   Maximum characters.
	 */
	private static function text( $value, int $max ): string {
		if ( ! is_string( $value ) ) {
			return '';
		}
		$text = preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( $value ), ENT_QUOTES, 'UTF-8' ) ) ?? '';
		return mb_substr( trim( $text ), 0, $max );
	}

	// ---------------------------------------------------------------------------------------------
	// Cache keys. Each carries the generation and the account, so new settings never serve old data.

	/**
	 * Cache generation, part of every cache key.
	 */
	private static function generation(): int {
		return (int) get_option( self::GEN_OPTION, 0 );
	}

	/**
	 * What every key depends on: generation, marketplace, tag and credential id.
	 */
	private static function scope(): string {
		return self::generation() . '|' . self::marketplace() . '|' . self::partner_tag() . '|' . self::credential_id();
	}

	/**
	 * Transient of one product.
	 *
	 * @param string $asin Product id.
	 */
	private static function cache_key( string $asin ): string {
		return 'crazylinks_amz_' . substr( md5( self::scope() . '|' . $asin ), 0, 24 );
	}

	/**
	 * Transient of the access token.
	 */
	private static function token_key(): string {
		return 'crazylinks_amz_token_' . substr( md5( self::scope() . '|' . self::credential_secret() ), 0, 16 );
	}

	/**
	 * Transient that marks a recent failure.
	 */
	private static function backoff_key(): string {
		return 'crazylinks_amz_down_' . substr( md5( self::scope() ), 0, 16 );
	}

	/**
	 * Transient of the last status.
	 */
	private static function status_key(): string {
		return self::STATUS_KEY . '_' . substr( md5( self::scope() ), 0, 16 );
	}

	/**
	 * Remembers what Amazon said.
	 *
	 * @param bool   $ok      Whether the request worked.
	 * @param string $message Amazon's message, or ours.
	 */
	private static function remember_status( bool $ok, string $message ): void {
		set_transient(
			self::status_key(),
			[
				'ok'      => $ok,
				'message' => $message,
				'at'      => time(),
			],
			WEEK_IN_SECONDS
		);
	}
}
