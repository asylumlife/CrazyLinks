<?php
/**
 * Amazon product block: Creators API client, settings, rendering, /go/ and the editor lookup.
 *
 * @package CrazyLinks
 */

namespace CrazyLinks\Tests;

use CrazyLinks\Amazon\Products;
use CrazyLinks\Analytics\ClickRedirect;
use CrazyLinks\Analytics\Visitor;
use CrazyLinks\Settings;

/**
 * A fake HTTP layer (pre_http_request) stands in for Amazon; no test touches the network.
 */
class AmazonBlockTest extends TestCase {

	private const BLOCK = '01HZZZZZZZZZZZZZZZZZZZZZZA';
	private const ASIN  = 'B09B2SBHQK';
	private const OTHER = 'B09B8V1LZ3';
	private const IMAGE = 'https://m.media-amazon.com/images/I/41cNJGm9ZFL._SL500_.jpg';

	/**
	 * Requests made: URL, decoded body and headers.
	 *
	 * @var array<int, array{url:string, body:array<mixed>, headers:array<string, string>}>
	 */
	private array $requests = [];

	/**
	 * What the fake API answers to getItems: a callable( array $body ) returning [ code, body ].
	 *
	 * @var callable
	 */
	private $answer;

	/**
	 * What the fake token endpoint answers: [ code, body ].
	 *
	 * @var array{0:int, 1:array<string, mixed>}
	 */
	private array $token = [ 200, [ 'access_token' => 'Atc|token', 'expires_in' => 3600 ] ];

	public function set_up(): void {
		parent::set_up();
		$this->requests = [];
		$this->answer   = fn( array $body ) => [ 200, [ 'itemsResult' => [ 'items' => array_map( fn( $asin ) => $this->item( (string) $asin ), $body['itemIds'] ) ] ] ];
		add_filter( 'pre_http_request', [ $this, 'fake_http' ], 10, 3 );
		$this->connect();
	}

	public function tear_down(): void {
		remove_filter( 'pre_http_request', [ $this, 'fake_http' ], 10 );
		remove_all_filters( 'crazylinks_amazon_disclosure' );
		delete_option( Settings::OPTION );
		Products::flush();
		parent::tear_down();
	}

	/**
	 * Saves Amazon settings and forgets cached data.
	 *
	 * @param array<string, mixed> $settings Overrides.
	 */
	private function connect( array $settings = [] ): void {
		update_option(
			Settings::OPTION,
			array_merge(
				Settings::defaults(),
				[
					'amazon_partner_tag'       => 'mysite-20',
					'amazon_credential_id'     => 'amzn1.application-oa2-client.abc123',
					'amazon_credential_secret' => 'amzn1.oa2-cs.v1.secret9876',
				],
				$settings
			)
		);
		Products::flush();
	}

	/**
	 * The fake transport.
	 *
	 * @param mixed                $pre  Preempt.
	 * @param array<string, mixed> $args Request args.
	 * @param string               $url  URL.
	 * @return mixed
	 */
	public function fake_http( $pre, $args, $url ) {
		unset( $pre );
		$body             = (array) json_decode( (string) ( $args['body'] ?? '' ), true );
		$this->requests[] = [
			'url'     => $url,
			'body'    => $body,
			'headers' => (array) ( $args['headers'] ?? [] ),
		];
		if ( Products::API_URL === $url ) {
			$answer = ( $this->answer )( $body );
		} else {
			$answer = $this->token;
		}
		if ( null === $answer ) {
			return new \WP_Error( 'http_request_failed', 'down' );
		}
		return [
			'headers'  => [],
			'body'     => (string) wp_json_encode( $answer[1] ),
			'response' => [
				'code'    => $answer[0],
				'message' => '',
			],
			'cookies'  => [],
			'filename' => null,
		];
	}

	/**
	 * A Creators API item.
	 *
	 * @param string $asin  Product id.
	 * @param string $title Title.
	 * @param string $image Image URL.
	 * @return array<string, mixed>
	 */
	private function item( string $asin, string $title = 'Echo Show 5', string $image = self::IMAGE ): array {
		return [
			'asin'          => $asin,
			'detailPageURL' => 'https://www.amazon.com/dp/' . $asin . '?tag=mysite-20',
			'images'        => [
				'primary' => [
					'large'  => [
						'url'    => $image,
						'width'  => 500,
						'height' => 333,
					],
					'medium' => null,
				],
			],
			'itemInfo'      => [ 'title' => [ 'displayValue' => $title ] ],
		];
	}

	/**
	 * Requests to the getItems operation.
	 *
	 * @return array<int, array{url:string, body:array<mixed>, headers:array<string, string>}>
	 */
	private function api_requests(): array {
		return array_values( array_filter( $this->requests, static fn( $r ) => Products::API_URL === $r['url'] ) );
	}

	/**
	 * A document with one Amazon block.
	 *
	 * @param array<string, mixed> $props Props.
	 * @return array<string, mixed>
	 */
	private function amazon_doc( array $props ): array {
		return $this->doc(
			[
				[
					'id'       => self::BLOCK,
					'type'     => 'amazon',
					'tracking' => true,
					'props'    => $props,
				],
			]
		);
	}

	// ---------------------------------------------------------------------------------------------
	// Client.

	public function test_item_is_fetched_with_a_token_normalized_and_cached(): void {
		$this->answer = fn() => [ 200, [ 'itemsResult' => [ 'items' => [ $this->item( self::ASIN, 'Echo &amp; <b>Show</b>' ) ] ] ] ];
		$item         = Products::item( strtolower( self::ASIN ) );
		$this->assertSame( self::ASIN, $item['asin'] );
		$this->assertSame( 'Echo & Show', $item['title'] );
		$this->assertSame( self::IMAGE, $item['image'] );
		$this->assertSame( 500, $item['width'] );

		$this->assertSame( 'https://api.amazon.com/auth/o2/token', $this->requests[0]['url'] );
		$this->assertSame( 'client_credentials', $this->requests[0]['body']['grant_type'] );
		$this->assertSame( 'creatorsapi::default', $this->requests[0]['body']['scope'] );
		$api = $this->api_requests()[0];
		$this->assertSame( 'Bearer Atc|token', $api['headers']['Authorization'] );
		$this->assertSame( 'www.amazon.com', $api['headers']['x-marketplace'] );
		$this->assertSame( [ self::ASIN ], $api['body']['itemIds'] );
		$this->assertSame( 'mysite-20', $api['body']['partnerTag'] );

		Products::reset_memory();
		Products::item( self::ASIN );
		$this->assertCount( 2, $this->requests, 'The second read comes from the transient.' );
		$this->assertTrue( Products::status()['ok'] );
	}

	public function test_the_other_response_name_and_the_marketplace_region_are_handled(): void {
		$this->connect( [ 'amazon_marketplace' => 'www.amazon.co.uk' ] );
		$this->answer = fn() => [ 200, [ 'itemResults' => [ 'items' => [ $this->item( self::ASIN ) ] ] ] ];
		$this->assertSame( 'Echo Show 5', Products::item( self::ASIN )['title'] );
		$this->assertSame( 'https://api.amazon.co.uk/auth/o2/token', $this->requests[0]['url'] );
		$this->assertSame( 'https://www.amazon.co.uk/dp/' . self::ASIN . '?tag=mysite-20', Products::url( self::ASIN ) );
	}

	public function test_several_products_cost_one_request(): void {
		Products::prime( [ self::ASIN, self::OTHER, 'not an asin', self::ASIN ] );
		$this->assertCount( 1, $this->api_requests() );
		$this->assertSame( [ self::ASIN, self::OTHER ], $this->api_requests()[0]['body']['itemIds'] );
		$this->assertSame( self::OTHER, Products::item( self::OTHER )['asin'] );
		$this->assertCount( 1, $this->api_requests() );
	}

	public function test_an_image_outside_amazons_hosts_is_dropped(): void {
		foreach ( [ 'https://evil.example/x.jpg', 'http://m.media-amazon.com/x.jpg', 'https://media-amazon.com.evil.example/x.jpg', 'javascript:alert(1)' ] as $n => $image ) {
			Products::flush();
			$this->answer = fn() => [ 200, [ 'itemsResult' => [ 'items' => [ $this->item( self::ASIN, 'T', $image ) ] ] ] ];
			$this->assertSame( '', Products::item( self::ASIN )['image'], "Image $n" );
		}
	}

	public function test_a_refusal_is_remembered_and_not_repeated(): void {
		$this->answer = fn() => [ 403, [ 'message' => 'Your account does not meet the eligibility requirements.' ] ];
		$this->assertNull( Products::item( self::ASIN ) );
		$status = Products::status();
		$this->assertFalse( $status['ok'] );
		$this->assertStringContainsString( 'eligibility', $status['message'] );

		Products::reset_memory();
		$this->assertNull( Products::item( self::OTHER ) );
		$this->assertCount( 1, $this->api_requests(), 'Amazon is not asked again during the back-off.' );
	}

	public function test_rejected_credentials_never_reach_the_api(): void {
		$this->token = [ 400, [ 'error' => 'invalid_client', 'error_description' => 'Client authentication failed' ] ];
		$this->assertNull( Products::item( self::ASIN ) );
		$this->assertCount( 0, $this->api_requests() );
		$this->assertStringContainsString( 'Client authentication failed', Products::status()['message'] );
	}

	public function test_an_unknown_product_is_a_short_miss_not_a_failure(): void {
		$this->answer = fn() => [ 200, [ 'errors' => [ [ 'code' => 'ItemNotAccessible', 'message' => 'Not accessible.' ] ], 'itemsResult' => [ 'items' => [] ] ] ];
		$this->assertNull( Products::item( self::ASIN ) );
		Products::reset_memory();
		$this->assertNull( Products::item( self::ASIN ) );
		$this->assertCount( 1, $this->api_requests() );
		$this->answer = fn() => [ 200, [ 'itemsResult' => [ 'items' => [ $this->item( self::OTHER ) ] ] ] ];
		$this->assertNotNull( Products::item( self::OTHER ), 'Other products are still asked for.' );
	}

	public function test_nothing_is_requested_without_credentials(): void {
		$this->connect( [ 'amazon_credential_secret' => '' ] );
		$this->assertFalse( Products::is_connected() );
		$this->assertNull( Products::item( self::ASIN ) );
		$this->assertCount( 0, $this->requests );
		$this->assertSame( 'https://www.amazon.com/dp/' . self::ASIN . '?tag=mysite-20', Products::url( self::ASIN ) );
		$this->connect( [ 'amazon_partner_tag' => '' ] );
		$this->assertSame( 'https://www.amazon.com/dp/' . self::ASIN, Products::url( self::ASIN ) );
		$this->assertSame( '', Products::url( 'nope' ) );
	}

	// ---------------------------------------------------------------------------------------------
	// Settings.

	public function test_settings_keep_the_secret_behind_its_mask_and_reject_bad_values(): void {
		$saved = Settings::all();
		$out   = Settings::sanitize(
			[
				'amazon_marketplace'       => 'www.amazon.de',
				'amazon_partner_tag'       => 'shop-21',
				'amazon_credential_id'     => $saved['amazon_credential_id'],
				'amazon_credential_secret' => '••••••••••••9876',
				'amazon_disclosure'        => '1',
			]
		);
		$this->assertSame( 'www.amazon.de', $out['amazon_marketplace'] );
		$this->assertSame( 'shop-21', $out['amazon_partner_tag'] );
		$this->assertSame( $saved['amazon_credential_secret'], $out['amazon_credential_secret'], 'The mask keeps the stored secret' );
		$this->assertTrue( $out['amazon_disclosure'] );

		$out = Settings::sanitize(
			[
				'amazon_marketplace'       => 'evil.example',
				'amazon_partner_tag'       => 'bad tag"><script>',
				'amazon_credential_secret' => '',
			]
		);
		$this->assertSame( 'www.amazon.com', $out['amazon_marketplace'] );
		$this->assertSame( 'mysite-20', $out['amazon_partner_tag'], 'An invalid tag keeps the previous one' );
		$this->assertSame( '', $out['amazon_credential_secret'], 'Clearing the field removes the secret' );
		$this->assertFalse( $out['amazon_disclosure'] );

		$out = Settings::sanitize( [ 'analytics' => '1' ] );
		$this->assertSame( 'mysite-20', $out['amazon_partner_tag'], 'A partial update without the section leaves it alone' );
		$this->assertTrue( $out['amazon_disclosure'] );
	}

	// ---------------------------------------------------------------------------------------------
	// Rendering.

	public function test_card_shows_amazons_image_and_title_with_a_sponsored_link(): void {
		$html = $this->render_as_admin( $this->amazon_doc( [ 'asin' => self::ASIN ] ) );
		$this->assertStringContainsString( 'src="' . self::IMAGE . '"', $html );
		$this->assertStringContainsString( 'Echo Show 5', $html );
		$this->assertStringContainsString( 'href="https://www.amazon.com/dp/' . self::ASIN . '?tag=mysite-20"', $html );
		$this->assertStringContainsString( 'rel="sponsored nofollow noopener"', $html );
		$this->assertStringContainsString( 'View on Amazon', $html );
		$this->assertSame( 1, substr_count( $html, 'As an Amazon Associate I earn from qualifying purchases.' ) );
		$this->assert_no_injection( $html );
	}

	public function test_own_title_wins_and_the_disclosure_prints_once(): void {
		$doc              = $this->amazon_doc( [ 'asin' => self::ASIN, 'title' => 'My pick', 'display' => 'button', 'button_text' => 'Get it' ] );
		$second           = $doc['blocks'][0];
		$second['id']     = '01HZZZZZZZZZZZZZZZZZZZZZZB';
		$second['props']  = [ 'asin' => self::OTHER ];
		$doc['blocks'][]  = $second;
		$html             = $this->render_as_admin( $doc );
		$this->assertStringContainsString( 'My pick', $html );
		$this->assertStringContainsString( 'aria-label="Get it: My pick"', $html );
		$this->assertSame( 1, substr_count( $html, 'cl-amazon__note' ) );
		$this->assertCount( 1, $this->api_requests(), 'Both blocks are fetched in one request.' );
	}

	public function test_without_the_api_the_block_is_still_a_link(): void {
		$this->connect( [ 'amazon_credential_id' => '', 'amazon_disclosure' => false ] );
		$html = $this->render_as_admin( $this->amazon_doc( [ 'asin' => self::ASIN, 'title' => 'My pick' ] ) );
		$this->assertStringContainsString( 'href="https://www.amazon.com/dp/' . self::ASIN . '?tag=mysite-20"', $html );
		$this->assertStringContainsString( 'My pick', $html );
		$this->assertStringNotContainsString( '<img class="cl-product__img"', $html );
		$this->assertStringNotContainsString( 'cl-amazon__note', $html );
		$this->assertCount( 0, $this->requests );
	}

	public function test_hostile_api_text_is_escaped(): void {
		$this->answer = fn() => [ 200, [ 'itemsResult' => [ 'items' => [ $this->item( self::ASIN, '"><script>alert(1)</script><img src=x onerror=alert(1)>' ) ] ] ] ];
		$this->assert_no_injection( $this->render_as_admin( $this->amazon_doc( [ 'asin' => self::ASIN ] ) ) );
	}

	public function test_empty_block_renders_nothing_and_a_bad_asin_is_invalid(): void {
		$html = $this->render_as_admin( $this->amazon_doc( [] ) );
		$this->assertStringNotContainsString( 'cl-amazon', $html );
		$this->assertStringContainsString( 'Amazon product block', $this->render_as_admin( $this->amazon_doc( [] ), 'preview' ) );
		$this->assertFalse( $this->validate_as_admin( $this->amazon_doc( [ 'asin' => 'https://www.amazon.com/dp/' . self::ASIN ] ) )->is_valid() );
		$this->assertFalse( $this->validate_as_admin( $this->amazon_doc( [ 'asin' => strtolower( self::ASIN ) ] ) )->is_valid() );
	}

	// ---------------------------------------------------------------------------------------------
	// /go/ and the editor lookup.

	public function test_tracked_block_links_through_go_and_redirects_to_amazon(): void {
		$doc  = $this->amazon_doc( [ 'asin' => self::ASIN ] );
		$html = $this->render_as_admin( $doc, 'standalone', true );
		$this->assertMatchesRegularExpression( '#href="[^"]*(/go/|crazylinks_go=)' . self::BLOCK . '/?"#', $html );

		$post   = $this->make_page( $doc );
		$result = ( new ClickRedirect() )->resolve( $post, self::BLOCK, new Visitor( '203.0.113.7', 'Mozilla/5.0', '' ) );
		$this->assertSame( 302, $result['status'] );
		$this->assertStringStartsWith( 'https://www.amazon.com/dp/' . self::ASIN . '?tag=mysite-20', $result['location'] );
		$this->assertSame( 404, ( new ClickRedirect() )->resolve( $post, self::BLOCK, new Visitor( '203.0.113.8', 'Mozilla/5.0', '' ), '7' )['status'] );
		$this->assertCount( 1, $this->events() );
	}

	/**
	 * GET /amazon/item for one id.
	 *
	 * @param string $asin Product id.
	 */
	private function lookup( string $asin ): \WP_REST_Response {
		$req = new \WP_REST_Request( 'GET', '/crazylinks/v1/amazon/item' );
		$req->set_query_params( [ 'asin' => $asin ] );
		return rest_get_server()->dispatch( $req );
	}

	public function test_lookup_route_reports_the_item_or_amazons_reason(): void {
		wp_set_current_user( $this->admin() );
		$data = $this->lookup( strtolower( self::ASIN ) )->get_data();
		$this->assertTrue( $data['connected'] );
		$this->assertSame( 'Echo Show 5', $data['item']['title'] );
		$this->assertSame( self::IMAGE, $data['item']['image'] );
		$this->assertArrayNotHasKey( 'secret', $data );

		Products::flush();
		$this->answer = fn() => [ 403, [ 'errors' => [ [ 'code' => 'AccessDenied', 'message' => 'Not eligible yet.' ] ] ] ];
		$data         = $this->lookup( self::ASIN )->get_data();
		$this->assertNull( $data['item'] );
		$this->assertSame( 'Not eligible yet.', $data['message'] );

		$this->assertSame( 400, $this->lookup( 'nope' )->get_status() );
		wp_set_current_user( 0 );
		$this->assertSame( 401, $this->lookup( self::ASIN )->get_status() );
	}
}
