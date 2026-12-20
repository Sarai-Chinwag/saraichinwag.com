<?php
/**
 * Smoke tests that run under Homeboy's WordPress harness (WP_UnitTestCase).
 *
 * The Brain Monkey suites in tests/Unit need their own bootstrap (SMI_TestCase),
 * which the harness doesn't provide; they skip until ported.
 *
 * @package SellMyImages\Tests
 */

declare( strict_types = 1 );

if ( ! class_exists( 'WP_UnitTestCase' ) ) {
	return;
}

/**
 * @group sell-my-images
 */
class SellMyImagesSmokeTest extends WP_UnitTestCase {

	public function test_version_constant_matches_plugin_header(): void {
		$header = get_file_data( dirname( __DIR__ ) . '/sell-my-images.php', array( 'Version' => 'Version' ) );
		$this->assertSame( $header['Version'], SMI_VERSION );
	}

	public function test_4x_upscale_of_one_megapixel_costs_four_credits(): void {
		delete_option( 'smi_markup_percentage' );

		$result = \SellMyImages\Api\CostCalculator::calculate_cost_detailed( array( 'width' => 1000, 'height' => 1000 ), '4x' );

		$this->assertEquals( 4, $result['credits'] );
		$this->assertEquals( 0.16, $result['cost_usd'] );
		$this->assertEquals( 0.5, $result['customer_price'], 'Stripe minimum applies below $0.50' );
		$this->assertSame( array( 'width' => 4000, 'height' => 4000 ), $result['output_dimensions'] );
	}

	public function test_markup_option_drives_customer_price(): void {
		update_option( 'smi_markup_percentage', 100 );

		$result = \SellMyImages\Api\CostCalculator::calculate_cost_detailed( array( 'width' => 2000, 'height' => 2000 ), '8x' );

		// 16000x16000 = 256 MP -> 64 credits -> $2.56 cost -> $5.12 at 100% markup.
		$this->assertEquals( 64, $result['credits'] );
		$this->assertEquals( 5.12, $result['customer_price'] );
	}

	public function test_create_tables_succeeds_when_the_table_already_exists(): void {
		// Reactivation runs create_tables() against an existing, unchanged table.
		$this->assertTrue( \SellMyImages\Managers\DatabaseManager::create_tables() );
		$this->assertTrue( \SellMyImages\Managers\DatabaseManager::create_tables() );
	}

	public function test_invalid_resolution_costs_nothing(): void {
		$result = \SellMyImages\Api\CostCalculator::calculate_cost_detailed( array( 'width' => 1000, 'height' => 1000 ), '3x' );

		$this->assertSame( 0, $result['credits'] );
	}
}
