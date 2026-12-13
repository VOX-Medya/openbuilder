<?php
/**
 * Atomic carousel root element.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Atomic\Carousel;

use Elementor\Modules\AtomicWidgets\Controls\Section;
use Elementor\Modules\AtomicWidgets\Controls\Types\Number_Control;
use Elementor\Modules\AtomicWidgets\Controls\Types\Select_Control;
use Elementor\Modules\AtomicWidgets\Controls\Types\Switch_Control;
use Elementor\Modules\AtomicWidgets\Controls\Types\Text_Control;
use Elementor\Modules\AtomicWidgets\DynamicTags\Dynamic_Prop_Type;
use Elementor\Modules\AtomicWidgets\Elements\Base\Atomic_Element_Base;
use Elementor\Modules\AtomicWidgets\Elements\Base\Has_Element_Template;
use Elementor\Modules\AtomicWidgets\PropTypes\Attributes_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Classes_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Grid_Track_Size_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Primitives\Boolean_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Primitives\Number_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Primitives\String_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Responsive_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Size_Prop_Type;
use Elementor\Modules\AtomicWidgets\Styles\Size_Constants;
use Elementor\Modules\AtomicWidgets\Styles\Style_Definition;
use Elementor\Modules\AtomicWidgets\Styles\Style_Variant;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * `e-carousel`: settings, layout variables and the parts as children.
 */
class Carousel extends Atomic_Element_Base {
	use Has_Element_Template;

	const ELEMENT_TYPE   = 'e-carousel';
	const BASE_STYLE_KEY = 'base';

	/**
	 * {@inheritdoc}
	 *
	 * @param array      $data Element data.
	 * @param array|null $args Arguments.
	 */
	public function __construct( $data = array(), $args = null ) {
		parent::__construct( $data, $args );
		$this->meta( 'is_container', true );
		$this->meta( 'is_compound', true );
	}

	/**
	 * {@inheritdoc}
	 */
	public static function get_type() {
		return self::ELEMENT_TYPE;
	}

	/**
	 * {@inheritdoc}
	 */
	public static function get_element_type(): string {
		return self::ELEMENT_TYPE;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Carousel', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_icon() {
		return 'eicon-nested-carousel';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_keywords() {
		return array( 'atomic', 'carousel', 'slider', 'slides' );
	}

	/**
	 * Ignore meta for component overrides, when components exist.
	 *
	 * @param \Elementor\Modules\AtomicWidgets\PropTypes\Contracts\Prop_Type $prop Prop type.
	 * @return \Elementor\Modules\AtomicWidgets\PropTypes\Contracts\Prop_Type
	 */
	private static function not_overridable( $prop ) {
		if ( class_exists( '\Elementor\Modules\Components\PropTypes\Overridable_Prop_Type' ) ) {
			$prop->meta( \Elementor\Modules\Components\PropTypes\Overridable_Prop_Type::ignore() );
		}
		return $prop;
	}

	/**
	 * {@inheritdoc}
	 */
	protected static function define_props_schema(): array {
		return array(
			'classes'              => Classes_Prop_Type::make()->default( array() ),
			'carousel_name'        => String_Prop_Type::make()->default( '' ),
			'transition_type'      => String_Prop_Type::make()->enum( array( 'slide', 'fade', 'none' ) )->default( 'slide' ),
			'slides_per_view'      => Responsive_Prop_Type::create_from( self::not_overridable( Number_Prop_Type::make()->default( 3 ) ) )->meta( Dynamic_Prop_Type::ignore() ),
			'slides_to_scroll'     => Responsive_Prop_Type::create_from( self::not_overridable( Number_Prop_Type::make()->default( 1 ) ) )->meta( Dynamic_Prop_Type::ignore() ),
			'equal_height'         => Boolean_Prop_Type::make()->default( true ),
			'loop'                 => Boolean_Prop_Type::make()->default( false ),
			'autoplay'             => self::not_overridable( Boolean_Prop_Type::make()->default( false ) ),
			'autoplay_delay'       => Number_Prop_Type::make()->default( 5000 )->meta( Dynamic_Prop_Type::ignore() ),
			'pause_on_hover'       => Boolean_Prop_Type::make()->default( true ),
			'pause_on_interaction' => Boolean_Prop_Type::make()->default( true ),
			'show_autoplay_button' => self::not_overridable( Boolean_Prop_Type::make()->default( false ) ),
			'autoplay_state'       => self::not_overridable( String_Prop_Type::make()->enum( array( 'playing', 'paused' ) )->default( 'playing' ) )->meta( Dynamic_Prop_Type::ignore() ),
			'transition_speed'     => Number_Prop_Type::make()->default( 600 )->meta( Dynamic_Prop_Type::ignore() ),
			'show_arrows'          => self::not_overridable( Boolean_Prop_Type::make()->default( true ) ),
			'pagination_type'      => self::not_overridable( String_Prop_Type::make()->enum( array( 'none', 'dots' ) )->default( 'dots' ) ),
			'attributes'           => self::not_overridable( Attributes_Prop_Type::make() ),
		);
	}

	/**
	 * {@inheritdoc}
	 */
	protected function define_atomic_controls(): array {
		$options = function ( array $list ) {
			$out = array();
			foreach ( $list as $value => $label ) {
				$out[] = array(
					'value' => $value,
					'label' => $label,
				);
			}
			return $out;
		};

		return array(
			Section::make()
				->set_label( __( 'Content', 'openbuilder' ) )
				->set_id( 'content' )
				->set_items(
					array(
						Text_Control::bind_to( 'carousel_name' )->set_label( __( 'Carousel Name', 'openbuilder' ) ),
						Switch_Control::bind_to( 'show_arrows' )->set_label( __( 'Show Arrows', 'openbuilder' ) ),
						Select_Control::bind_to( 'pagination_type' )->set_label( __( 'Pagination', 'openbuilder' ) )->set_options(
							$options(
								array(
									'none' => __( 'None', 'openbuilder' ),
									'dots' => __( 'Dots', 'openbuilder' ),
								)
							)
						),
					)
				),
			Section::make()
				->set_label( __( 'Settings', 'openbuilder' ) )
				->set_id( 'settings' )
				->set_items(
					array(
						Number_Control::bind_to( 'slides_per_view' )->set_label( __( 'Slides Per View', 'openbuilder' ) )->set_min( 1 )->set_max( 10 ),
						Number_Control::bind_to( 'slides_to_scroll' )->set_label( __( 'Slides Per Scroll', 'openbuilder' ) )->set_min( 1 )->set_max( 10 ),
						Switch_Control::bind_to( 'equal_height' )->set_label( __( 'Equal Height', 'openbuilder' ) ),
						Switch_Control::bind_to( 'loop' )->set_label( __( 'Loop', 'openbuilder' ) ),
						Select_Control::bind_to( 'transition_type' )->set_label( __( 'Transition', 'openbuilder' ) )->set_options(
							$options(
								array(
									'slide' => __( 'Slide', 'openbuilder' ),
									'fade'  => __( 'Fade', 'openbuilder' ),
									'none'  => __( 'None', 'openbuilder' ),
								)
							)
						),
						Number_Control::bind_to( 'transition_speed' )->set_label( __( 'Transition Speed', 'openbuilder' ) )->set_min( 100 )->set_max( 3000 ),
						Switch_Control::bind_to( 'autoplay' )->set_label( __( 'Autoplay', 'openbuilder' ) ),
						Number_Control::bind_to( 'autoplay_delay' )->set_label( __( 'Autoplay Delay', 'openbuilder' ) )->set_min( 100 )->set_max( 60000 ),
						Switch_Control::bind_to( 'pause_on_hover' )->set_label( __( 'Pause on Hover', 'openbuilder' ) ),
						Switch_Control::bind_to( 'pause_on_interaction' )->set_label( __( 'Pause on Interaction', 'openbuilder' ) ),
						Switch_Control::bind_to( 'show_autoplay_button' )->set_label( __( 'Show Play/Pause Controls', 'openbuilder' ) ),
						Text_Control::bind_to( '_cssid' )->set_label( __( 'ID', 'openbuilder' ) ),
					)
				),
		);
	}

	/**
	 * {@inheritdoc}
	 */
	protected function define_base_styles(): array {
		return array(
			static::BASE_STYLE_KEY => Style_Definition::make()->add_variant(
				Style_Variant::make()->add_props(
					array(
						'display'               => String_Prop_Type::generate( 'grid' ),
						'grid-template-columns' => Grid_Track_Size_Prop_Type::generate(
							array(
								'size' => 1,
								'unit' => Size_Constants::UNIT_FR,
							)
						),
						'position'              => String_Prop_Type::generate( 'relative' ),
						'padding'               => Size_Prop_Type::generate(
							array(
								'size' => 0,
								'unit' => 'px',
							)
						),
					)
				)
			),
		);
	}

	/**
	 * {@inheritdoc}
	 */
	protected function define_default_children() {
		$slides = array();
		for ( $i = 1; $i <= 4; $i++ ) {
			$slides[] = Slide::generate()->build();
		}
		return array(
			Viewport::generate()->meta( array( 'required' => true ) )->children( array( Container::generate()->meta( array( 'required' => true ) )->children( $slides )->build() ) )->build(),
			Arrow_Prev::generate()->children( array( Arrow_Prev::default_icon() ) )->build(),
			Arrow_Next::generate()->children( array( Arrow_Next::default_icon() ) )->build(),
			Pagination::generate()->children( array( Dot::default_element() ) )->build(),
		);
	}

	/**
	 * {@inheritdoc}
	 */
	protected function define_allowed_child_types() {
		return array( Viewport::ELEMENT_TYPE, Arrow_Prev::ELEMENT_TYPE, Arrow_Next::ELEMENT_TYPE, Pagination::ELEMENT_TYPE, Autoplay_Controls::ELEMENT_TYPE );
	}

	/**
	 * Whether the editor or its preview renders this.
	 *
	 * @return bool
	 */
	private function is_editor_render() {
		return \Elementor\Plugin::$instance->editor->is_edit_mode() || \Elementor\Plugin::$instance->preview->is_preview_mode();
	}

	/**
	 * {@inheritdoc}
	 */
	protected function build_template_context(): array {
		return array_merge(
			$this->build_base_template_context(),
			array(
				'carousel_i18n'          => I18n::labels(),
				// Published pages start playing; the handler follows the real state.
				'autoplay_initial_state' => $this->is_editor_render() ? null : 'playing',
			)
		);
	}

	/**
	 * {@inheritdoc}
	 */
	protected function get_templates(): array {
		return array( 'openbuilder/atomic/carousel' => __DIR__ . '/templates/carousel.html.twig' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_style_depends() {
		return array_merge( parent::get_style_depends(), array( Module::STYLE_HANDLE ) );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_script_depends() {
		return array_merge( parent::get_script_depends(), array( Module::SCRIPT_HANDLE ) );
	}

	/**
	 * Registers the front end handler.
	 */
	public function register_frontend_handlers() {
		wp_register_script( Module::SCRIPT_HANDLE, \OpenBuilder\Support\Assets::src( 'assets/js/frontend/atomic-carousel.js' ), array(), OPENBUILDER_VERSION, true );
	}
}
