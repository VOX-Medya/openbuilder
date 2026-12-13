<?php
/**
 * Atomic honeypot (spam trap) field.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Forms\Atomic;

use Elementor\Modules\AtomicWidgets\Controls\Section;
use Elementor\Modules\AtomicWidgets\Controls\Types\Text_Control;
use Elementor\Modules\AtomicWidgets\PropTypes\Classes_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Primitives\String_Prop_Type;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * `e-form-honeypot`: an invisible input that only bots fill in.
 */
class Honeypot extends Field_Element {

	const HIDDEN_CLASS_SETTING     = '_hidden_class';
	const DETACHED_FORM_ID_SETTING = '_detached_form_id';
	const NEW_UNTIL_VERSION        = '4.4';

	/**
	 * The ID is resolved at render time instead.
	 *
	 * @var bool
	 */
	protected static $stable_field_id = false;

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
		return 'e-form-honeypot';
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
		return esc_html__( 'Honeypot', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_icon(): string {
		return 'eicon-atomic-form-honeypot';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_keywords() {
		return array( 'atomic', 'form', 'honeypot', 'spam', 'bot', 'protection' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_initial_config() {
		$config                      = parent::get_initial_config();
		$config['new_until_version'] = self::NEW_UNTIL_VERSION;
		return $config;
	}

	/**
	 * {@inheritdoc}
	 */
	protected static function define_props_schema(): array {
		$id = String_Prop_Type::make();
		if ( class_exists( '\Elementor\Modules\Components\PropTypes\Overridable_Prop_Type' ) ) {
			$id->meta( \Elementor\Modules\Components\PropTypes\Overridable_Prop_Type::ignore() );
		}
		$id->meta( 'llm_configurable', true )->description( 'Optional ID of the field. Leave empty: a neutral unique ID is generated. If set, it must be unique and must not hint at its purpose (no words like honeypot, spam or trap).' );

		return array(
			'classes'    => Classes_Prop_Type::make()->default( array() ),
			'attributes' => self::attributes_prop(),
			self::CSSID  => $id,
		);
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_atomic_settings(): array {
		$settings                                   = parent::get_atomic_settings();
		$settings[ self::CSSID ]                    = $this->resolve_id( isset( $settings[ self::CSSID ] ) ? $settings[ self::CSSID ] : null );
		$settings[ self::HIDDEN_CLASS_SETTING ]     = self::get_hidden_class();
		$settings[ self::DETACHED_FORM_ID_SETTING ] = self::get_detached_form_id();
		return $settings;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_atomic_setting( string $key ) {
		$value = parent::get_atomic_setting( $key );
		return self::CSSID === $key ? $this->resolve_id( $value ) : $value;
	}

	/**
	 * Default ID, shaped like a regular input's so the trap does not stand out.
	 *
	 * @param string $element_id Element ID.
	 * @return string
	 */
	public static function get_default_field_id( $element_id ) {
		return self::field_id( Input::get_element_type(), $element_id );
	}

	/**
	 * Per-site class that hides the field.
	 *
	 * @return string
	 */
	public static function get_hidden_class() {
		return 'e-' . substr( wp_hash( 'e-form-field-hidden-class' ), 0, 7 );
	}

	/**
	 * Owner form ID that does not exist, so AI agents reading the form's
	 * own controls never see the field, while bots and the handler do.
	 *
	 * @return string
	 */
	public static function get_detached_form_id() {
		return 'e-' . substr( wp_hash( 'e-form-field-form-owner' ), 0, 7 );
	}

	/**
	 * Inline rule that hides the field.
	 *
	 * @return string
	 */
	public static function get_inline_styles() {
		return '.' . self::get_hidden_class() . ' { display: none !important; }';
	}

	/**
	 * {@inheritdoc}
	 */
	protected function define_atomic_controls(): array {
		return array(
			Section::make()
				->set_label( __( 'Settings', 'openbuilder' ) )
				->set_id( 'settings' )
				->set_items(
					array(
						Text_Control::bind_to( self::CSSID )
							->set_label( __( 'ID', 'openbuilder' ) )
							->set_meta(
								array(
									'layout'     => 'two-columns',
									'topDivider' => false,
								)
							),
					)
				),
		);
	}

	/**
	 * {@inheritdoc}
	 */
	protected function get_templates(): array {
		return array( 'openbuilder/forms/honeypot' => self::template( 'honeypot' ) );
	}

	/**
	 * Not part of the page text.
	 *
	 * @return string
	 */
	public function render_markdown(): string {
		return '';
	}

	/**
	 * Saved ID or the default one.
	 *
	 * @param mixed $value Saved ID.
	 * @return string
	 */
	private function resolve_id( $value ) {
		return is_string( $value ) && '' !== $value ? $value : self::get_default_field_id( (string) $this->get_id() );
	}
}
