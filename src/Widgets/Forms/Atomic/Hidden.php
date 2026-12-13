<?php
/**
 * Atomic hidden field.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Forms\Atomic;

use Elementor\Modules\AtomicWidgets\Controls\Section;
use Elementor\Modules\AtomicWidgets\Controls\Types\Text_Control;
use Elementor\Modules\AtomicWidgets\DynamicTags\Dynamic_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Classes_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Primitives\String_Prop_Type;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * `e-form-hidden`: a field with a fixed or dynamic value.
 *
 * A value taken from a GET parameter is filled in the browser, so a cached
 * page never serves one visitor's value to another.
 */
class Hidden extends Field_Element {

	const SCRIPT_HANDLE         = 'ob-forms-atomic-hidden';
	const REQUEST_PARAMETER_TAG = 'request-arg';
	const REQUEST_PARAM_SETTING = 'request_param';

	/**
	 * Hides the style tabs.
	 *
	 * @param array      $data Element data.
	 * @param array|null $args Arguments.
	 */
	public function __construct( $data = array(), $args = null ) {
		parent::__construct( $data, $args );
		$this->meta( 'hide_design_tabs', true );
	}

	/**
	 * {@inheritdoc}
	 */
	public static function get_element_type(): string {
		return 'e-form-hidden';
	}

	/**
	 * {@inheritdoc}
	 */
	public static function get_computed_html_tag( array $settings ): string {
		return 'input';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title(): string {
		return esc_html__( 'Hidden', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_icon(): string {
		return 'eicon-atomic-form-hidden';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_keywords() {
		return array( 'atomic', 'form', 'hidden', 'utm', 'tracking', 'value' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected static function define_props_schema(): array {
		$label = String_Prop_Type::make()->default( '' );
		if ( class_exists( Dynamic_Prop_Type::class ) && method_exists( Dynamic_Prop_Type::class, 'ignore' ) ) {
			$label->meta( Dynamic_Prop_Type::ignore() );
		}
		return array(
			'classes'    => Classes_Prop_Type::make()->default( array() ),
			'label'      => $label->description( 'Name of the field in submissions and emails. Plain text, falls back to "Hidden" when empty' ),
			'value'      => String_Prop_Type::make()->default( '' )->description( 'Submitted value. Accepts dynamic tags such as a URL parameter, the post ID or the page URL' ),
			'attributes' => self::attributes_prop(),
			self::CSSID  => self::cssid_prop( 'ID of the field, should be unique. Use it in [field id="..."] in emails' ),
		);
	}

	/**
	 * {@inheritdoc}
	 */
	protected function define_atomic_controls(): array {
		return array(
			Section::make()
				->set_label( __( 'Content', 'openbuilder' ) )
				->set_id( 'content' )
				->set_items(
					array(
						Text_Control::bind_to( 'label' )->set_label( __( 'Label', 'openbuilder' ) ),
						Text_Control::bind_to( 'value' )->set_label( __( 'Default value', 'openbuilder' ) ),
					)
				),
			$this->settings_section(),
		);
	}

	/**
	 * {@inheritdoc}
	 */
	protected function get_templates(): array {
		return array( 'openbuilder/forms/hidden' => self::template( 'hidden' ) );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_atomic_settings(): array {
		$settings                                = parent::get_atomic_settings();
		$settings[ self::REQUEST_PARAM_SETTING ] = $this->url_param();
		return $settings;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_script_depends() {
		$depends = parent::get_script_depends();
		if ( $this->url_param() && ! \Elementor\Plugin::$instance->preview->is_preview_mode() ) {
			$depends[] = self::SCRIPT_HANDLE;
		}
		return $depends;
	}

	/**
	 * {@inheritdoc}
	 */
	public function register_frontend_handlers() {
		wp_register_script(
			self::SCRIPT_HANDLE,
			\OpenBuilder\Support\Assets::src( 'assets/js/frontend/forms-atomic-hidden.js' ),
			array(),
			OPENBUILDER_VERSION,
			true
		);
	}

	/**
	 * GET parameter settings when the value is a "request parameter" tag.
	 *
	 * @return array|null
	 */
	private function url_param() {
		if ( $this->is_type_instance() ) {
			return null;
		}
		$settings = $this->get_data( 'settings' );
		$value    = $this->origin_value( isset( $settings['value'] ) ? $settings['value'] : null );
		if ( ! is_array( $value ) || 'dynamic' !== ( isset( $value['$$type'] ) ? $value['$$type'] : '' ) || ! empty( $value['disabled'] ) ) {
			return null;
		}
		$tag = isset( $value['value'] ) && is_array( $value['value'] ) ? $value['value'] : array();
		if ( self::REQUEST_PARAMETER_TAG !== ( isset( $tag['name'] ) ? $tag['name'] : null ) ) {
			return null;
		}
		$tag_settings = isset( $tag['settings'] ) && is_array( $tag['settings'] ) ? $tag['settings'] : array();
		$type         = self::plain( isset( $tag_settings['request_type'] ) ? $tag_settings['request_type'] : 'get' );
		$name         = self::plain( isset( $tag_settings['param_name'] ) ? $tag_settings['param_name'] : '' );
		if ( 'get' !== strtolower( (string) $type ) || ! is_string( $name ) || '' === $name ) {
			return null;
		}
		$text = function ( $key ) use ( $tag_settings ) {
			$v = self::plain( isset( $tag_settings[ $key ] ) ? $tag_settings[ $key ] : '' );
			return is_string( $v ) ? $v : '';
		};
		return array(
			'name'     => $name,
			'before'   => $text( 'before' ),
			'after'    => $text( 'after' ),
			'fallback' => $text( 'fallback' ),
		);
	}

	/**
	 * A component's own value (instance overrides arrive already resolved).
	 *
	 * @param mixed $value Saved value.
	 * @return mixed
	 */
	private function origin_value( $value ) {
		if ( ! is_array( $value ) || 'overridable' !== ( isset( $value['$$type'] ) ? $value['$$type'] : null ) ) {
			return $value;
		}
		$key        = isset( $value['value']['override_key'] ) ? $value['value']['override_key'] : null;
		$transform  = '\Elementor\Modules\Components\Transformers\Overridable_Transformer';
		$render_ctx = '\Elementor\Modules\AtomicWidgets\Elements\Base\Render_Context';
		$context    = class_exists( $render_ctx ) ? $render_ctx::get( $transform ) : array();
		if ( null !== $key && isset( $context['overrides'][ $key ] ) ) {
			return null;
		}
		return isset( $value['value']['origin_value'] ) ? $value['value']['origin_value'] : null;
	}

	/**
	 * Unwraps a `{ $$type, value }` tag setting.
	 *
	 * @param mixed $setting Setting.
	 * @return mixed
	 */
	private static function plain( $setting ) {
		return is_array( $setting ) ? ( isset( $setting['value'] ) ? $setting['value'] : null ) : $setting;
	}
}
