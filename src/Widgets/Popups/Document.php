<?php
/**
 * Popup template.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Popups;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Background;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use OpenBuilder\ThemeBuilder\Documents\Theme_Section_Document;
use OpenBuilder\ThemeBuilder\Module as ThemeBuilder;
use OpenBuilder\Widgets\Popups\Display_Settings\Timing;
use OpenBuilder\Widgets\Popups\Display_Settings\Triggers;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A template shown in a modal window.
 *
 * The type name, setting IDs, CSS selectors and the
 * `_elementor_popup_display_settings` meta (triggers and timing rules) follow
 * the format popups saved on existing sites already use.
 */
class Document extends Theme_Section_Document {

	const DISPLAY_SETTINGS_META_KEY = '_elementor_popup_display_settings';

	/**
	 * Triggers and timing stacks, built on first use.
	 *
	 * @var array{triggers:Triggers,timing:Timing}|null
	 */
	private $display_settings = null;

	/**
	 * {@inheritdoc}
	 */
	public static function get_type() {
		return 'popup';
	}

	/**
	 * {@inheritdoc}
	 */
	public static function get_properties() {
		$properties = parent::get_properties();

		$properties['admin_tab_group']     = 'popup';
		$properties['location']            = 'popup';
		$properties['support_kit']         = true;
		$properties['support_site_editor'] = false;
		$properties['support_lazyload']    = false;
		$properties['export_group']        = 'theme-builder';

		return $properties;
	}

	/**
	 * {@inheritdoc}
	 */
	public static function get_title() {
		return __( 'Popup', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public static function get_plural_title() {
		return __( 'Popups', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'popup';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_css_wrapper_selector() {
		return '#elementor-popup-modal-' . $this->get_main_id();
	}

	/**
	 * Saved triggers and timing rules, as stored.
	 *
	 * @return array|string
	 */
	public function get_display_settings_data() {
		return $this->get_main_meta( self::DISPLAY_SETTINGS_META_KEY );
	}

	/**
	 * Stores triggers and timing rules.
	 *
	 * @param array $data Array with `triggers` and `timing` keys.
	 */
	public function save_display_settings_data( $data ) {
		$this->update_main_meta( self::DISPLAY_SETTINGS_META_KEY, $data );
		$this->display_settings = null;
	}

	/**
	 * Triggers and timing stacks.
	 *
	 * @return array{triggers:Triggers,timing:Timing}
	 */
	public function get_display_settings() {
		if ( null === $this->display_settings ) {
			$data = $this->get_display_settings_data();
			if ( ! is_array( $data ) ) {
				$data = array();
			}
			$data += array(
				'triggers' => array(),
				'timing'   => array(),
			);

			$id = $this->get_main_id();

			$this->display_settings = array(
				'triggers' => new Triggers(
					array(
						'id'       => $id,
						'settings' => is_array( $data['triggers'] ) ? $data['triggers'] : array(),
					)
				),
				'timing'   => new Timing(
					array(
						'id'       => $id,
						'settings' => is_array( $data['timing'] ) ? $data['timing'] : array(),
					)
				),
			);
		}

		return $this->display_settings;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_initial_config() {
		$config  = parent::get_initial_config();
		$display = $this->get_display_settings();

		$config['displaySettings'] = array(
			'triggers' => array(
				'controls' => self::in_section( $display['triggers']->get_controls(), 'triggers' ),
				'settings' => $display['triggers']->get_settings(),
			),
			'timing'   => array(
				'controls' => self::in_section( $display['timing']->get_controls(), 'timing' ),
				'settings' => $display['timing']->get_settings(),
			),
		);

		$config['container'] = '.elementor-popup-modal .dialog-widget-content';

		return $config;
	}

	/**
	 * Puts a rule set's controls into one section, the way Pro's rule sets are built, so the editor's controls
	 * view can show them in the publish dialog.
	 *
	 * @param array  $controls Controls of the rule set.
	 * @param string $section  Section name.
	 * @return array
	 */
	private static function in_section( array $controls, $section ) {
		foreach ( $controls as $name => $control ) {
			$controls[ $name ]['tab']     = Controls_Manager::TAB_CONTENT;
			$controls[ $name ]['section'] = $section;
		}

		return array(
			$section => array(
				'name' => $section,
				'type' => Controls_Manager::SECTION,
				'tab'  => Controls_Manager::TAB_CONTENT,
			),
		) + $controls;
	}

	/**
	 * Settings printed in `data-elementor-settings` for the front end script.
	 *
	 * Triggers are only passed when the popup is on the page because of its
	 * display conditions; a popup that is only there for a link or a form
	 * opens on demand and must not open by itself.
	 *
	 * @return array
	 */
	public function get_frontend_settings() {
		$settings = parent::get_frontend_settings();
		$display  = $this->get_display_settings();

		$by_conditions = ThemeBuilder::instance()->get_conditions_manager()->get_documents_for_location( 'popup' );
		if ( $by_conditions && isset( $by_conditions[ $this->get_main_id() ] ) ) {
			$settings['triggers'] = $display['triggers']->get_frontend_settings();
		}

		$settings['timing'] = $display['timing']->get_frontend_settings();

		return $settings;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_export_data() {
		$data    = parent::get_export_data();
		$display = $this->get_display_settings();

		$data['display_settings'] = array(
			'triggers' => $display['triggers']->get_frontend_settings(),
			'timing'   => $display['timing']->get_frontend_settings(),
		);

		return $data;
	}

	/**
	 * {@inheritdoc}
	 *
	 * @param array $data Imported template.
	 */
	public function import( array $data ) {
		parent::import( $data );

		if ( isset( $data['display_settings'] ) && is_array( $data['display_settings'] ) ) {
			$this->save_display_settings_data( $data['display_settings'] );
		}
	}

	/**
	 * {@inheritdoc}
	 */
	protected function get_remote_library_config() {
		$config                       = parent::get_remote_library_config();
		$config['type']               = 'popup';
		$config['default_route']      = 'templates/popups';
		$config['autoImportSettings'] = true;
		$config['category']           = '';
		return $config;
	}

	/**
	 * {@inheritdoc}
	 */
	protected function register_controls() {
		$this->register_layout_controls();

		parent::register_controls();

		$this->register_box_style_controls();
		$this->register_overlay_style_controls();
		$this->register_close_button_style_controls();
		$this->register_advanced_controls();

		\Elementor\Plugin::$instance->controls_manager->add_custom_css_controls( $this );

		Editor_Settings::register_controls( $this );
	}

	/**
	 * Stores conditions, triggers and timing from the editor in their own meta.
	 *
	 * @param array $settings Page settings being saved.
	 */
	protected function save_settings( $settings ) {
		parent::save_settings( Editor_Settings::split_on_save( $this, (array) $settings ) );
	}

	/**
	 * Settings tab: size, position, overlay, close button and animations.
	 */
	private function register_layout_controls() {
		$this->start_controls_section(
			'popup_layout',
			array(
				'label' => __( 'Layout', 'openbuilder' ),
				'tab'   => Controls_Manager::TAB_SETTINGS,
			)
		);

		// Makes Elementor list the popup stylesheet in the template's assets.
		$this->add_control(
			'assets_loading_hidden_control',
			array(
				'type'    => Controls_Manager::HIDDEN,
				'default' => 'hidden',
				'assets'  => array(
					'styles' => array(
						array( 'name' => 'e-popup' ),
					),
				),
			)
		);

		$this->add_responsive_control(
			'width',
			array(
				'label'      => __( 'Width', 'openbuilder' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', 'rem', 'vw', 'custom' ),
				'range'      => array(
					'px'  => array(
						'min' => 100,
						'max' => 1000,
					),
					'em'  => array(
						'min' => 10,
						'max' => 100,
					),
					'rem' => array(
						'min' => 10,
						'max' => 100,
					),
					'vh'  => array(
						'min' => 10,
						'max' => 100,
					),
				),
				'default'    => array( 'size' => 640 ),
				'selectors'  => array(
					'{{WRAPPER}} .dialog-message' => 'width: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'height_type',
			array(
				'label'                => __( 'Height', 'openbuilder' ),
				'type'                 => Controls_Manager::SELECT,
				'default'              => 'auto',
				'options'              => array(
					'auto'          => __( 'Fit to content', 'openbuilder' ),
					'fit_to_screen' => __( 'Fit to screen', 'openbuilder' ),
					'custom'        => __( 'Custom', 'openbuilder' ),
				),
				'selectors_dictionary' => array(
					'fit_to_screen' => '100vh',
				),
				'selectors'            => array(
					'{{WRAPPER}} .dialog-message' => 'height: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'height',
			array(
				'label'      => __( 'Custom height', 'openbuilder' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', 'rem', 'vh', 'custom' ),
				'range'      => array(
					'px' => array(
						'min' => 100,
						'max' => 1000,
					),
					'vh' => array(
						'min' => 10,
						'max' => 100,
					),
				),
				'condition'  => array( 'height_type' => 'custom' ),
				'default'    => array( 'size' => 380 ),
				'selectors'  => array(
					'{{WRAPPER}} .dialog-message' => 'height: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'content_position',
			array(
				'label'                => __( 'Content position', 'openbuilder' ),
				'type'                 => Controls_Manager::SELECT,
				'default'              => 'top',
				'options'              => array(
					'top'    => __( 'Top', 'openbuilder' ),
					'center' => __( 'Center', 'openbuilder' ),
					'bottom' => __( 'Bottom', 'openbuilder' ),
				),
				'condition'            => array( 'height_type!' => 'auto' ),
				'selectors_dictionary' => array(
					'top'    => 'flex-start',
					'bottom' => 'flex-end',
				),
				'selectors'            => array(
					'{{WRAPPER}} .dialog-message' => 'align-items: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'position_heading',
			array(
				'label'     => __( 'Position', 'openbuilder' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_responsive_control(
			'horizontal_position',
			array(
				'label'                => __( 'Horizontal', 'openbuilder' ),
				'type'                 => Controls_Manager::CHOOSE,
				'toggle'               => false,
				'default'              => 'center',
				'options'              => array(
					'left'   => array(
						'title' => __( 'Left', 'openbuilder' ),
						'icon'  => 'eicon-h-align-left',
					),
					'center' => array(
						'title' => __( 'Center', 'openbuilder' ),
						'icon'  => 'eicon-h-align-center',
					),
					'right'  => array(
						'title' => __( 'Right', 'openbuilder' ),
						'icon'  => 'eicon-h-align-right',
					),
				),
				'selectors'            => array(
					'{{WRAPPER}}' => 'justify-content: {{VALUE}}',
				),
				'selectors_dictionary' => array(
					'left'  => 'flex-start',
					'right' => 'flex-end',
				),
			)
		);

		$this->add_responsive_control(
			'vertical_position',
			array(
				'label'                => __( 'Vertical', 'openbuilder' ),
				'type'                 => Controls_Manager::CHOOSE,
				'toggle'               => false,
				'default'              => 'center',
				'options'              => array(
					'top'    => array(
						'title' => __( 'Top', 'openbuilder' ),
						'icon'  => 'eicon-v-align-top',
					),
					'center' => array(
						'title' => __( 'Middle', 'openbuilder' ),
						'icon'  => 'eicon-v-align-middle',
					),
					'bottom' => array(
						'title' => __( 'Bottom', 'openbuilder' ),
						'icon'  => 'eicon-v-align-bottom',
					),
				),
				'selectors'            => array(
					'{{WRAPPER}}' => 'align-items: {{VALUE}}',
				),
				'selectors_dictionary' => array(
					'top'    => 'flex-start',
					'bottom' => 'flex-end',
				),
			)
		);

		$this->add_control(
			'overlay',
			array(
				'label'     => __( 'Overlay', 'openbuilder' ),
				'type'      => Controls_Manager::SWITCHER,
				'label_off' => __( 'Hide', 'openbuilder' ),
				'label_on'  => __( 'Show', 'openbuilder' ),
				'default'   => 'yes',
				'selectors' => array(
					'{{WRAPPER}}' => 'pointer-events: all',
				),
				'separator' => 'before',
			)
		);

		$this->add_control(
			'close_button',
			array(
				'label'     => __( 'Close button', 'openbuilder' ),
				'type'      => Controls_Manager::SWITCHER,
				'label_off' => __( 'Hide', 'openbuilder' ),
				'label_on'  => __( 'Show', 'openbuilder' ),
				'default'   => 'yes',
				'selectors' => array(
					'{{WRAPPER}} .dialog-close-button' => 'display: flex',
				),
			)
		);

		$this->add_responsive_control(
			'entrance_animation',
			array(
				'label'              => __( 'Entrance animation', 'openbuilder' ),
				'type'               => Controls_Manager::ANIMATION,
				'frontend_available' => true,
				'separator'          => 'before',
			)
		);

		$this->add_responsive_control(
			'exit_animation',
			array(
				'label'              => __( 'Exit animation', 'openbuilder' ),
				'type'               => Controls_Manager::EXIT_ANIMATION,
				'frontend_available' => true,
			)
		);

		$this->add_control(
			'entrance_animation_duration',
			array(
				'label'              => __( 'Animation duration (s)', 'openbuilder' ),
				'type'               => Controls_Manager::SLIDER,
				'frontend_available' => true,
				'default'            => array( 'size' => 1.2 ),
				'range'              => array(
					'px' => array(
						'min'  => 0,
						'max'  => 5,
						'step' => 0.1,
					),
				),
				'selectors'          => array(
					'{{WRAPPER}} .dialog-widget-content' => 'animation-duration: {{SIZE}}s',
				),
				'conditions'         => array(
					'relation' => 'or',
					'terms'    => array(
						array(
							'name'     => 'entrance_animation',
							'operator' => '!==',
							'value'    => '',
						),
						array(
							'name'     => 'exit_animation',
							'operator' => '!==',
							'value'    => '',
						),
					),
				),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Style tab: the popup box.
	 */
	private function register_box_style_controls() {
		$this->start_controls_section(
			'section_page_style',
			array(
				'label' => __( 'Popup', 'openbuilder' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Control_Background::get_type(),
			array(
				'name'     => 'background',
				'selector' => '{{WRAPPER}} .dialog-widget-content',
			)
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'border',
				'selector' => '{{WRAPPER}} .dialog-widget-content',
			)
		);

		$this->add_responsive_control(
			'border_radius',
			array(
				'label'      => __( 'Border radius', 'openbuilder' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
				'selectors'  => array(
					'{{WRAPPER}} .dialog-widget-content' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}}',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'           => 'box_shadow',
				'selector'       => '{{WRAPPER}} .dialog-widget-content',
				'fields_options' => array(
					'box_shadow_type' => array( 'default' => 'yes' ),
					'box_shadow'      => array(
						'default' => array(
							'horizontal' => 2,
							'vertical'   => 8,
							'blur'       => 23,
							'spread'     => 3,
							'color'      => 'rgba(0,0,0,0.2)',
						),
					),
				),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Style tab: overlay background.
	 */
	private function register_overlay_style_controls() {
		$this->start_controls_section(
			'section_overlay',
			array(
				'label'     => __( 'Overlay', 'openbuilder' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'overlay' => 'yes' ),
			)
		);

		$this->add_group_control(
			Group_Control_Background::get_type(),
			array(
				'name'           => 'overlay_background',
				'types'          => array( 'classic', 'gradient' ),
				'selector'       => '{{WRAPPER}}',
				'fields_options' => array(
					'background' => array( 'default' => 'classic' ),
					'color'      => array( 'default' => 'rgba(0,0,0,.8)' ),
				),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Style tab: close button.
	 */
	private function register_close_button_style_controls() {
		$this->start_controls_section(
			'section_close_button',
			array(
				'label'     => __( 'Close button', 'openbuilder' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'close_button!' => '' ),
			)
		);

		$this->add_control(
			'close_button_position',
			array(
				'label'              => __( 'Position', 'openbuilder' ),
				'type'               => Controls_Manager::SELECT,
				'options'            => array(
					''        => __( 'Inside', 'openbuilder' ),
					'outside' => __( 'Outside', 'openbuilder' ),
				),
				'frontend_available' => true,
			)
		);

		$offset_range = array(
			'px'  => array(
				'min' => -500,
				'max' => 500,
			),
			'em'  => array(
				'min' => -50,
				'max' => 50,
			),
			'rem' => array(
				'min' => -50,
				'max' => 50,
			),
		);

		$this->add_responsive_control(
			'close_button_vertical',
			array(
				'label'          => __( 'Vertical position', 'openbuilder' ),
				'type'           => Controls_Manager::SLIDER,
				'size_units'     => array( 'px', '%', 'em', 'rem', 'custom' ),
				'range'          => $offset_range,
				'default'        => array( 'unit' => '%' ),
				'tablet_default' => array( 'unit' => '%' ),
				'mobile_default' => array( 'unit' => '%' ),
				'selectors'      => array(
					'{{WRAPPER}} .dialog-close-button' => 'top: {{SIZE}}{{UNIT}}',
				),
			)
		);

		$this->add_responsive_control(
			'close_button_horizontal',
			array(
				'label'          => __( 'Horizontal position', 'openbuilder' ),
				'type'           => Controls_Manager::SLIDER,
				'size_units'     => array( 'px', '%', 'em', 'rem', 'custom' ),
				'range'          => $offset_range,
				'default'        => array( 'unit' => '%' ),
				'tablet_default' => array( 'unit' => '%' ),
				'mobile_default' => array( 'unit' => '%' ),
				'selectors'      => array(
					'body:not(.rtl) {{WRAPPER}} .dialog-close-button' => 'right: {{SIZE}}{{UNIT}}',
					'body.rtl {{WRAPPER}} .dialog-close-button'       => 'left: {{SIZE}}{{UNIT}}',
				),
				'separator'      => 'after',
			)
		);

		$this->start_controls_tabs( 'close_button_style_tabs' );

		$this->start_controls_tab(
			'tab_x_button_normal',
			array( 'label' => __( 'Normal', 'openbuilder' ) )
		);

		$this->add_control(
			'close_button_color',
			array(
				'label'     => __( 'Color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .dialog-close-button i'   => 'color: {{VALUE}}',
					'{{WRAPPER}} .dialog-close-button svg' => 'fill: {{VALUE}}',
				),
			)
		);

		$this->add_control(
			'close_button_background_color',
			array(
				'label'     => __( 'Background color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .dialog-close-button' => 'background-color: {{VALUE}}',
				),
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'tab_x_button_hover',
			array( 'label' => __( 'Hover', 'openbuilder' ) )
		);

		$this->add_control(
			'close_button_hover_color',
			array(
				'label'     => __( 'Color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .dialog-close-button:hover i' => 'color: {{VALUE}}',
				),
			)
		);

		$this->add_control(
			'close_button_hover_background_color',
			array(
				'label'     => __( 'Background color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .dialog-close-button:hover' => 'background-color: {{VALUE}}',
				),
			)
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_responsive_control(
			'icon_size',
			array(
				'label'      => __( 'Size', 'openbuilder' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', 'rem', 'custom' ),
				'selectors'  => array(
					'{{WRAPPER}} .dialog-close-button' => 'font-size: {{SIZE}}{{UNIT}}',
				),
				'separator'  => 'before',
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Advanced tab: closing rules, selector, spacing and classes.
	 */
	private function register_advanced_controls() {
		$this->start_controls_section(
			'section_advanced',
			array(
				'label' => __( 'Advanced', 'openbuilder' ),
				'tab'   => Controls_Manager::TAB_ADVANCED,
			)
		);

		$this->add_control(
			'close_button_delay',
			array(
				'label'              => __( 'Show the close button after (sec)', 'openbuilder' ),
				'type'               => Controls_Manager::NUMBER,
				'min'                => 0.1,
				'max'                => 60,
				'step'               => 0.1,
				'condition'          => array( 'close_button' => 'yes' ),
				'frontend_available' => true,
			)
		);

		$this->add_control(
			'close_automatically',
			array(
				'label'              => __( 'Close by itself after (sec)', 'openbuilder' ),
				'type'               => Controls_Manager::NUMBER,
				'min'                => 0.1,
				'max'                => 60,
				'step'               => 0.1,
				'frontend_available' => true,
			)
		);

		$this->add_control(
			'prevent_close_on_background_click',
			array(
				'label'              => __( 'Keep open on overlay click', 'openbuilder' ),
				'type'               => Controls_Manager::SWITCHER,
				'frontend_available' => true,
			)
		);

		$this->add_control(
			'prevent_close_on_esc_key',
			array(
				'label'              => __( 'Keep open on ESC key', 'openbuilder' ),
				'type'               => Controls_Manager::SWITCHER,
				'frontend_available' => true,
			)
		);

		$this->add_control(
			'prevent_scroll',
			array(
				'label'              => __( 'Lock page scrolling', 'openbuilder' ),
				'type'               => Controls_Manager::SWITCHER,
				'frontend_available' => true,
			)
		);

		$this->add_control(
			'avoid_multiple_popups',
			array(
				'label'              => __( 'Only one popup per page', 'openbuilder' ),
				'type'               => Controls_Manager::SWITCHER,
				'description'        => __( 'Skip this popup when the visitor already saw another popup on this page.', 'openbuilder' ),
				'frontend_available' => true,
			)
		);

		$this->add_control(
			'a11y_navigation',
			array(
				'label'              => __( 'Keyboard navigation', 'openbuilder' ),
				'type'               => Controls_Manager::SWITCHER,
				'default'            => 'yes',
				'description'        => __( 'Keep Tab key focus inside the popup while it is open.', 'openbuilder' ),
				'frontend_available' => true,
			)
		);

		$this->add_control(
			'open_selector',
			array(
				'label'              => __( 'Open on click of', 'openbuilder' ),
				'type'               => Controls_Manager::TEXT,
				'placeholder'        => __( '#id, .class', 'openbuilder' ),
				'description'        => __( 'Clicking matching elements opens the popup. The popup must be on the page through its display conditions.', 'openbuilder' ),
				'frontend_available' => true,
				'dynamic'            => array( 'active' => true ),
				'ai'                 => array( 'active' => false ),
			)
		);

		$this->add_responsive_control(
			'margin',
			array(
				'label'      => __( 'Margin', 'openbuilder' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
				'separator'  => 'before',
				'selectors'  => array(
					'{{WRAPPER}} .dialog-widget-content' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'padding',
			array(
				'label'      => __( 'Padding', 'openbuilder' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
				'selectors'  => array(
					'{{WRAPPER}} .dialog-message' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'classes',
			array(
				'label'              => __( 'CSS classes', 'openbuilder' ),
				'type'               => Controls_Manager::TEXT,
				'title'              => __( 'Class names without the leading dot, e.g. my-class', 'openbuilder' ),
				'ai'                 => array( 'active' => false ),
				'frontend_available' => true,
			)
		);

		$this->end_controls_section();
	}
}
