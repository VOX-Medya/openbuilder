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
		remove_filter( 'load_translation_file', array( $this, 'filter_redirect_pack' ), 10 );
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

	/**
	 * The text in the installation's default language (not necessarily English).
	 *
	 * @param string $text Original text.
	 * @return string
	 */
	private function default_text( $text = 'This field is required.' ) {
		$this->use_locale( null );
		return __( $text, 'openbuilder' ); // phpcs:ignore WordPress.WP.I18n
	}

	/**
	 * File a test redirects the private pack to (empty: none).
	 *
	 * @var string
	 */
	private $redirect_to = '';

	public function filter_redirect_pack( $file, $domain ) {
		return OpenBuilder\Support\I18n::PACK_DOMAIN === $domain && $this->redirect_to ? $this->redirect_to : $file;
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

		$default = $this->default_text();

		// Like Elementor's force-locale: only the filters change, no change_locale action fires.
		$this->locale = 'de_DE';
		$this->assertSame( 'Pflichtfeld (Pro)', __( 'This field is required.', 'openbuilder' ) );
		$this->locale = 'tr_TR';
		$this->assertSame( 'Zorunlu (Pro)', __( 'This field is required.', 'openbuilder' ) );
		$this->locale = null;
		$this->assertSame( $default, __( 'This field is required.', 'openbuilder' ) );
	}

	public function test_a_pro_pack_without_the_string_never_returns_the_previous_locales_pack_text() {
		$this->skip_when_pro_is_active();
		file_put_contents( $this->pack_dir . '/elementor-pro-de_DE.mo', self::mo( array( 'This field is required.' => 'Pflichtfeld (Pro)' ) ) );
		file_put_contents( $this->pack_dir . '/elementor-pro-tr_TR.mo', self::mo( array( 'Something else' => 'Başka (Pro)' ) ) ); // No such string.
		$controller = WP_Translation_Controller::get_instance();

		$this->use_locale( 'de_DE' );
		$this->assertSame( 'Pflichtfeld (Pro)', __( 'This field is required.', 'openbuilder' ) );
		$this->assertSame( 'de_DE', $controller->get_locale() );

		// Only a filter switches to Turkish (no change_locale): the German pack must not answer for Turkish, and
		// loading the Turkish pack leaves WordPress's active locale where it was.
		$this->locale = 'tr_TR';
		$this->assertNotSame( 'Pflichtfeld (Pro)', __( 'This field is required.', 'openbuilder' ) );
		$this->assertNotSame( 'Pflichtfeld (Pro)', __( 'This field is required.', 'openbuilder' ), 'The second lookup is the same.' );
		$this->assertNotSame( 'Pflichtfeld (Pro)', OpenBuilder\Support\I18n::front_text( 'This field is required.' ) );
		$this->assertSame( 'de_DE', $controller->get_locale(), 'Loading the pack must not change the active locale.' );

		// A fully switched Turkish request (change_locale, catalogs loaded) answers with OpenBuilder's Turkish text.
		$this->use_locale( 'tr_TR' );
		$this->assertSame( 'Bu alan zorunludur.', __( 'This field is required.', 'openbuilder' ) );
	}

	public function test_the_pack_plural_is_used_and_wordpress_answers_when_the_pack_lacks_it() {
		$this->skip_when_pro_is_active();
		$one    = 'You can upload only %d file.';
		$many   = 'You can upload up to %d files.';
		$header = "Content-Type: text/plain; charset=UTF-8\nPlural-Forms: nplurals=2; plural=(n != 1);\n";

		$this->use_locale( 'de_DE' );
		$wordpress = _n( $one, $many, 2, 'openbuilder' ); // Without a pack.

		file_put_contents( $this->pack_dir . '/elementor-pro-de_DE.mo', self::mo( array( '' => $header, $one . "\0" . $many => "Nur %d Datei (Pro)\0Bis zu %d Dateien (Pro)" ) ) );
		file_put_contents( $this->pack_dir . '/elementor-pro-tr_TR.mo', self::mo( array( '' => $header, "Other\0Others" => "Diger\0Digerleri" ) ) );
		$this->use_locale( 'de_DE' );
		$this->assertSame( 'Nur %d Datei (Pro)', _n( $one, $many, 1, 'openbuilder' ) );
		$this->assertSame( 'Bis zu %d Dateien (Pro)', _n( $one, $many, 2, 'openbuilder' ) );

		// Filter-only switch to Turkish whose pack lacks the message: never the German pack's plural.
		$this->locale = 'tr_TR';
		$this->assertNotSame( 'Bis zu %d Dateien (Pro)', _n( $one, $many, 2, 'openbuilder' ) );
		$this->locale = null;

		// No pack for the language: WordPress's own result.
		unlink( $this->pack_dir . '/elementor-pro-de_DE.mo' );
		$this->use_locale( 'de_DE' );
		$this->assertSame( $wordpress, _n( $one, $many, 2, 'openbuilder' ) );
	}

	public function test_translation_file_filters_apply_to_the_pack() {
		$this->skip_when_pro_is_active();
		file_put_contents( $this->pack_dir . '/elementor-pro-de_DE.mo', self::mo( array( 'This field is required.' => 'Pflichtfeld (Pro)' ) ) );
		$other = $this->pack_dir . '/elementor-pro-redirected.mo';
		file_put_contents( $other, self::mo( array( 'This field is required.' => 'Umgeleitet (Pro)' ) ) );
		$this->redirect_to = $other;
		add_filter( 'load_translation_file', array( $this, 'filter_redirect_pack' ), 10, 2 ); // Removed in tearDown().

		$this->use_locale( 'de_DE' );
		$this->assertSame( 'Umgeleitet (Pro)', __( 'This field is required.', 'openbuilder' ) );
	}

	public function test_a_fallback_domains_filter_added_or_removed_later_counts() {
		$this->skip_when_pro_is_active();
		file_put_contents( $this->pack_dir . '/elementor-pro-de_DE.mo', self::mo( array( 'This field is required.' => 'Pflichtfeld (Pro)' ) ) );

		$this->use_locale( 'de_DE' );
		$this->assertSame( 'Pflichtfeld (Pro)', __( 'This field is required.', 'openbuilder' ) );

		add_filter( 'openbuilder/i18n/fallback_domains', '__return_empty_array' ); // Removed in tearDown().
		$this->assertSame( 'Dieses Feld ist erforderlich.', __( 'This field is required.', 'openbuilder' ) );
		$this->assertSame( 'Dieses Feld ist erforderlich.', OpenBuilder\Support\I18n::front_text( 'This field is required.' ) );

		remove_filter( 'openbuilder/i18n/fallback_domains', '__return_empty_array' );
		$this->assertSame( 'Pflichtfeld (Pro)', __( 'This field is required.', 'openbuilder' ) );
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
