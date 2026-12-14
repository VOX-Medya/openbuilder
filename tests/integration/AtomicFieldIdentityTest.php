<?php
/**
 * Atomic field IDs stay stable and legacy checked values keep their meaning.
 *
 * @package OpenBuilder
 */

use OpenBuilder\Widgets\Forms\Atomic\Field_Element;
use OpenBuilder\Widgets\Forms\Atomic\Legacy_Defaults;
use OpenBuilder\Widgets\Forms\Atomic\Module as AtomicModule;
use PHPUnit\Framework\TestCase;

/**
 * Default field IDs, legacy default value normalizer and the editor script.
 */
class AtomicFieldIdentityTest extends TestCase {

	protected function setUp(): void {
		if ( ! did_action( 'elementor/init' ) ) {
			$this->markTestSkipped( 'Elementor is not running.' );
		}
	}

	private static function prop( $type, $value ) {
		return array(
			'$$type' => $type,
			'value'  => $value,
		);
	}

	public function test_field_id_is_derived_from_the_element_id_and_kept_when_saved() {
		$data = Field_Element::with_field_id(
			array(
				'id'       => 'abc1234',
				'settings' => array(),
			),
			'e-form-input'
		);
		$this->assertSame( Field_Element::field_id( 'e-form-input', 'abc1234' ), $data['settings']['_cssid']['value'] );
		$this->assertMatchesRegularExpression( '/^e-form-input-[0-9a-f]{7}$/', $data['settings']['_cssid']['value'] );

		$saved = array(
			'id'       => 'abc1234',
			'settings' => array( '_cssid' => self::prop( 'string', 'my-email' ) ),
		);
		$this->assertSame( $saved, Field_Element::with_field_id( $saved, 'e-form-input' ), 'An explicit ID is never replaced on load.' );

		$no_id = array( 'settings' => array() );
		$this->assertSame( $no_id, Field_Element::with_field_id( $no_id, 'e-form-input' ) );

		$a = Field_Element::field_id( 'e-form-input', 'aaaaaaa' );
		$b = Field_Element::field_id( 'e-form-input', 'bbbbbbb' );
		$this->assertNotSame( $a, $b, 'Different elements get different IDs.' );
	}

	public function test_legacy_checked_true_turns_on_the_default_value_switch() {
		foreach ( array( 'e-form-checkbox', 'e-form-radio-button' ) as $type ) {
			$element = Legacy_Defaults::normalize_element(
				array(
					'widgetType' => $type,
					'settings'   => array( 'checked' => self::prop( 'boolean', true ) ),
				)
			);
			$this->assertSame( self::prop( 'boolean', true ), $element['settings']['has-default-value'], $type );
		}
	}

	public function test_legacy_normalizer_leaves_other_data_alone() {
		$cases = array(
			'unchecked'   => array(
				'widgetType' => 'e-form-checkbox',
				'settings'   => array( 'checked' => self::prop( 'boolean', false ) ),
			),
			'no checked'  => array(
				'widgetType' => 'e-form-checkbox',
				'settings'   => array(),
			),
			'toggle set'  => array(
				'widgetType' => 'e-form-radio-button',
				'settings'   => array(
					'checked'           => self::prop( 'boolean', true ),
					'has-default-value' => self::prop( 'boolean', false ),
				),
			),
			'other type'  => array(
				'widgetType' => 'e-form-input',
				'settings'   => array( 'checked' => self::prop( 'boolean', true ) ),
			),
			'not widget'  => array(
				'elType'   => 'e-div-block',
				'settings' => array( 'checked' => self::prop( 'boolean', true ) ),
			),
		);
		foreach ( $cases as $name => $element ) {
			$this->assertSame( $element, Legacy_Defaults::normalize_element( $element ), $name );
		}
	}

	public function test_legacy_normalizer_reads_overridable_checked_values() {
		$element = Legacy_Defaults::normalize_element(
			array(
				'widgetType' => 'e-form-checkbox',
				'settings'   => array(
					'checked' => self::prop( 'overridable', array( 'origin_value' => self::prop( 'boolean', true ) ) ),
				),
			)
		);
		$this->assertTrue( $element['settings']['has-default-value']['value'] );
	}

	public function test_document_data_is_normalized_recursively() {
		$data = array(
			array(
				'id'       => 'form0001',
				'elType'   => 'e-form',
				'settings' => array(),
				'elements' => array(
					array(
						'id'         => 'chk00001',
						'elType'     => 'widget',
						'widgetType' => 'e-form-checkbox',
						'settings'   => array( 'checked' => self::prop( 'boolean', true ) ),
						'elements'   => array(),
					),
				),
			),
		);
		$out  = Legacy_Defaults::normalize( $data );
		$this->assertTrue( $out[0]['elements'][0]['settings']['has-default-value']['value'] );
		$this->assertSame( 'chk00001', $out[0]['elements'][0]['id'] );
		$this->assertSame( array(), Legacy_Defaults::normalize( array() ) );
		$this->assertSame( 'x', Legacy_Defaults::normalize( 'x' ) );
	}

	public function test_hooks_and_editor_script() {
		if ( ! AtomicModule::is_active() ) {
			$this->markTestSkipped( 'Atomic forms are not active.' );
		}
		if ( defined( 'ELEMENTOR_PRO_VERSION' ) ) {
			$this->assertFalse( has_filter( 'elementor/document/load/data', array( Legacy_Defaults::class, 'normalize' ) ), 'Stands down for Elementor Pro.' );
			return;
		}
		$this->assertNotFalse( has_filter( 'elementor/document/load/data', array( Legacy_Defaults::class, 'normalize' ) ) );

		( new AtomicModule() )->enqueue_editor_script();
		$script = wp_scripts()->query( 'openbuilder-atomic-form-editor' );
		$this->assertNotFalse( $script );
		$this->assertContains( 'elementor-editor', $script->deps );
		$this->assertStringContainsString( 'assets/js/editor/atomic-form', $script->src );
		wp_dequeue_script( 'openbuilder-atomic-form-editor' );
		wp_deregister_script( 'openbuilder-atomic-form-editor' );
	}

	public function test_editor_script_regenerates_ids_after_create_duplicate_paste_and_import() {
		$js = file_get_contents( OPENBUILDER_PATH . 'assets/js/editor/atomic-form.js' );
		foreach ( array( 'document/elements/create', 'document/elements/duplicate', 'document/elements/paste', 'document/elements/import' ) as $command ) {
			$this->assertStringContainsString( $command, $js );
		}
		$this->assertStringContainsString( 'e-form-honeypot', $js );
		$this->assertStringContainsString( "'input-id'", $js );
		$this->assertFileExists( OPENBUILDER_PATH . 'assets/js/editor/atomic-form.min.js' );
	}
}
