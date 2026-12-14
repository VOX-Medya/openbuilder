<?php
/**
 * A custom Mailchimp key of an atomic form never leaves the site in an export.
 *
 * @package OpenBuilder
 */

use Elementor\Plugin;
use OpenBuilder\ThemeBuilder\Kit\Export_Runner;
use OpenBuilder\Widgets\Forms\Atomic\Export_Sanitizer;
use OpenBuilder\Widgets\Forms\Atomic\Mailchimp_Properties;
use OpenBuilder\Widgets\Forms\Atomic\Module as AtomicModule;
use PHPUnit\Framework\TestCase;

/**
 * Template file export, kit export and the props schema meta.
 */
class AtomicFormExportTest extends TestCase {

	const SENTINEL = 'OBSENTINELKEY123-us1';

	/**
	 * Posts to delete.
	 *
	 * @var int[]
	 */
	private $posts = array();

	protected function setUp(): void {
		if ( ! did_action( 'elementor/init' ) ) {
			$this->markTestSkipped( 'Elementor is not running.' );
		}
		wp_set_current_user( 1 );
	}

	protected function tearDown(): void {
		foreach ( $this->posts as $id ) {
			wp_delete_post( $id, true );
		}
		$this->posts = array();
	}

	private static function prop( $type, $value ) {
		return array(
			'$$type' => $type,
			'value'  => $value,
		);
	}

	/**
	 * Atomic form settings with a custom key and the other Mailchimp settings.
	 *
	 * @return array
	 */
	private function settings() {
		return array(
			'actions-after-submit'     => self::prop( 'string-array', array( self::prop( 'string', 'mailchimp' ) ) ),
			'mailchimp-api-key-source' => self::prop( 'string', 'custom' ),
			'mailchimp-api-key'        => self::prop( 'string', self::SENTINEL ),
			'mailchimp-audience'       => self::prop( 'string', 'aud123' ),
			'mailchimp-groups'         => self::prop( 'string-array', array( self::prop( 'string', 'grp1' ) ) ),
			'mailchimp-fields-map'     => self::prop( 'string', 'map-' . self::SENTINEL ),
			'mailchimp-tags'           => self::prop( 'string', 'alpha,beta' ),
			'mailchimp-double-opt-in'  => self::prop( 'boolean', true ),
		);
	}

	/**
	 * A container that holds a container that holds the form.
	 *
	 * @param string $el_type Form element type key to use.
	 * @return array
	 */
	private function tree( $el_type = 'e-form' ) {
		$form = array(
			'id'       => 'frm1234',
			'elType'   => $el_type,
			'settings' => $this->settings(),
			'styles'   => array(),
			'elements' => array(),
			'version'  => '0.0',
		);
		if ( 'widget' === $el_type ) {
			$form['widgetType'] = 'e-form';
		}
		return array(
			array(
				'id'       => 'sec1',
				'elType'   => 'container',
				'settings' => array(),
				'elements' => array(
					array(
						'id'       => 'inn1',
						'elType'   => 'container',
						'settings' => array(),
						'elements' => array( $form ),
					),
				),
			),
		);
	}

	private function form_settings( array $tree ) {
		return $tree[0]['elements'][0]['elements'][0]['settings'];
	}

	private function assert_clean( $data ) {
		$this->assertStringNotContainsString( self::SENTINEL, is_string( $data ) ? $data : wp_json_encode( $data ) );
	}

	private function assert_non_sensitive_kept( array $settings ) {
		$this->assertSame( 'alpha,beta', $settings['mailchimp-tags']['value'] );
		$this->assertTrue( $settings['mailchimp-double-opt-in']['value'] );
		$this->assertSame( 'mailchimp', $settings['actions-after-submit']['value'][0]['value'] );
		foreach ( Mailchimp_Properties::non_exportable_keys() as $key ) {
			$this->assertArrayNotHasKey( $key, $settings );
		}
	}

	private function page_with( array $tree, $type = 'page' ) {
		$id = wp_insert_post(
			array(
				'post_type'   => 'elementor_library',
				'post_status' => 'publish',
				'post_title'  => 'OBATOMICEXPORT ' . $type,
				'meta_input'  => array( '_elementor_template_type' => $type ),
			)
		);
		$this->posts[] = $id;
		update_post_meta( $id, '_elementor_edit_mode', 'builder' );
		update_post_meta( $id, '_elementor_data', wp_slash( wp_json_encode( $tree ) ) );
		return $id;
	}

	public function test_sanitizer_strips_nested_forms_and_keeps_the_rest() {
		foreach ( array( 'e-form', 'widget' ) as $el_type ) {
			$tree  = $this->tree( $el_type );
			$clean = Export_Sanitizer::sanitize_elements( $tree );

			$this->assert_clean( $clean );
			$this->assert_non_sensitive_kept( $this->form_settings( $clean ) );
			$this->assertSame( 'frm1234', $clean[0]['elements'][0]['elements'][0]['id'] );
			$this->assertSame( self::SENTINEL, $this->form_settings( $tree )['mailchimp-api-key']['value'], 'The input is left alone.' );
		}
	}

	public function test_other_elements_are_not_touched() {
		$tree                                   = $this->tree();
		$tree[0]['settings']['mailchimp-api-key'] = self::prop( 'string', 'keep' );
		$clean                                  = Export_Sanitizer::sanitize_elements( $tree );

		$this->assertSame( 'keep', $clean[0]['settings']['mailchimp-api-key']['value'] );
		$this->assertSame( array(), Export_Sanitizer::sanitize_elements( array() ) );
		$this->assertNull( Export_Sanitizer::sanitize_elements( null ) );
	}

	public function test_template_export_filter_is_registered_and_strips() {
		$this->assertNotFalse( has_filter( Export_Sanitizer::EXPORT_FILTER, array( Export_Sanitizer::class, 'sanitize_elements' ) ) );

		$clean = apply_filters( Export_Sanitizer::EXPORT_FILTER, $this->tree() );
		$this->assert_clean( $clean );
		$this->assert_non_sensitive_kept( $this->form_settings( $clean ) );
	}

	public function test_template_file_export_of_a_saved_template() {
		$id     = $this->page_with( $this->tree(), 'section' );
		$source = Plugin::$instance->templates_manager->get_source( 'local' );
		$method = new ReflectionMethod( $source, 'prepare_template_export' );
		$method->setAccessible( true );
		$before = get_post_meta( $id, '_elementor_data', true );

		$export = $method->invoke( $source, $id );

		$this->assertIsArray( $export );
		$this->assert_clean( $export['content'] );
		$content = json_decode( $export['content'], true );
		$this->assert_non_sensitive_kept( $this->form_settings( $content['content'] ) );
		$this->assertSame( $before, get_post_meta( $id, '_elementor_data', true ), 'The source document is unchanged.' );
		$this->assertStringContainsString( self::SENTINEL, $before );
	}

	public function test_kit_export_of_documents_and_theme_templates() {
		if ( ! AtomicModule::is_active() ) {
			$this->markTestSkipped( 'Atomic forms are not available.' );
		}
		$id       = $this->page_with( $this->tree() );
		$document = Plugin::$instance->documents->get( $id );
		$data     = $document->get_export_data();

		$this->assert_clean( $data );
		$this->assertNotEmpty( $data['content'] );
		$this->assert_non_sensitive_kept( $this->form_settings( $data['content'] ) );

		$header = $this->page_with( $this->tree(), 'header' );
		$export = ( new Export_Runner() )->export_templates( array( $header ) );
		$this->assertCount( 1, $export['files'] );
		$this->assert_clean( $export );
		$this->assert_non_sensitive_kept( $this->form_settings( $export['files'][0]['data']['content'] ) );
		$this->assertStringContainsString( self::SENTINEL, get_post_meta( $header, '_elementor_data', true ) );
	}

	public function test_schema_marks_the_props() {
		if ( ! AtomicModule::is_active() || Mailchimp_Properties::pro_registers_props() ) {
			$this->markTestSkipped( 'Atomic forms are not available or the add-on registers the props.' );
		}
		$schema = \Elementor\Modules\AtomicWidgets\Elements\Atomic_Form\Atomic_Form::get_props_schema();
		$meta   = '\\Elementor\\Modules\\AtomicWidgets\\PropTypes\\Prop_Sensitivity';

		$this->assertTrue( $meta::is_sensitive( $schema['mailchimp-api-key'] ) );
		foreach ( Mailchimp_Properties::non_exportable_keys() as $key ) {
			$this->assertFalse( $meta::is_exportable( $schema[ $key ] ), $key );
		}
		$this->assertTrue( $meta::is_exportable( $schema['mailchimp-tags'] ) );
		$this->assertTrue( $meta::is_exportable( $schema['mailchimp-double-opt-in'] ) );
	}

	public function test_exports_stay_clean_without_the_schema() {
		// No schema filters at all, as when atomic forms are switched off: the key list still applies.
		global $wp_filter;
		$hook  = 'elementor/atomic-widgets/props-schema';
		$saved = isset( $wp_filter[ $hook ] ) ? $wp_filter[ $hook ] : null;
		unset( $wp_filter[ $hook ] );
		try {
			$schema = ( new Mailchimp_Properties() )->register_props( array( 'other' => 1 ) );
			$this->assertSame( array( 'other' => 1 ), $schema, 'No actions prop, no Mailchimp props.' );

			$clean = apply_filters( Export_Sanitizer::EXPORT_FILTER, $this->tree() );
			$this->assert_clean( $clean );

			$form = Export_Sanitizer::sanitize_form_element( $this->tree()[0]['elements'][0]['elements'][0] );
			$this->assert_clean( $form );
			$this->assert_non_sensitive_kept( $form['settings'] );
		} finally {
			if ( $saved ) {
				$wp_filter[ $hook ] = $saved;
			}
		}
	}
}
