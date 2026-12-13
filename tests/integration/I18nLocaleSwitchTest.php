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
	 * Private folder the Pro language files of a test are written to (never the site's languages folder).
	 *
	 * @var string
	 */
	private $pack_dir = '';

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
		$this->pack_dir = sys_get_temp_dir() . '/ob-i18n-' . uniqid( '', true );
		mkdir( $this->pack_dir );
		add_filter( 'openbuilder/i18n/pack_directory', array( $this, 'filter_pack_dir' ) );
		add_filter( 'locale', array( $this, 'filter_locale' ), 99 );
		add_filter( 'pre_determine_locale', array( $this, 'filter_locale' ), 99 );
	}

	protected function tearDown(): void {
		remove_filter( 'openbuilder/i18n/pack_directory', array( $this, 'filter_pack_dir' ) );
		// Only the files this test wrote, in its own folder.
		foreach ( (array) glob( $this->pack_dir . '/elementor-pro-*' ) as $file ) {
			unlink( $file );
		}
		rmdir( $this->pack_dir );
		remove_filter( 'locale', array( $this, 'filter_locale' ), 99 );
		remove_filter( 'pre_determine_locale', array( $this, 'filter_locale' ), 99 );
		remove_filter( 'openbuilder/i18n/fallback_domains', '__return_empty_array' );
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
		global $l10n, $l10n_unloaded;
		if ( ! $this->public_saved ) {
			$this->public_saved = array(
				'loaded'   => isset( $l10n['elementor-pro'] ),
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
	 * The site's own Pro language file is used only while Elementor Pro is not active.
	 */
	private function skip_when_pro_is_active() {
		if ( defined( 'ELEMENTOR_PRO_VERSION' ) ) {
			$this->markTestSkipped( 'Elementor Pro is active: its own domain is used, not the private pack.' );
		}
	}

	/**
	 * Skips when something already loaded the public Pro domain (it cannot be restored safely).
	 */
	private function skip_when_public_pro_domain_is_loaded() {
		if ( is_textdomain_loaded( 'elementor-pro' ) ) {
			$this->markTestSkipped( 'The elementor-pro domain is already loaded here.' );
		}
	}

	public function filter_pack_dir() {
		return $this->pack_dir;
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
		$this->skip_when_pro_is_active();
		file_put_contents( $this->pack_dir . '/elementor-pro-de_DE.mo', self::mo( array( 'This field is required.' => 'Pflichtfeld (Pro)' ) ) );

		$this->use_locale( 'de_DE' );
		$this->assertSame( 'Pflichtfeld (Pro)', __( 'This field is required.', 'openbuilder' ) );
		// A text the pack does not have keeps OpenBuilder's own translation.
		$this->assertSame( 'Hauptmenü', __( 'Main Menu', 'openbuilder' ) );

		$this->use_locale( 'tr_TR' );
		$this->assertSame( 'Bu alan zorunludur.', __( 'This field is required.', 'openbuilder' ) );
	}

	public function test_the_result_does_not_depend_on_whether_the_pro_domain_was_loaded_first() {
		$this->skip_when_pro_is_active();
		$file = $this->pack_dir . '/elementor-pro-de_DE.mo';
		file_put_contents( $file, self::mo( array( 'This field is required.' => 'Pflichtfeld (Pro)' ) ) );

		// Something else (a translation plugin, a theme) loads the Pro domain before the string is translated.
		$this->skip_when_public_pro_domain_is_loaded();
		$this->use_locale( 'de_DE' );
		$this->load_public_pro_domain( $file, 'de_DE' );
		$this->assertTrue( is_textdomain_loaded( 'elementor-pro' ) );
		$this->assertSame( 'Pflichtfeld (Pro)', __( 'This field is required.', 'openbuilder' ) );

		$this->restore_public_pro_domain();
		$this->use_locale( 'de_DE' );
		$this->assertSame( 'Pflichtfeld (Pro)', __( 'This field is required.', 'openbuilder' ) );
	}

	public function test_a_public_pro_domain_fills_missing_translations_when_there_is_no_pack() {
		$this->skip_when_pro_is_active();
		$this->skip_when_public_pro_domain_is_loaded();
		$file = $this->pack_dir . '/elementor-pro-public.mo';
		file_put_contents( $file, self::mo( array( 'OB only in the public pro domain' => 'Öffentlich (Pro)' ) ) );

		$this->use_locale( 'de_DE' );
		$this->load_public_pro_domain( $file, 'de_DE' );
		$this->assertSame( 'Öffentlich (Pro)', __( 'OB only in the public pro domain', 'openbuilder' ) );

		// With a private pack for the language the pack answers for the domain; the public one is not asked.
		file_put_contents( $this->pack_dir . '/elementor-pro-de_DE.mo', self::mo( array( 'This field is required.' => 'Pflichtfeld (Pro)' ) ) );
		$this->use_locale( 'de_DE' );
		$this->assertSame( 'OB only in the public pro domain', __( 'OB only in the public pro domain', 'openbuilder' ) );
		$this->assertSame( 'Pflichtfeld (Pro)', __( 'This field is required.', 'openbuilder' ) );
	}

	public function test_a_locale_changed_by_a_filter_alone_is_followed() {
		$this->skip_when_pro_is_active();
		file_put_contents( $this->pack_dir . '/elementor-pro-de_DE.mo', self::mo( array( 'This field is required.' => 'Pflichtfeld (Pro)' ) ) );
		file_put_contents( $this->pack_dir . '/elementor-pro-tr_TR.mo', self::mo( array( 'This field is required.' => 'Zorunlu (Pro)' ) ) );

		$this->use_locale( null );
		$this->assertSame( 'This field is required.', __( 'This field is required.', 'openbuilder' ) );

		// Like Elementor's force-locale: only the filters change, no change_locale action fires.
		$this->locale = 'de_DE';
		$this->assertSame( 'Pflichtfeld (Pro)', __( 'This field is required.', 'openbuilder' ) );
		$this->locale = 'tr_TR';
		$this->assertSame( 'Zorunlu (Pro)', __( 'This field is required.', 'openbuilder' ) );
		$this->locale = null;
		$this->assertSame( 'This field is required.', __( 'This field is required.', 'openbuilder' ) );
	}

	public function test_a_pro_language_file_in_php_form_only_is_used() {
		$this->skip_when_pro_is_active();
		if ( ! class_exists( 'WP_Translation_Controller' ) ) {
			$this->markTestSkipped( 'WordPress 6.5 or newer reads .l10n.php files.' );
		}
		$php = "<?php\nreturn " . var_export(
			array(
				'domain'       => 'elementor-pro',
				'plural-forms' => 'nplurals=2; plural=(n != 1);',
				'messages'     => array( 'This field is required.' => 'Pflichtfeld (PHP)' ),
			),
			true
		) . ";\n";
		file_put_contents( $this->pack_dir . '/elementor-pro-de_DE.l10n.php', $php );

		$this->use_locale( 'de_DE' );
		$this->assertSame( 'Pflichtfeld (PHP)', __( 'This field is required.', 'openbuilder' ) );
	}

	public function test_an_empty_fallback_list_also_switches_the_pro_language_file_off() {
		$this->skip_when_pro_is_active();
		file_put_contents( $this->pack_dir . '/elementor-pro-de_DE.mo', self::mo( array( 'This field is required.' => 'Pflichtfeld (Pro)' ) ) );
		add_filter( 'openbuilder/i18n/fallback_domains', '__return_empty_array' ); // Removed in tearDown().

		$this->use_locale( 'de_DE' );
		$this->assertSame( 'Dieses Feld ist erforderlich.', __( 'This field is required.', 'openbuilder' ) );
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
