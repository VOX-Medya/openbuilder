<?php
/**
 * Search form widget (older version, kept for existing pages).
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Site;

use Elementor\Controls_Manager;
use Elementor\Core\Kits\Documents\Tabs\Global_Colors;
use Elementor\Core\Kits\Documents\Tabs\Global_Typography;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Typography;
use Elementor\Icons_Manager;
use Elementor\Widget_Base;
use OpenBuilder\Compat\ProHooks;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Site search with the classic, minimal or full screen look. Hidden from the
 * panel; pages that already have it keep working.
 */
class Search_Form extends Widget_Base {

	use Widget_Helpers;

	/**
	 * Selector parts used by many style controls.
	 */
	const NOT_FULL = '{{WRAPPER}}:not(.elementor-search-form--skin-full_screen) ';
	const FULL     = '{{WRAPPER}}.elementor-search-form--skin-full_screen input[type="search"].elementor-search-form__input';

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'search-form';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Search Form', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_icon() {
		return 'eicon-site-search';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_categories() {
		return array( 'theme-elements' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_keywords() {
		return array( 'search', 'form' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function has_widget_inner_wrapper(): bool {
		return ! $this->is_optimized_markup();
	}

	/**
	 * {@inheritdoc}
	 */
	public function show_in_panel(): bool {
		return false;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_style_depends(): array {
		$styles = array( 'widget-search-form' );
		if ( Icons_Manager::is_migration_allowed() ) {
			$styles[] = 'elementor-icons-fa-solid';
		}
		return $styles;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_script_depends() {
		return array( 'ob-site-search-form' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function render_plain_content() {}

	/**
	 * {@inheritdoc}
	 */
	protected function register_controls() {
		$this->register_content_controls();
		$this->register_input_style();
		$this->register_button_style();
		$this->register_toggle_style();
	}

	/**
	 * Content section.
	 */
	private function register_content_controls() {
		$classic = array( 'skin' => 'classic' );
		$full    = array( 'skin' => 'full_screen' );

		$this->start_controls_section( 'search_content', array( 'label' => __( 'Search Form', 'openbuilder' ) ) );

		$this->add_deprecation_message(
			'3.24.0',
			__( 'This is the older Search Form widget. New search widgets use the newer Search widget.', 'openbuilder' ),
			'search'
		);

		$this->add_control(
			'skin',
			array(
				'label'              => __( 'Skin', 'openbuilder' ),
				'type'               => Controls_Manager::SELECT,
				'default'            => 'classic',
				'options'            => array(
					'classic'     => __( 'Classic', 'openbuilder' ),
					'minimal'     => __( 'Minimal', 'openbuilder' ),
					'full_screen' => __( 'Full Screen', 'openbuilder' ),
				),
				'prefix_class'       => 'elementor-search-form--skin-',
				'render_type'        => 'template',
				'frontend_available' => true,
			)
		);

		$this->add_control(
			'placeholder',
			array(
				'label'     => __( 'Placeholder', 'openbuilder' ),
				'type'      => Controls_Manager::TEXT,
				'separator' => 'before',
				'default'   => __( 'Search', 'openbuilder' ) . '...',
				'dynamic'   => array( 'active' => true ),
			)
		);

		$this->add_control(
			'heading_button_content',
			array(
				'label'     => __( 'Button', 'openbuilder' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
				'condition' => $classic,
			)
		);

		$this->add_control(
			'button_type',
			array(
				'label'        => __( 'Type', 'openbuilder' ),
				'type'         => Controls_Manager::SELECT,
				'default'      => 'icon',
				'options'      => array(
					'icon' => __( 'Icon', 'openbuilder' ),
					'text' => __( 'Text', 'openbuilder' ),
				),
				'prefix_class' => 'elementor-search-form--button-type-',
				'render_type'  => 'template',
				'condition'    => $classic,
			)
		);

		$this->add_control(
			'button_text',
			array(
				'label'     => __( 'Text', 'openbuilder' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Search', 'openbuilder' ),
				'condition' => array( 'button_type' => 'text' ) + $classic,
			)
		);

		$this->add_control(
			'icon',
			array(
				'label'        => __( 'Icon', 'openbuilder' ),
				'type'         => Controls_Manager::CHOOSE,
				'default'      => 'search',
				'options'      => array(
					'search' => array(
						'title' => __( 'Search', 'openbuilder' ),
						'icon'  => 'eicon-search',
					),
					'arrow'  => array(
						'title' => __( 'Arrow', 'openbuilder' ),
						'icon'  => 'eicon-arrow-right',
					),
				),
				'render_type'  => 'template',
				'prefix_class' => 'elementor-search-form--icon-',
				'condition'    => array( 'button_type' => 'icon' ) + $classic,
			)
		);

		$this->add_control(
			'size',
			array(
				'label'      => __( 'Size', 'openbuilder' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', 'rem', 'custom' ),
				'default'    => array( 'size' => 50 ),
				'selectors'  => array(
					'{{WRAPPER}} .elementor-search-form__container'           => 'min-height: {{SIZE}}{{UNIT}}',
					'{{WRAPPER}} .elementor-search-form__submit'              => 'min-width: {{SIZE}}{{UNIT}}',
					'body:not(.rtl) {{WRAPPER}} .elementor-search-form__icon' => 'padding-left: calc({{SIZE}}{{UNIT}} / 3)',
					'body.rtl {{WRAPPER}} .elementor-search-form__icon'       => 'padding-right: calc({{SIZE}}{{UNIT}} / 3)',
					'{{WRAPPER}} .elementor-search-form__input, {{WRAPPER}}.elementor-search-form--button-type-text .elementor-search-form__submit' => 'padding-left: calc({{SIZE}}{{UNIT}} / 3); padding-right: calc({{SIZE}}{{UNIT}} / 3)',
				),
				'condition'  => array( 'skin!' => 'full_screen' ),
				'separator'  => 'before',
			)
		);

		$this->add_control(
			'toggle_button_content',
			array(
				'label'     => __( 'Toggle', 'openbuilder' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
				'condition' => $full,
			)
		);

		$this->add_control(
			'toggle_align',
			array(
				'label'                => __( 'Alignment', 'openbuilder' ),
				'type'                 => Controls_Manager::CHOOSE,
				'default'              => 'center',
				'options'              => array(
					'start'  => array(
						'title' => __( 'Start', 'openbuilder' ),
						'icon'  => 'eicon-h-align-left',
					),
					'center' => array(
						'title' => __( 'Center', 'openbuilder' ),
						'icon'  => 'eicon-h-align-center',
					),
					'end'    => array(
						'title' => __( 'End', 'openbuilder' ),
						'icon'  => 'eicon-h-align-right',
					),
				),
				'classes'              => 'elementor-control-start-end',
				'selectors_dictionary' => array(
					'left'  => is_rtl() ? 'end' : 'start',
					'right' => is_rtl() ? 'start' : 'end',
				),
				'selectors'            => array( '{{WRAPPER}} .elementor-search-form' => 'text-align: {{VALUE}}' ),
				'condition'            => $full,
			)
		);

		$this->add_control(
			'toggle_size',
			array(
				'label'     => __( 'Size', 'openbuilder' ),
				'type'      => Controls_Manager::SLIDER,
				'default'   => array( 'size' => 33 ),
				'selectors' => array( '{{WRAPPER}} .elementor-search-form__toggle' => '--e-search-form-toggle-size: {{SIZE}}{{UNIT}}' ),
				'condition' => $full,
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Input style section.
	 */
	private function register_input_style() {
		$container = '.elementor-search-form__container';
		$focus     = '.elementor-search-form--focus';
		$no_full   = array( 'skin!' => 'full_screen' );

		$this->start_controls_section(
			'section_input_style',
			array(
				'label' => __( 'Input', 'openbuilder' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'icon_size_minimal',
			array(
				'label'     => __( 'Icon Size', 'openbuilder' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'max' => 100 ) ),
				'selectors' => array( '{{WRAPPER}} .elementor-search-form__icon' => '--e-search-form-icon-size-minimal: {{SIZE}}{{UNIT}}' ),
				'condition' => array( 'skin' => 'minimal' ),
				'separator' => 'before',
			)
		);

		$this->add_control(
			'overlay_background_color',
			array(
				'label'     => __( 'Overlay Color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( "{{WRAPPER}}.elementor-search-form--skin-full_screen $container" => 'background-color: {{VALUE}}' ),
				'condition' => array( 'skin' => 'full_screen' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'input_typography',
				'selector' => '{{WRAPPER}} input[type="search"].elementor-search-form__input',
				'global'   => array( 'default' => Global_Typography::TYPOGRAPHY_TEXT ),
			)
		);

		$this->start_controls_tabs( 'tabs_input_colors' );

		$this->start_controls_tab( 'tab_input_normal', array( 'label' => __( 'Normal', 'openbuilder' ) ) );
		$this->add_control(
			'input_text_color',
			array(
				'label'     => __( 'Text Color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'global'    => array( 'default' => Global_Colors::COLOR_TEXT ),
				'selectors' => array(
					'{{WRAPPER}} .elementor-search-form__input, {{WRAPPER}} .elementor-search-form__icon, {{WRAPPER}} .elementor-lightbox .dialog-lightbox-close-button, {{WRAPPER}} .elementor-lightbox .dialog-lightbox-close-button:hover, ' . self::FULL => 'color: {{VALUE}}; fill: {{VALUE}}',
				),
			)
		);
		$this->add_control(
			'input_background_color',
			array(
				'label'     => __( 'Background Color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					self::NOT_FULL . $container => 'background-color: {{VALUE}}',
					self::FULL                  => 'background-color: {{VALUE}}',
				),
				'condition' => $no_full,
			)
		);
		$this->add_control(
			'input_border_color',
			array(
				'label'     => __( 'Border Color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					self::NOT_FULL . $container => 'border-color: {{VALUE}}',
					self::FULL                  => 'border-color: {{VALUE}}',
				),
			)
		);
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'           => 'input_box_shadow',
				'selector'       => "{{WRAPPER}} $container",
				'fields_options' => array( 'box_shadow_type' => array( 'separator' => 'default' ) ),
				'condition'      => $no_full,
			)
		);
		$this->end_controls_tab();

		$this->start_controls_tab( 'tab_input_focus', array( 'label' => __( 'Focus', 'openbuilder' ) ) );
		$this->add_control(
			'input_text_color_focus',
			array(
				'label'     => __( 'Text Color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					self::NOT_FULL . "$focus .elementor-search-form__input, {{WRAPPER}} $focus .elementor-search-form__icon, {{WRAPPER}} .elementor-lightbox .dialog-lightbox-close-button:hover, " . self::FULL . ':focus' => 'color: {{VALUE}}; fill: {{VALUE}}',
				),
			)
		);
		$this->add_control(
			'input_background_color_focus',
			array(
				'label'     => __( 'Background Color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					self::NOT_FULL . "$focus $container" => 'background-color: {{VALUE}}',
					self::FULL . ':focus'                 => 'background-color: {{VALUE}}',
				),
				'condition' => $no_full,
			)
		);
		$this->add_control(
			'input_border_color_focus',
			array(
				'label'     => __( 'Border Color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					self::NOT_FULL . "$focus $container" => 'border-color: {{VALUE}}',
					self::FULL . ':focus'                 => 'border-color: {{VALUE}}',
				),
			)
		);
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'           => 'input_box_shadow_focus',
				'selector'       => "{{WRAPPER}} $focus $container",
				'fields_options' => array( 'box_shadow_type' => array( 'separator' => 'default' ) ),
				'condition'      => $no_full,
			)
		);
		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_control(
			'button_border_width',
			array(
				'label'      => __( 'Border Width', 'openbuilder' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
				'selectors'  => array(
					self::NOT_FULL . $container => 'border-width: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
					self::FULL                  => 'border-width: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
				'separator'  => 'before',
			)
		);

		$this->add_responsive_control(
			'border_radius',
			array(
				'label'      => __( 'Border Radius', 'openbuilder' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
				'range'      => array(
					'px'  => array( 'max' => 200 ),
					'em'  => array( 'max' => 20 ),
					'rem' => array( 'max' => 20 ),
				),
				'default'    => array( 'size' => 3 ),
				'selectors'  => array(
					self::NOT_FULL . $container => 'border-radius: {{SIZE}}{{UNIT}}',
					self::FULL                  => 'border-radius: {{SIZE}}{{UNIT}}',
				),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Submit button style section.
	 */
	private function register_button_style() {
		$submit = '{{WRAPPER}} .elementor-search-form__submit';

		$this->start_controls_section(
			'section_button_style',
			array(
				'label'     => __( 'Button', 'openbuilder' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'skin' => 'classic' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'      => 'button_typography',
				'selector'  => $submit,
				'global'    => array( 'default' => Global_Typography::TYPOGRAPHY_TEXT ),
				'condition' => array( 'button_type' => 'text' ),
			)
		);

		$this->start_controls_tabs( 'tabs_button_colors' );

		$this->start_controls_tab( 'tab_button_normal', array( 'label' => __( 'Normal', 'openbuilder' ) ) );
		$this->add_control(
			'button_text_color',
			array(
				'label'     => __( 'Text Color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $submit => '--e-search-form-submit-text-color: {{VALUE}}' ),
			)
		);
		$this->add_control(
			'button_background_color',
			array(
				'label'     => __( 'Background Color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'global'    => array( 'default' => Global_Colors::COLOR_SECONDARY ),
				'selectors' => array( $submit => 'background-color: {{VALUE}}' ),
			)
		);
		$this->end_controls_tab();

		$this->start_controls_tab( 'tab_button_hover', array( 'label' => __( 'Hover', 'openbuilder' ) ) );
		$this->add_control(
			'button_text_color_hover',
			array(
				'label'     => __( 'Text Color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					"$submit:hover" => '--e-search-form-submit-text-color: {{VALUE}}',
					"$submit:focus" => '--e-search-form-submit-text-color: {{VALUE}}',
				),
			)
		);
		$this->add_control(
			'button_background_color_hover',
			array(
				'label'     => __( 'Background Color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					"$submit:hover" => 'background-color: {{VALUE}}',
					"$submit:focus" => 'background-color: {{VALUE}}',
				),
			)
		);
		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_responsive_control(
			'icon_size',
			array(
				'label'     => __( 'Icon Size', 'openbuilder' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'max' => 100 ) ),
				'selectors' => array( $submit => '--e-search-form-submit-icon-size: {{SIZE}}{{UNIT}}' ),
				'condition' => array( 'button_type' => 'icon' ),
				'separator' => 'before',
			)
		);

		$this->add_responsive_control(
			'button_width',
			array(
				'label'     => __( 'Width', 'openbuilder' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array(
					'px' => array(
						'min'  => 1,
						'max'  => 10,
						'step' => 0.1,
					),
				),
				'selectors' => array( $submit => 'min-width: calc( {{SIZE}} * {{size.SIZE}}{{size.UNIT}} )' ),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Full screen toggle style section.
	 */
	private function register_toggle_style() {
		$toggle = '{{WRAPPER}} .elementor-search-form__toggle';

		$this->start_controls_section(
			'section_toggle_style',
			array(
				'label'     => __( 'Toggle', 'openbuilder' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'skin' => 'full_screen' ),
			)
		);

		$this->start_controls_tabs( 'tabs_toggle_color' );

		$this->start_controls_tab( 'tab_toggle_normal', array( 'label' => __( 'Normal', 'openbuilder' ) ) );
		$this->add_control(
			'toggle_color',
			array(
				'label'     => __( 'Color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $toggle => '--e-search-form-toggle-color: {{VALUE}}' ),
			)
		);
		$this->add_control(
			'toggle_background_color',
			array(
				'label'     => __( 'Background Color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $toggle => '--e-search-form-toggle-background-color: {{VALUE}}' ),
			)
		);
		$this->end_controls_tab();

		$this->start_controls_tab( 'tab_toggle_hover', array( 'label' => __( 'Hover', 'openbuilder' ) ) );
		$this->add_control(
			'toggle_color_hover',
			array(
				'label'     => __( 'Color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					"$toggle:hover" => '--e-search-form-toggle-color: {{VALUE}}',
					"$toggle:focus" => '--e-search-form-toggle-color: {{VALUE}}',
				),
			)
		);
		$this->add_control(
			'toggle_background_color_hover',
			array(
				'label'     => __( 'Background Color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					"$toggle:hover" => '--e-search-form-toggle-background-color: {{VALUE}}',
					"$toggle:focus" => '--e-search-form-toggle-background-color: {{VALUE}}',
				),
			)
		);
		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_control(
			'toggle_icon_size',
			array(
				'label'     => __( 'Icon Size', 'openbuilder' ),
				'type'      => Controls_Manager::SLIDER,
				'selectors' => array( $toggle => '--e-search-form-toggle-icon-size: calc({{SIZE}}em / 100)' ),
				'separator' => 'before',
			)
		);

		$this->add_control(
			'toggle_border_width',
			array(
				'label'      => __( 'Border Width', 'openbuilder' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
				'range'      => array(
					'px'  => array( 'max' => 20 ),
					'em'  => array( 'max' => 2 ),
					'rem' => array( 'max' => 2 ),
				),
				'selectors'  => array( $toggle => '--e-search-form-toggle-border-width: {{SIZE}}{{UNIT}}' ),
				'separator'  => 'before',
			)
		);

		$this->add_control(
			'toggle_border_radius',
			array(
				'label'      => __( 'Border Radius', 'openbuilder' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
				'selectors'  => array( $toggle => '--e-search-form-toggle-border-radius: {{SIZE}}{{UNIT}}' ),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * {@inheritdoc}
	 */
	protected function render() {
		$settings = $this->get_settings_for_display();
		$input_id = 'elementor-search-form-' . $this->get_id();

		$this->add_render_attribute(
			'form',
			array(
				'class'  => 'elementor-search-form',
				'action' => esc_url( home_url() ),
				'method' => 'get',
			)
		);
		$this->add_render_attribute( 'container', 'class', 'elementor-search-form__container' );
		$this->add_render_attribute(
			'label',
			array(
				'class' => 'elementor-screen-only',
				'for'   => $input_id,
			)
		);
		$this->add_render_attribute(
			'input',
			array(
				'id'          => $input_id,
				'placeholder' => $settings['placeholder'],
				'class'       => 'elementor-search-form__input',
				'type'        => 'search',
				'name'        => 's',
				'value'       => get_search_query(),
			)
		);

		$glyph = 'search';
		if ( 'icon' === $settings['button_type'] && 'arrow' === $settings['icon'] ) {
			$glyph = is_rtl() ? 'arrow-left' : 'arrow-right';
		}
		$this->add_render_attribute( 'icon', 'class', 'fa fa-' . $glyph );
		$icon = array(
			'value'   => 'fas fa-' . $glyph,
			'library' => 'fa-solid',
		);
		$skin = $settings['skin'];
		?>
		<search role="search">
			<form <?php $this->print_render_attribute_string( 'form' ); ?>>
				<?php
				/** Fires before the search input while the pro-hooks module is active. */
				ProHooks::fire( 'elementor_pro/search_form/before_input', $this );
				?>
				<?php if ( 'full_screen' === $skin ) : ?>
				<div class="elementor-search-form__toggle" role="button" tabindex="0" aria-label="<?php esc_attr_e( 'Search', 'openbuilder' ); ?>">
					<?php $this->print_search_icon( $icon, array( 'aria-hidden' => 'true' ) ); ?>
				</div>
				<?php endif; ?>
				<div <?php $this->print_render_attribute_string( 'container' ); ?>>
					<label <?php $this->print_render_attribute_string( 'label' ); ?>><?php esc_html_e( 'Search', 'openbuilder' ); ?></label>
					<?php if ( 'minimal' === $skin ) : ?>
						<div class="elementor-search-form__icon">
							<?php $this->print_search_icon( $icon, array( 'aria-hidden' => 'true' ) ); ?>
							<span class="elementor-screen-only"><?php esc_html_e( 'Search', 'openbuilder' ); ?></span>
						</div>
					<?php endif; ?>
					<input <?php $this->print_render_attribute_string( 'input' ); ?>>
					<?php
					/** Fires after the search input while the pro-hooks module is active. */
					ProHooks::fire( 'elementor_pro/search_form/after_input', $this );
					?>
					<?php if ( 'classic' === $skin ) : ?>
						<button class="elementor-search-form__submit" type="submit" aria-label="<?php esc_attr_e( 'Search', 'openbuilder' ); ?>">
							<?php if ( 'icon' === $settings['button_type'] ) : ?>
								<?php $this->print_search_icon( $icon, $this->get_render_attributes( 'icon' ) ); ?>
							<?php elseif ( ! empty( $settings['button_text'] ) ) : ?>
								<?php echo wp_kses_post( $settings['button_text'] ); ?>
							<?php endif; ?>
						</button>
					<?php endif; ?>
					<?php if ( 'full_screen' === $skin ) : ?>
					<div class="dialog-lightbox-close-button dialog-close-button" role="button" tabindex="0" aria-label="<?php esc_attr_e( 'Close this search box.', 'openbuilder' ); ?>">
						<?php
						Icons_Manager::render_icon(
							array(
								'library' => 'eicons',
								'value'   => 'eicon-close',
							),
							array( 'aria-hidden' => 'true' )
						);
						?>
					</div>
					<?php endif; ?>
				</div>
			</form>
		</search>
		<?php
	}

	/**
	 * Prints the search or arrow icon.
	 *
	 * @param array $icon       Icon setting.
	 * @param array $attributes Attributes.
	 */
	private function print_search_icon( $icon, $attributes = array() ) {
		if ( $this->is_feature_active( 'e_font_icon_svg' ) ) {
			// The SVG needs a box for the border styles.
			echo '<div class="e-font-icon-svg-container">' . Icons_Manager::render_font_icon( $icon, $attributes ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			return;
		}
		if ( ! Icons_Manager::is_migration_allowed() || ! Icons_Manager::render_icon( $icon, array( 'aria-hidden' => 'true' ) ) ) {
			// Escaped as a whole, as existing pages print it.
			echo '<i ' . esc_attr( $this->get_render_attribute_string( 'icon' ) ) . ' aria-hidden="true"></i>';
		}
	}
}
