<?php
/**
 * Strings follow the language the request switches to (WPML, Polylang, switch_to_locale).
 *
 * @package OpenBuilder
 */

use OpenBuilder\Widgets\Forms\Ajax_Handler;
use PHPUnit\Framework\TestCase;

/**
 * Language switching and the default translation fallback.
 */
class I18nLocaleSwitchTest extends TestCase {

	/**
	 * Temporary folder for the test translation catalog.
	 *
	 * @var string
	 */
	private $fixture_dir = '';

	/**
	 * Locale the page language plugin reports (null: none).
	 *
	 * @var string|null
	 */
	private $locale = null;

	/**
	 * State of the public 'elementor-pro' domain before a test loaded a fixture into it (null: untouched).
	 *
	 * @var array|null
	 */
	private $public_saved = null;

	protected function setUp(): void {
		$this->fixture_dir = sys_get_temp_dir() . '/ob-i18n-' . uniqid( '', true );
		mkdir( $this->fixture_dir );
		add_filter( 'locale', array( $this, 'filter_locale' ), 99 );
		add_filter( 'pre_determine_locale', array( $this, 'filter_locale' ), 99 );
	}

	protected function tearDown(): void {
		// Only the files this test wrote, in its own folder.
		foreach ( (array) glob( $this->fixture_dir . '/elementor-pro-*' ) as $file ) {
			unlink( $file );
		}
		rmdir( $this->fixture_dir );
		remove_filter( 'locale', array( $this, 'filter_locale' ), 99 );
		remove_filter( 'pre_determine_locale', array( $this, 'filter_locale' ), 99 );
		$this->restore_public_pro_domain();
		$this->use_locale( null );
	}

	/**
	 * Loads a fixture into the public 'elementor-pro' domain, the way a translation plugin would.
	 *
	 * @param string $file   .mo file.
	 * @param string $locale Locale.
	 */
	private function load_public_pro_domain( $file, $locale ) {
		global $l10n_unloaded;
		if ( ! $this->public_saved ) {
			$this->public_saved = array(
				'unloaded' => isset( $l10n_unloaded['elementor-pro'] ) ? $l10n_unloaded['elementor-pro'] : null,
			);
		}
		load_textdomain( 'elementor-pro', $file, $locale );
	}

	/**
	 * Removes what load_public_pro_domain() added, including the translation controller's catalog.
	 */
	private function restore_public_pro_domain() {
		global $l10n_unloaded;
		if ( ! $this->public_saved ) {
			return;
		}
		unload_textdomain( 'elementor-pro' ); // Not reloadable: also drops the controller's catalog.
		$l10n_unloaded = (array) $l10n_unloaded;
		if ( null === $this->public_saved['unloaded'] ) {
			unset( $l10n_unloaded['elementor-pro'] );
		} else {
			$l10n_unloaded['elementor-pro'] = $this->public_saved['unloaded'];
		}
		$this->public_saved = null;
	}

	/**
	 * Skips when something already loaded the public Pro domain, or the translation controller still holds a
	 * catalog for it in any locale (unload_textdomain( ..., true ) leaves those behind while
	 * is_textdomain_loaded() reports false). Such state cannot be restored safely.
	 */
	private function skip_when_public_pro_domain_is_loaded() {
		if ( is_textdomain_loaded( 'elementor-pro' ) ) {
			$this->markTestSkipped( 'The elementor-pro domain is already loaded here.' );
		}
		$property = new ReflectionProperty( 'WP_Translation_Controller', 'loaded_translations' );
		if ( PHP_VERSION_ID < 80100 ) {
			$property->setAccessible( true );
		}
		foreach ( (array) $property->getValue( WP_Translation_Controller::get_instance() ) as $domains ) {
			if ( ! empty( $domains['elementor-pro'] ) ) {
				$this->markTestSkipped( 'The translation controller already holds an elementor-pro catalog.' );
			}
		}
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

	public function test_a_locale_changed_by_a_filter_alone_is_followed() {
		$text      = 'OpenBuilder locale switch fixture';
		$borrowed  = 'OpenBuilder fallback fixture';
		$elementor = static function ( $translation, $original ) use ( $text, $borrowed ) {
			return $text === $original ? $borrowed : $translation;
		};
		add_filter( 'gettext_elementor', $elementor, 10, 2 );

		try {
			// Like Elementor's force-locale, these changes fire no change_locale action.
			$this->locale = 'de_DE';
			$this->assertSame( $borrowed, __( $text, 'openbuilder' ) );
			$this->locale = 'en_US';
			$this->assertSame( $text, __( $text, 'openbuilder' ) );
			$this->locale = 'tr_TR';
			$this->assertSame( $borrowed, __( $text, 'openbuilder' ) );
		} finally {
			remove_filter( 'gettext_elementor', $elementor, 10 );
		}
	}

	public function test_a_public_pro_domain_is_ignored_by_default() {
		$this->skip_when_public_pro_domain_is_loaded();
		$file = $this->fixture_dir . '/elementor-pro-public.mo';
		file_put_contents(
			$file,
			self::mo(
				array(
					'This field is required.'          => 'Pflichtfeld (Pro)',
					'OB only in the public pro domain' => 'Öffentlich (Pro)',
				)
			)
		);

		$this->use_locale( 'de_DE' );
		$this->load_public_pro_domain( $file, 'de_DE' );
		$this->assertSame( 'Öffentlich (Pro)', __( 'OB only in the public pro domain', 'elementor-pro' ) );
		$this->assertSame( 'Dieses Feld ist erforderlich.', __( 'This field is required.', 'openbuilder' ) );
		$this->assertSame( 'OB only in the public pro domain', __( 'OB only in the public pro domain', 'openbuilder' ) );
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
		$out       = pack( 'V7', 0x950412de, 0, $n, 28, 28 + $n * 8, 0, $id_start ); // No hash table; its address is where the tables end.
		foreach ( $id_tab as $t ) {
			$out .= pack( 'V2', $t[0], $id_start + $t[1] );
		}
		foreach ( $str_tab as $t ) {
			$out .= pack( 'V2', $t[0], $str_start + $t[1] );
		}
		return $out . $ids . $strs;
	}
}
