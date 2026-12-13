<?php
/**
 * Strings follow the language the request switches to (WPML, Polylang, switch_to_locale).
 *
 * @package OpenBuilder
 */

use OpenBuilder\Widgets\Forms\Ajax_Handler;
use PHPUnit\Framework\TestCase;

/**
 * Language switching and the Elementor Pro language file a migrated site already has.
 */
class I18nLocaleSwitchTest extends TestCase {

	/**
	 * Pro language file written by a test.
	 *
	 * @var string
	 */
	private $pack_file = '';

	/**
	 * Locale the page language plugin reports (null: none).
	 *
	 * @var string|null
	 */
	private $locale = null;

	protected function setUp(): void {
		add_filter( 'locale', array( $this, 'filter_locale' ), 99 );
		add_filter( 'pre_determine_locale', array( $this, 'filter_locale' ), 99 );
	}

	protected function tearDown(): void {
		if ( $this->pack_file && file_exists( $this->pack_file ) ) {
			unlink( $this->pack_file );
		}
		remove_filter( 'locale', array( $this, 'filter_locale' ), 99 );
		remove_filter( 'pre_determine_locale', array( $this, 'filter_locale' ), 99 );
		$this->use_locale( null );
	}

	public function filter_locale( $locale ) {
		return $this->locale ? $this->locale : $locale;
	}

	/**
	 * Switches the language the way WPML does: new locale, change_locale, plugin text loaded again.
	 *
	 * @param string|null $locale Locale, or null for the default.
	 */
	private function use_locale( $locale ) {
		$this->locale = $locale;
		unload_textdomain( 'openbuilder', true );
		do_action( 'change_locale', determine_locale() );
		load_textdomain( 'openbuilder', OPENBUILDER_PATH . 'languages/openbuilder-' . determine_locale() . '.mo' );
	}

	public function test_default_messages_follow_the_switched_locale() {
		$default = Ajax_Handler::get_default_message( Ajax_Handler::FIELD_REQUIRED, array() );

		$this->use_locale( 'de_DE' );
		$this->assertSame( 'Dieses Feld ist erforderlich.', Ajax_Handler::get_default_message( Ajax_Handler::FIELD_REQUIRED, array() ) );

		$this->use_locale( 'tr_TR' );
		$this->assertSame( 'Bu alan zorunludur.', Ajax_Handler::get_default_message( Ajax_Handler::FIELD_REQUIRED, array() ) );

		$this->use_locale( null );
		$this->assertSame( $default, Ajax_Handler::get_default_message( Ajax_Handler::FIELD_REQUIRED, array() ) );
	}

	public function test_english_after_a_translated_language_is_not_stale() {
		$this->use_locale( 'tr_TR' );
		$this->assertSame( 'Bu alan zorunludur.', __( 'This field is required.', 'openbuilder' ) );
		$this->use_locale( 'en_US' );
		$this->assertSame( 'This field is required.', __( 'This field is required.', 'openbuilder' ) );
	}

	public function test_a_pro_language_file_of_the_site_wins_over_the_bundled_one() {
		$dir = WP_LANG_DIR . '/plugins';
		if ( ! is_dir( $dir ) && ! wp_mkdir_p( $dir ) ) {
			$this->markTestSkipped( 'The languages folder is not writable.' );
		}
		$this->pack_file = $dir . '/elementor-pro-de_DE.mo';
		file_put_contents( $this->pack_file, self::mo( array( 'This field is required.' => 'Pflichtfeld (Pro)' ) ) );

		$this->use_locale( 'de_DE' );
		$this->assertSame( 'Pflichtfeld (Pro)', __( 'This field is required.', 'openbuilder' ) );
		// A text the pack does not have keeps OpenBuilder's own translation.
		$this->assertSame( 'Hauptmenü', __( 'Main Menu', 'openbuilder' ) );

		$this->use_locale( 'tr_TR' );
		$this->assertSame( 'Bu alan zorunludur.', __( 'This field is required.', 'openbuilder' ) );
	}

	/**
	 * Builds a little-endian .mo file.
	 *
	 * @param array $pairs Original => translation.
	 * @return string
	 */
	private static function mo( array $pairs ) {
		ksort( $pairs );
		$n       = count( $pairs );
		$ids     = '';
		$strs    = '';
		$id_tab  = array();
		$str_tab = array();
		foreach ( $pairs as $id => $str ) {
			$id_tab[]  = array( strlen( $id ), strlen( $ids ) );
			$str_tab[] = array( strlen( $str ), strlen( $strs ) );
			$ids      .= $id . "\0";
			$strs     .= $str . "\0";
		}
		$id_start  = 28 + $n * 16;
		$str_start = $id_start + strlen( $ids );
		$out       = pack( 'V7', 0x950412de, 0, $n, 28, 28 + $n * 8, 0, 0 );
		foreach ( $id_tab as $t ) {
			$out .= pack( 'V2', $t[0], $id_start + $t[1] );
		}
		foreach ( $str_tab as $t ) {
			$out .= pack( 'V2', $t[0], $str_start + $t[1] );
		}
		return $out . $ids . $strs;
	}
}
