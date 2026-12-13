<?php
/**
 * The bundled Turkish translation loads and its files agree with the template.
 *
 * @package OpenBuilder
 */

use PHPUnit\Framework\TestCase;

/**
 * Nothing here changes the site language: the test switches the translation controller only.
 */
class TurkishTranslationTest extends TestCase {

	const LOCALE = 'tr_TR';

	protected function setUp(): void {
		add_filter( 'locale', array( $this, 'locale' ) );
		add_filter( 'determine_locale', array( $this, 'locale' ) );
		WP_Translation_Controller::get_instance()->set_locale( self::LOCALE );
		unload_textdomain( 'openbuilder', true );
		load_textdomain( 'openbuilder', OPENBUILDER_PATH . 'languages/openbuilder-' . self::LOCALE . '.mo', self::LOCALE );
		\OpenBuilder\Support\I18n::reset();
	}

	protected function tearDown(): void {
		unload_textdomain( 'openbuilder', true );
		remove_filter( 'locale', array( $this, 'locale' ) );
		remove_filter( 'determine_locale', array( $this, 'locale' ) );
		WP_Translation_Controller::get_instance()->set_locale( 'en_US' );
		\OpenBuilder\Support\I18n::reset();
	}

	public function locale() {
		return self::LOCALE;
	}

	public function test_turkish_strings_are_used() {
		$this->assertSame( 'Tema Oluşturucu', __( 'Theme Builder', 'openbuilder' ) );
		$this->assertSame( 'CSV olarak dışa aktar', __( 'Export CSV', 'openbuilder' ) );
		$this->assertSame( 'Koşul ekle', __( 'Add a condition', 'openbuilder' ) );
	}

	public function test_placeholders_and_plurals_survive() {
		$this->assertSame( 'Kayıt #7', sprintf( __( 'Submission #%d', 'openbuilder' ), 7 ) );
		$this->assertSame( '5 sayfada 3 kullanım', sprintf( _n( '%1$s use on %2$s page', '%1$s uses on %2$s pages', 5, 'openbuilder' ), '3', '5' ) );
		$this->assertSame( '1 sayfada 1 kullanım', sprintf( _n( '%1$s use on %2$s page', '%1$s uses on %2$s pages', 1, 'openbuilder' ), '1', '1' ) );
	}

	public function test_every_template_string_has_a_translation() {
		$dir = OPENBUILDER_PATH . 'languages/';
		$pot = file_get_contents( $dir . 'openbuilder.pot' );
		$po	 = file_get_contents( $dir . 'openbuilder-' . self::LOCALE . '.po' );

		$this->assertSame( preg_match_all( '/^msgid "/m', $pot ), preg_match_all( '/^msgid "/m', $po ), 'The translation is out of step with the template.' );
		// The header continues on the next line, so it does not count as an empty translation.
		$this->assertSame( 0, preg_match_all( '/^msgstr(\[\d\])? ""\n(?!")/m', $po ), 'A string has no translation.' );
	}

	public function test_script_strings_are_in_the_script_files() {
		$file = OPENBUILDER_PATH . 'languages/openbuilder-' . self::LOCALE . '-' . md5( 'assets/js/frontend/display-conditions-editor.js' ) . '.json';
		$this->assertFileExists( $file );
		$data = json_decode( file_get_contents( $file ), true );
		$this->assertSame( array( '%d kural', '%d kural' ), $data['locale_data']['messages']['%d rule'] );
		$this->assertSame( array( 'Kural ekle' ), $data['locale_data']['messages']['Add rule'] );
	}

	public function test_script_translation_files_exist_for_every_script_that_needs_one() {
		$dir   = OPENBUILDER_PATH . 'languages/';
		$files = glob( $dir . 'openbuilder-' . self::LOCALE . '-*.json' );
		$this->assertNotEmpty( $files );

		foreach ( $files as $file ) {
			$data = json_decode( file_get_contents( $file ), true );
			$this->assertIsArray( $data, basename( $file ) );
			$this->assertFileExists( OPENBUILDER_PATH . $data['source'], 'A translation file points at a script that is gone.' );
			$this->assertSame( basename( $file ), 'openbuilder-' . self::LOCALE . '-' . md5( $data['source'] ) . '.json' );
		}
	}

	public function test_bundled_locales_lists_turkish() {
		$this->assertContains( self::LOCALE, \OpenBuilder\Support\I18n::bundled_locales() );
	}
}
