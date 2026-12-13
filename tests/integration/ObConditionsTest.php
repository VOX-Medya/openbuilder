<?php
/**
 * Live WordPress coverage for the OpenBuilder display conditions.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Effects\Conditions {
	/** Test clock; outside a test it delegates to WordPress unchanged. */
	function current_datetime() {
		return \ObConditionsTest::$now ?? \current_datetime();
	}
}

namespace {

use OpenBuilder\Widgets\Effects\Conditions\Ob_Conditions;
use OpenBuilder\Widgets\Effects\Conditions\Ob_Woo_Conditions;
use OpenBuilder\Widgets\Effects\Display_Conditions_Checker;
use PHPUnit\Framework\TestCase;

class ObConditionsTest extends TestCase {
	public static $now;
	private $checker;
	private $saved;
	private $post_id;
	private $user_id;
	private $product;
	private $order;
	private $woo_saved;
	private $saved_hooks;
	private $timezone_filter;

	protected function setUp(): void {
		$this->saved = array(
			'get' => $_GET, 'server' => $_SERVER, 'request' => $_REQUEST,
			'post_exists' => array_key_exists( 'post', $GLOBALS ),
			'post' => $GLOBALS['post'] ?? null, 'user' => get_current_user_id(),
		);
		$this->checker = new Display_Conditions_Checker();
		$this->post_id = wp_insert_post( array( 'post_title' => 'OB condition fixture', 'post_status' => 'publish', 'post_type' => 'post' ), true );
		$this->assertNotWPError( $this->post_id );
		$GLOBALS['post'] = get_post( $this->post_id );
		$this->user_id = wp_insert_user( array( 'user_login' => 'ob_conditions_' . wp_generate_uuid4(), 'user_pass' => wp_generate_password(), 'user_email' => wp_generate_uuid4() . '@example.invalid' ) );
		$this->assertNotWPError( $this->user_id );
		wp_set_current_user( $this->user_id );
		update_post_meta( $this->post_id, 'ob_test_value', 'Blue Sky' );
		update_user_meta( $this->user_id, 'ob_test_value', 'Blue Sky' );
		foreach ( array( 'session_tokens', 'password_hint', 'api_secret', 'access_token' ) as $key ) {
			update_user_meta( $this->user_id, $key, 'private-fixture' );
		}
		unset( $_SERVER['HTTP_SEC_CH_UA_MOBILE'], $_REQUEST['_wp_http_referer'] );
		if ( 0 === strpos( $this->getName(), 'test_woo_' ) ) {
			if ( ! Ob_Woo_Conditions::active() ) {
				$this->markTestSkipped( 'WooCommerce is not active.' );
			}
			$this->saved_hooks = array_map( static function ( $hook ) { return clone $hook; }, $GLOBALS['wp_filter'] );
			$this->woo_saved = array( WC()->cart, WC()->customer, WC()->session );
			// Isolate the cart from the site's existing visitor/session data.
			WC()->session = new class extends WC_Session {};
			WC()->customer = new WC_Customer( $this->user_id );
			WC()->cart = new WC_Cart();
			$this->product = new WC_Product_Simple();
			$this->product->set_name( 'OB condition product' );
			$this->product->set_status( 'publish' );
			$this->product->set_regular_price( '20' );
			$this->product->set_price( '20' );
			$this->product->set_virtual( true );
			$this->product->set_tax_status( 'none' );
			$this->product->set_stock_status( 'instock' );
			$this->product->save();
			// Order fixtures must never send customer or administrator email.
			add_filter( 'woocommerce_email_enabled_customer_completed_order', '__return_false' );
			add_filter( 'woocommerce_email_enabled_new_order', '__return_false' );
			if ( 'test_woo_purchased' === $this->getName() ) {
				$this->order = wc_create_order( array( 'customer_id' => $this->user_id ) );
				$this->assertNotWPError( $this->order );
				$this->order->set_billing_email( wp_get_current_user()->user_email );
				$this->order->add_product( $this->product, 1 );
				$this->order->calculate_totals();
				$this->order->save();
			}
		}
	}

	protected function tearDown(): void {
		try {
			if ( $this->order && ! is_wp_error( $this->order ) ) {
				$this->order->delete( true );
			}
			if ( $this->product ) {
				$this->product->delete( true );
			}
			if ( $this->woo_saved ) {
				list( WC()->cart, WC()->customer, WC()->session ) = $this->woo_saved;
			}
			if ( $this->post_id && ! is_wp_error( $this->post_id ) ) {
				wp_delete_post( $this->post_id, true );
			}
			if ( $this->user_id && ! is_wp_error( $this->user_id ) ) {
				if ( ! function_exists( 'wp_delete_user' ) ) {
					require_once ABSPATH . 'wp-admin/includes/user.php';
				}
				wp_delete_user( $this->user_id );
			}
		} finally {
			self::$now = null;
			if ( $this->timezone_filter ) {
				remove_filter( 'pre_option_timezone_string', $this->timezone_filter );
			}
			if ( $this->saved_hooks ) {
				$GLOBALS['wp_filter'] = $this->saved_hooks;
			}
			if ( $this->saved ) {
				$_GET = $this->saved['get'];
				$_SERVER = $this->saved['server'];
				$_REQUEST = $this->saved['request'];
				if ( $this->saved['post_exists'] ) {
					$GLOBALS['post'] = $this->saved['post'];
				} else {
					unset( $GLOBALS['post'] );
				}
				wp_set_current_user( $this->saved['user'] );
			}
		}
	}

	private function assertNotWPError( $value ) {
		$this->assertFalse( is_wp_error( $value ), is_wp_error( $value ) ? $value->get_error_message() : '' );
	}

	private function check( $name, $comparator, array $options = array() ) {
		return $this->checker->check_rule( array_merge( array( 'condition' => $name, 'comparator' => $comparator ), $options ) );
	}

	/** Check both outcomes of equality and its saved negation. */
	private function equality( $name, array $matching, array $different ) {
		$this->assertTrue( $this->check( $name, 'is', $matching ), $name . ' is match' );
		$this->assertFalse( $this->check( $name, 'is', $different ), $name . ' is mismatch' );
		$this->assertFalse( $this->check( $name, 'is_not', $matching ), $name . ' is_not match' );
		$this->assertTrue( $this->check( $name, 'is_not', $different ), $name . ' is_not mismatch' );
	}

	public static function meta_cases() {
		$cases = array(
			'is' => array( 'Blue Sky', 'Blue Sky', 'blue sky' ),
			'is_not' => array( 'Blue Sky', 'Other', 'Blue Sky' ),
			'contains' => array( 'Blue Sky', 'SKY', 'red' ),
			'not_contains' => array( 'Blue Sky', 'red', 'SKY' ),
			'greater_than' => array( '10', '2', '10' ),
			'less_than' => array( '2', '10', '2' ),
			'is_empty' => array( '', '', '' ),
			'is_not_empty' => array( '0', '', '' ),
			'before_date' => array( '2026-06-15 23:59:59', '06-16-2026', '06-15-2026' ),
			'after_date' => array( '20260615', '06-14-2026', '06-15-2026' ),
		);
		$result = array();
		foreach ( array( 'custom_field', 'user_meta' ) as $type ) {
			foreach ( $cases as $comparator => $values ) {
				$result[ $type . ':' . $comparator ] = array_merge( array( $type, $comparator ), $values );
			}
		}
		return $result;
	}

	/** @dataProvider meta_cases */
	public function test_meta_comparators( $type, $comparator, $raw, $true_value, $false_value ) {
		$update = 'user_meta' === $type ? 'update_user_meta' : 'update_post_meta';
		$id = 'user_meta' === $type ? $this->user_id : $this->post_id;
		$update( $id, 'ob_test_value', $raw );
		$options = array( $type . '_key' => 'ob_test_value', $type . '_value' => $true_value );
		$this->assertTrue( $this->check( 'ob_' . $type, $comparator, $options ) );
		if ( 'is_empty' === $comparator || 'is_not_empty' === $comparator ) {
			$update( $id, 'ob_test_value', 'is_empty' === $comparator ? '0' : '' );
		} else {
			$options[ $type . '_value' ] = $false_value;
		}
		$this->assertFalse( $this->check( 'ob_' . $type, $comparator, $options ) );
	}

	public function test_missing_meta_and_sensitive_user_keys() {
		foreach ( array( 'custom_field', 'user_meta' ) as $type ) {
			$options = array( $type . '_key' => 'ob_missing_fixture', $type . '_value' => '' );
			$this->assertTrue( $this->check( 'ob_' . $type, 'is_empty', $options ) );
			$this->assertFalse( $this->check( 'ob_' . $type, 'is', $options ) );
		}
		foreach ( array( 'session_tokens', 'password_hint', 'api_secret', 'access_token' ) as $key ) {
			$options = array( 'user_meta_key' => $key, 'user_meta_value' => 'private-fixture' );
			$this->assertFalse( $this->check( 'ob_user_meta', 'is', $options ), $key );
			$this->assertFalse( $this->check( 'ob_user_meta', 'is_not_empty', $options ), $key );
			$this->assertTrue( $this->check( 'ob_user_meta', 'is_empty', $options ), $key );
		}
		wp_set_current_user( 0 );
		$this->assertFalse( $this->check( 'ob_user_meta', 'is_not', array( 'user_meta_key' => 'ob_test_value', 'user_meta_value' => 'Other' ) ) );
	}

	public function test_post_type_reads_current_global_post() {
		$this->equality( 'ob_post_type', array( 'post_types' => array( 'post' ) ), array( 'post_types' => array( 'page' ) ) );
		$GLOBALS['post'] = null;
		$this->assertFalse( $this->check( 'ob_custom_field', 'is', array( 'custom_field_key' => 'ob_test_value', 'custom_field_value' => 'Blue Sky' ) ) );
	}

	public function test_device_user_agents() {
		$agents = array(
			'mobile' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 Mobile/15E148 Safari/604.1',
			'tablet' => 'Mozilla/5.0 (iPad; CPU OS 17_0 like Mac OS X) AppleWebKit/605.1.15 Mobile/15E148 Safari/604.1',
			'desktop' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 14_0) AppleWebKit/605.1.15 Safari/605.1.15',
		);
		foreach ( $agents as $device => $agent ) {
			$_SERVER['HTTP_USER_AGENT'] = $agent;
			$this->equality( 'ob_device', array( 'device' => $device ), array( 'device' => 'desktop' === $device ? 'mobile' : 'desktop' ) );
		}
	}

	public function test_date_range_includes_end_day_in_site_timezone() {
		$this->timezone_filter = static function () { return 'Europe/Istanbul'; };
		add_filter( 'pre_option_timezone_string', $this->timezone_filter );
		self::$now = new DateTimeImmutable( '2026-06-15 23:59:59', wp_timezone() );
		$this->equality( 'ob_date_range', array( 'start_date' => '06-14-2026', 'end_date' => '06-15-2026' ), array( 'start_date' => '06-14-2026', 'end_date' => '06-14-2026' ) );
		self::$now = new DateTimeImmutable( '2026-06-15 00:00:00', wp_timezone() );
		$this->assertTrue( $this->check( 'ob_date_range', 'is', array( 'start_date' => '06-15-2026', 'end_date' => '06-15-2026' ) ) );
	}

	public function test_weekday_time_and_wrapping_window() {
		foreach ( array( '2026-06-15 23:00:00', '2026-06-16 02:00:00' ) as $date ) {
			self::$now = new DateTimeImmutable( $date, wp_timezone() );
			$days = array( strtolower( self::$now->format( 'l' ) ) );
			$this->equality( 'ob_weekday_time', array( 'weekdays' => $days, 'start_time' => '22:00', 'end_time' => '06:00' ), array( 'weekdays' => $days, 'start_time' => '09:00', 'end_time' => '17:00' ) );
		}
		self::$now = new DateTimeImmutable( '2026-06-15 12:00:00', wp_timezone() );
		$this->equality( 'ob_weekday_time', array( 'weekdays' => array( 'monday' ), 'start_time' => '09:00', 'end_time' => '17:00' ), array( 'weekdays' => array( 'tuesday' ), 'start_time' => '09:00', 'end_time' => '17:00' ) );
	}

	public function test_url_param_comparators() {
		$_GET['ob_campaign'] = 'summer';
		$this->equality( 'ob_url_param', array( 'url_param' => 'ob_campaign', 'url_param_value' => 'summer' ), array( 'url_param' => 'ob_campaign', 'url_param_value' => 'winter' ) );
		foreach ( array( true, false ) as $exists ) {
			if ( ! $exists ) {
				unset( $_GET['ob_campaign'] );
			}
			$this->assertSame( $exists, $this->check( 'ob_url_param', 'exists', array( 'url_param' => 'ob_campaign' ) ) );
			$this->assertSame( ! $exists, $this->check( 'ob_url_param', 'not_exists', array( 'url_param' => 'ob_campaign' ) ) );
		}
		$this->assertTrue( $this->check( 'ob_url_param', 'is_not', array( 'url_param' => 'ob_campaign', 'url_param_value' => '' ) ) );
	}

	public function test_referrer_comparators() {
		$_SERVER['HTTP_REFERER'] = 'https://example.invalid/Summer/campaign';
		foreach ( array( 'summer' => true, 'winter' => false ) as $needle => $found ) {
			$this->assertSame( $found, $this->check( 'ob_referrer', 'contains', array( 'referrer' => $needle ) ) );
			$this->assertSame( ! $found, $this->check( 'ob_referrer', 'not_contain', array( 'referrer' => $needle ) ) );
		}
	}

	public function test_woo_cart_contains() {
		$options = array( 'products' => array( array( 'id' => (string) $this->product->get_id(), 'text' => 'OB condition product' ) ) );
		$this->assertFalse( $this->check( 'ob_woo_cart_contains', 'is', $options ) );
		$this->assertTrue( $this->check( 'ob_woo_cart_contains', 'is_not', $options ) );
		$this->assertNotFalse( WC()->cart->add_to_cart( $this->product->get_id(), 2 ) );
		$this->assertTrue( $this->check( 'ob_woo_cart_contains', 'is', $options ) );
		$this->assertFalse( $this->check( 'ob_woo_cart_contains', 'is_not', $options ) );
	}

	public function test_woo_cart_total() {
		$this->assertNotFalse( WC()->cart->add_to_cart( $this->product->get_id(), 2 ) );
		WC()->cart->calculate_totals();
		$this->assertEquals( 40, WC()->cart->get_total( 'edit' ) );
		$this->equality( 'ob_woo_cart_total', array( 'woo_cart_total' => '40' ), array( 'woo_cart_total' => '41' ) );
		foreach ( array( 'is_greater_than_inclusive' => 41, 'is_less_than_inclusive' => 39 ) as $comparator => $different ) {
			$this->assertTrue( $this->check( 'ob_woo_cart_total', $comparator, array( 'woo_cart_total' => '40' ) ) );
			$this->assertFalse( $this->check( 'ob_woo_cart_total', $comparator, array( 'woo_cart_total' => $different ) ) );
		}
	}

	public function test_woo_product_stock_and_sale() {
		$GLOBALS['post'] = get_post( $this->product->get_id() );
		foreach ( array( false, true ) as $changed ) {
			if ( $changed ) {
				$this->product->set_stock_status( 'outofstock' );
				$this->product->set_sale_price( '15' );
				$this->product->set_price( '15' );
				$this->product->save();
			}
			$this->equality( 'ob_woo_product_in_stock', array( 'status' => $changed ? 'out_of_stock' : 'in_stock' ), array( 'status' => $changed ? 'in_stock' : 'out_of_stock' ) );
			$this->equality( 'ob_woo_product_on_sale', array( 'status' => $changed ? 'on_sale' : 'not_on_sale' ), array( 'status' => $changed ? 'not_on_sale' : 'on_sale' ) );
		}
		$GLOBALS['post'] = get_post( $this->post_id );
		foreach ( array( 'ob_woo_product_in_stock' => 'out_of_stock', 'ob_woo_product_on_sale' => 'not_on_sale' ) as $name => $status ) {
			$this->assertFalse( $this->check( $name, 'is', array( 'status' => $status ) ), 'A regular post has no product status.' );
			$this->assertTrue( $this->check( $name, 'is_not', array( 'status' => $status ) ) );
		}
	}

	public function test_woo_purchased() {
		$options = array( 'products' => array( array( 'id' => (string) $this->product->get_id(), 'text' => 'OB condition product' ) ) );
		$this->assertFalse( $this->check( 'ob_woo_purchased', 'is', $options ) );
		$this->assertTrue( $this->check( 'ob_woo_purchased', 'is_not', $options ) );
		$this->order->set_status( 'completed' );
		$this->order->save();
		$this->assertTrue( $this->check( 'ob_woo_purchased', 'is', $options ) );
		$this->assertFalse( $this->check( 'ob_woo_purchased', 'is_not', $options ) );
		wp_set_current_user( 0 );
		$this->assertFalse( $this->check( 'ob_woo_purchased', 'is', $options ) );
		$this->assertTrue( $this->check( 'ob_woo_purchased', 'is_not', $options ) );
	}

	public function test_schema_comparator_coverage() {
		$equal = array( 'is', 'is_not' );
		$meta = array_values( array_unique( array_column( self::meta_cases(), 1 ) ) );
		$covered = array(
			'ob_custom_field' => $meta, 'ob_user_meta' => $meta, 'ob_post_type' => $equal,
			'ob_device' => $equal, 'ob_date_range' => $equal, 'ob_weekday_time' => $equal,
			'ob_url_param' => array( 'is', 'is_not', 'exists', 'not_exists' ),
			'ob_referrer' => array( 'contains', 'not_contain' ),
			'ob_woo_cart_contains' => $equal, 'ob_woo_cart_total' => array( 'is', 'is_not', 'is_greater_than_inclusive', 'is_less_than_inclusive' ),
			'ob_woo_product_in_stock' => $equal, 'ob_woo_product_on_sale' => $equal, 'ob_woo_purchased' => $equal,
		);
		$schema = Ob_Conditions::schema();
		$this->assertCount( Ob_Woo_Conditions::active() ? 13 : 8, $schema );
		foreach ( $schema as $condition ) {
			$this->assertArrayHasKey( $condition['name'], $covered );
			$this->assertEqualsCanonicalizing( $covered[ $condition['name'] ], array_column( $condition['comparators'], 'value' ), $condition['name'] );
		}
	}
}
}
