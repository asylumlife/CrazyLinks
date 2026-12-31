<?php
/**
 * Amazon product lookup for the editor's Amazon product field.
 *
 * @package CrazyLinks
 */

namespace CrazyLinks\Rest;

use CrazyLinks\Amazon\Products;

defined( 'ABSPATH' ) || exit;

/**
 * GET /crazylinks/v1/amazon/item?asin=B000000000. Proxies Products::item(); the request carries
 * only a product id, never an address.
 */
final class AmazonController {

	/**
	 * Routes.
	 */
	public function register_routes(): void {
		register_rest_route(
			RestRoutes::NS,
			'/amazon/item',
			[
				[
					'methods'             => \WP_REST_Server::READABLE,
					'callback'            => [ $this, 'get_item' ],
					'permission_callback' => [ $this, 'permissions_check' ],
					'args'                => [
						'asin' => [
							'type'              => 'string',
							'required'          => true,
							'sanitize_callback' => static fn( $value ) => Products::sanitize_asin( $value ),
						],
					],
				],
			]
		);
	}

	/**
	 * Needs edit_crazylinks_pages.
	 *
	 * @return true|\WP_Error
	 */
	public function permissions_check() {
		return current_user_can( 'edit_crazylinks_pages' ) ? true : RestRoutes::forbidden();
	}

	/**
	 * One product: `{connected, has_tag, url, item: {asin, title, image}|null, message}`. `message`
	 * is what Amazon said when it refused the request, so the editor can show why there is no picture.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function get_item( $request ) {
		$asin = (string) $request['asin'];
		if ( '' === $asin ) {
			return new \WP_Error( 'crazylinks_invalid_asin', __( 'That is not an Amazon product ID.', 'crazylinks' ), [ 'status' => 400 ] );
		}
		$item   = Products::item( $asin );
		$status = Products::status();
		return rest_ensure_response(
			[
				'connected' => Products::is_connected(),
				'has_tag'   => '' !== Products::partner_tag(),
				'url'       => Products::url( $asin ),
				'item'      => $item ? [
					'asin'  => (string) $item['asin'],
					'title' => (string) $item['title'],
					'image' => (string) $item['image'],
				] : null,
				'message'   => null === $item && $status && ! $status['ok'] ? $status['message'] : '',
			]
		);
	}
}
