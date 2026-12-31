<?php
/**
 * Named QR codes: validation, addresses and how their scans are reported.
 *
 * @package CrazyLinks
 */

namespace CrazyLinks\Tests;

use CrazyLinks\Analytics\Activity;
use CrazyLinks\Analytics\QrCodes;
use CrazyLinks\Analytics\Summary;
use CrazyLinks\Schema\PageValidator;

/**
 * Each QR code of a page is its own traffic source.
 */
class QrCodesTest extends TestCase {

	private const QR_BADGE = '01HZZZZZZZZZZZZZZZZZZZZQR1';
	private const QR_FLYER = '01HZZZZZZZZZZZZZZZZZZZZQR2';

	private function page_with_codes(): int {
		$settings = [
			'qr_codes' => [
				[
					'id'   => self::QR_BADGE,
					'name' => 'Conference badge',
					'code' => 'conference-badge',
				],
				[
					'id'   => self::QR_FLYER,
					'name' => 'Flyer',
					'code' => 'flyer',
				],
			],
		];
		return (int) $this->make_page( $this->doc( [], $settings ) )->ID;
	}

	private function event( int $page_id, string $type, string $visitor, string $time, array $extra = [] ): void {
		global $wpdb;
		$wpdb->insert(
			$wpdb->prefix . 'crazylinks_events',
			array_merge(
				[
					'page_id'      => $page_id,
					'type'         => $type,
					'ts'           => self::day( 1 ) . ' ' . $time,
					'visitor_hash' => $visitor,
					'device'       => 'mobile',
				],
				$extra
			)
		);
	}

	public function test_codes_are_saved_and_named(): void {
		$id = $this->page_with_codes();
		$this->assertSame(
			[
				'conference-badge' => 'Conference badge',
				'flyer'            => 'Flyer',
			],
			QrCodes::names( $id )
		);
	}

	public function test_a_code_must_be_a_slug_and_have_a_name(): void {
		wp_set_current_user( self::factory()->user->create( [ 'role' => 'administrator' ] ) );
		foreach ( [
			[ 'id' => self::QR_BADGE, 'name' => 'Badge', 'code' => 'Has Spaces' ],
			[ 'id' => self::QR_BADGE, 'name' => 'Badge', 'code' => '-leading' ],
			[ 'id' => self::QR_BADGE, 'name' => '', 'code' => 'badge' ],
			[ 'id' => self::QR_BADGE, 'name' => 'Badge' ],
		] as $qr ) {
			$result = ( new PageValidator() )->validate( $this->doc( [], [ 'qr_codes' => [ $qr ] ] ), get_current_user_id() );
			$this->assertFalse( $result->is_valid(), wp_json_encode( $qr ) );
		}
	}

	public function test_the_address_carries_the_code_as_its_source(): void {
		$id  = $this->page_with_codes();
		$url = QrCodes::url( $id, 'flyer' );
		$this->assertStringStartsWith( (string) get_permalink( $id ), $url );
		$this->assertStringContainsString( 'utm_source=qr-flyer', $url );
		$this->assertStringContainsString( 'utm_medium=qr', $url );
	}

	public function test_source_names(): void {
		$names = [ 'flyer' => 'Flyer' ];
		$this->assertSame( [ 'qr:flyer', 'QR code: Flyer' ], Summary::source_name( 'QR-Flyer', '', '', true, $names ) );
		$this->assertSame( [ 'qr:old-poster', 'QR code: old-poster' ], Summary::source_name( 'qr-old-poster', '', '', true, $names ), 'A deleted code is shown by its code' );
		$this->assertSame( [ 'utm:qr-', 'qr-' ], Summary::source_name( 'qr-', '', '', true, $names ) );
		$this->assertSame( [ 'utm:qrcode', 'qrcode' ], Summary::source_name( 'qrcode', '', '', true, $names ) );
		$this->assertNull( QrCodes::source( 'newsletter', $names ) );
	}

	public function test_each_code_is_its_own_source_in_the_report_and_the_activity_list(): void {
		$id = $this->page_with_codes();
		// Two people scan the badge and one of them clicks; one scans the flyer; one arrives from Instagram.
		$this->event( $id, 'view', 'b1', '10:00:00', [ 'utm_source' => 'qr-conference-badge', 'utm_medium' => 'qr' ] );
		$this->event( $id, 'click', 'b1', '10:00:10', [ 'block_id' => self::LINK_A ] );
		$this->event( $id, 'view', 'b2', '10:05:00', [ 'utm_source' => 'qr-conference-badge', 'utm_medium' => 'qr', 'in_app' => 'instagram' ] );
		$this->event( $id, 'view', 'f1', '11:00:00', [ 'utm_source' => 'qr-flyer', 'utm_medium' => 'qr' ] );
		$this->event( $id, 'view', 'ig', '12:00:00', [ 'in_app' => 'instagram' ] );

		$report  = Summary::report( $id, self::day( 2 ), self::day( 0 ) );
		$sources = array_column( $report['sources'], null, 'source' );
		$this->assertSame( [ 'QR code: Conference badge', 2, 1 ], [ $sources['qr:conference-badge']['label'], $sources['qr:conference-badge']['views'], $sources['qr:conference-badge']['clicks'] ] );
		$this->assertSame( 'One', $sources['qr:conference-badge']['top'][0]['title'] );
		$this->assertSame( [ 'QR code: Flyer', 1, 0 ], [ $sources['qr:flyer']['label'], $sources['qr:flyer']['views'], $sources['qr:flyer']['clicks'] ] );
		$this->assertSame( 1, $sources['instagram']['views'], 'A scan opened in an in-app browser still counts for the QR code' );

		$visits = Activity::visits( $id, self::day( 2 ), self::day( 0 ), Summary::link_titles( $report['blocks'] ) )['visits'];
		$this->assertSame(
			[ 'Instagram', 'QR code: Flyer', 'QR code: Conference badge', 'QR code: Conference badge' ],
			array_column( $visits, 'label' )
		);
	}
}
