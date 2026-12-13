<?php
/**
 * Controls and markup of the "load more" button.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Site\Posts;

use Elementor\Controls_Manager;
use Elementor\Core\Kits\Documents\Tabs\Global_Colors;
use Elementor\Core\Kits\Documents\Tabs\Global_Typography;
use Elementor\Group_Control_Background;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Text_Shadow;
use Elementor\Group_Control_Typography;
use Elementor\Icons_Manager;
use Elementor\Widget_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A button that looks like Elementor's button widget. Its settings use the
 * button widget keys (`text`, `selected_icon`, `align`...).
 */
trait Load_More_Button {

	/**
	 * Content controls of the button.
	 *
	 * @param array  $condition    Condition of every control.
	 * @param string $default_text Default text.
	 */
	protected function add_button_content_controls( array $condition, $default_text ) {
		$this->add_control(
			'text',
			array(
				'label'       => __( 'Button Text', 'openbuilder' ),
				'type'        => Controls_Manager::TEXT,
				'dynamic'     => array( 'active' => true ),
				'default'     => $default_text,
				'placeholder' => $default_text,
				'condition'   => $condition,
			)
		);

		$this->add_control(
			'selected_icon',
			array(
				'label'                  => __( 'Icon', 'openbuilder' ),
				'type'                   => Controls_Manager::ICONS,
				'fa4compatibility'       => 'icon',
				'skin'                   => 'inline',
				'label_block'            => false,
				'condition'              => $condition,
				'exclude_inline_options' => array( 'svg' ),
			)
		);

		$with_icon = array_merge(
			$condition,
			array(
				'text!'                 => '',
				'selected_icon[value]!' => '',
			)
		);
		$start     = is_rtl() ? 'right' : 'left';
		$end       = is_rtl() ? 'left' : 'right';

		$this->add_control(
			'icon_align',
			array(
				'label'                => __( 'Icon Position', 'openbuilder' ),
				'type'                 => Controls_Manager::CHOOSE,
				'default'              => is_rtl() ? 'row-reverse' : 'row',
				'options'              => array(
					'row'         => array(
						'title' => __( 'Start', 'openbuilder' ),
						'icon'  => "eicon-h-align-{$start}",
					),
					'row-reverse' => array(
						'title' => __( 'End', 'openbuilder' ),
						'icon'  => "eicon-h-align-{$end}",
					),
				),
				'selectors_dictionary' => array(
					'left'  => is_rtl() ? 'row-reverse' : 'row',
					'right' => is_rtl() ? 'row' : 'row-reverse',
				),
				'selectors'            => array( '{{WRAPPER}} .elementor-button-content-wrapper' => 'flex-direction: {{VALUE}};' ),
				'condition'            => $with_icon,
			)
		);

		$this->add_control(
			'icon_indent',
			array(
				'label'      => __( 'Icon Spacing', 'openbuilder' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', 'rem', 'custom' ),
				'range'      => array(
					'px'  => array( 'max' => 50 ),
					'em'  => array( 'max' => 5 ),
					'rem' => array( 'max' => 5 ),
				),
				'selectors'  => array( '{{WRAPPER}} .elementor-button .elementor-button-content-wrapper' => 'gap: {{SIZE}}{{UNIT}};' ),
				'condition'  => $with_icon,
			)
		);

		$this->add_control(
			'button_css_id',
			array(
				'label'       => __( 'Button ID', 'openbuilder' ),
				'type'        => Controls_Manager::TEXT,
				'dynamic'     => array( 'active' => true ),
				'ai'          => array( 'active' => false ),
				'default'     => '',
				'title'       => __( 'An id without the # sign, e.g. my-id', 'openbuilder' ),
				'description' => __( 'Must be unique on the page. Letters, numbers and underscores only, no spaces.', 'openbuilder' ),
				'separator'   => 'before',
				'condition'   => $condition,
			)
		);
	}

	/**
	 * Style controls of the button.
	 *
	 * @param array  $condition    Condition of every control.
	 * @param string $prefix_class Class prefix of the position control.
	 * @param string $align        Default position.
	 */
	protected function add_button_style_controls( array $condition, $prefix_class, $align ) {
		$button = '{{WRAPPER}} .elementor-button';
		$hover  = '{{WRAPPER}} .elementor-button:hover, {{WRAPPER}} .elementor-button:focus';

		$this->add_responsive_control(
			'align',
			array(
				'label'        => __( 'Position', 'openbuilder' ),
				'type'         => Controls_Manager::CHOOSE,
				'options'      => array(
					'left'    => array(
						'title' => __( 'Left', 'openbuilder' ),
						'icon'  => 'eicon-h-align-left',
					),
					'center'  => array(
						'title' => __( 'Center', 'openbuilder' ),
						'icon'  => 'eicon-h-align-center',
					),
					'right'   => array(
						'title' => __( 'Right', 'openbuilder' ),
						'icon'  => 'eicon-h-align-right',
					),
					'justify' => array(
						'title' => __( 'Stretch', 'openbuilder' ),
						'icon'  => 'eicon-h-align-stretch',
					),
				),
				'prefix_class' => $prefix_class,
				'default'      => $align,
				'condition'    => $condition,
			)
		);

		$start = is_rtl() ? 'right' : 'left';
		$end   = is_rtl() ? 'left' : 'right';
		$this->add_responsive_control(
			'content_align',
			array(
				'label'     => __( 'Alignment', 'openbuilder' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'start'         => array(
						'title' => __( 'Start', 'openbuilder' ),
						'icon'  => "eicon-text-align-{$start}",
					),
					'center'        => array(
						'title' => __( 'Center', 'openbuilder' ),
						'icon'  => 'eicon-text-align-center',
					),
					'end'           => array(
						'title' => __( 'End', 'openbuilder' ),
						'icon'  => "eicon-text-align-{$end}",
					),
					'space-between' => array(
						'title' => __( 'Space between', 'openbuilder' ),
						'icon'  => 'eicon-text-align-justify',
					),
				),
				'default'   => '',
				'selectors' => array( '{{WRAPPER}} .elementor-button .elementor-button-content-wrapper' => 'justify-content: {{VALUE}};' ),
				'condition' => array_merge( $condition, array( 'align' => 'justify' ) ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'      => 'typography',
				'global'    => array( 'default' => Global_Typography::TYPOGRAPHY_ACCENT ),
				'selector'  => $button,
				'condition' => $condition,
			)
		);

		$this->add_group_control(
			Group_Control_Text_Shadow::get_type(),
			array(
				'name'      => 'text_shadow',
				'selector'  => $button,
				'condition' => $condition,
			)
		);

		$this->start_controls_tabs( 'tabs_button_style', array( 'condition' => $condition ) );

		$this->start_controls_tab(
			'tab_button_normal',
			array(
				'label'     => __( 'Normal', 'openbuilder' ),
				'condition' => $condition,
			)
		);
		$this->add_control(
			'button_text_color',
			array(
				'label'     => __( 'Text Color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => array( $button => 'fill: {{VALUE}}; color: {{VALUE}};' ),
				'condition' => $condition,
			)
		);
		$this->add_group_control(
			Group_Control_Background::get_type(),
			array(
				'name'           => 'background',
				'types'          => array( 'classic', 'gradient' ),
				'exclude'        => array( 'image' ),
				'selector'       => $button,
				'fields_options' => array(
					'background' => array( 'default' => 'classic' ),
					'color'      => array( 'global' => array( 'default' => Global_Colors::COLOR_ACCENT ) ),
				),
				'condition'      => $condition,
			)
		);
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'      => 'button_box_shadow',
				'selector'  => $button,
				'condition' => $condition,
			)
		);
		$this->end_controls_tab();

		$this->start_controls_tab(
			'tab_button_hover',
			array(
				'label'     => __( 'Hover', 'openbuilder' ),
				'condition' => $condition,
			)
		);
		$this->add_control(
			'hover_color',
			array(
				'label'     => __( 'Text Color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					$hover                                                                      => 'color: {{VALUE}};',
					'{{WRAPPER}} .elementor-button:hover svg, {{WRAPPER}} .elementor-button:focus svg' => 'fill: {{VALUE}};',
				),
				'condition' => $condition,
			)
		);
		$this->add_group_control(
			Group_Control_Background::get_type(),
			array(
				'name'           => 'button_background_hover',
				'types'          => array( 'classic', 'gradient' ),
				'exclude'        => array( 'image' ),
				'selector'       => $hover,
				'fields_options' => array( 'background' => array( 'default' => 'classic' ) ),
				'condition'      => $condition,
			)
		);
		$this->add_control(
			'button_hover_border_color',
			array(
				'label'     => __( 'Border Color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $hover => 'border-color: {{VALUE}};' ),
				'condition' => $condition,
			)
		);
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'      => 'button_hover_box_shadow',
				'selector'  => $hover,
				'condition' => $condition,
			)
		);
		$this->add_control(
			'button_hover_transition_duration',
			array(
				'label'      => __( 'Transition Duration', 'openbuilder' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 's', 'ms', 'custom' ),
				'default'    => array( 'unit' => 's' ),
				'selectors'  => array( $button => 'transition-duration: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'hover_animation',
			array(
				'label'     => __( 'Hover Animation', 'openbuilder' ),
				'type'      => Controls_Manager::HOVER_ANIMATION,
				'condition' => $condition,
			)
		);
		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'      => 'border',
				'selector'  => $button,
				'separator' => 'before',
				'condition' => $condition,
			)
		);

		$this->add_responsive_control(
			'border_radius',
			array(
				'label'      => __( 'Border Radius', 'openbuilder' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
				'selectors'  => array( $button => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
				'condition'  => $condition,
			)
		);

		$this->add_responsive_control(
			'text_padding',
			array(
				'label'      => __( 'Padding', 'openbuilder' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
				'selectors'  => array( $button => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
				'separator'  => 'before',
				'condition'  => $condition,
			)
		);
	}

	/**
	 * Prints the button.
	 *
	 * @param Widget_Base $widget Widget that holds the settings.
	 */
	protected function print_button( Widget_Base $widget ) {
		$settings = $widget->get_settings_for_display();
		if ( empty( $settings['text'] ) && empty( $settings['selected_icon']['value'] ) ) {
			return;
		}

		$widget->add_render_attribute( 'wrapper', 'class', 'elementor-button-wrapper' );
		$widget->add_render_attribute( 'button', 'class', 'elementor-button' );

		if ( ! empty( $settings['link']['url'] ) ) {
			$widget->add_link_attributes( 'button', $settings['link'] );
			$widget->add_render_attribute( 'button', 'class', 'elementor-button-link' );
		} else {
			$widget->add_render_attribute( 'button', 'role', 'button' );
		}
		if ( ! empty( $settings['button_css_id'] ) ) {
			$widget->add_render_attribute( 'button', 'id', $settings['button_css_id'] );
		}
		$widget->add_render_attribute( 'button', 'class', 'elementor-size-' . ( empty( $settings['size'] ) ? 'sm' : $settings['size'] ) );
		if ( ! empty( $settings['hover_animation'] ) ) {
			$widget->add_render_attribute( 'button', 'class', 'elementor-animation-' . $settings['hover_animation'] );
		}

		$raw      = $widget->get_settings();
		$has_icon = ! empty( $raw['icon'] ) || ! empty( $raw['selected_icon']['value'] );
		$new_icon = isset( $raw['__fa4_migrated']['selected_icon'] ) || ( empty( $raw['icon'] ) && Icons_Manager::is_migration_allowed() );

		$widget->add_render_attribute(
			array(
				'content-wrapper' => array( 'class' => 'elementor-button-content-wrapper' ),
				'icon'            => array( 'class' => 'elementor-button-icon' ),
				'text'            => array( 'class' => 'elementor-button-text' ),
			)
		);
		?>
		<div <?php $widget->print_render_attribute_string( 'wrapper' ); ?>>
			<a <?php $widget->print_render_attribute_string( 'button' ); ?>>
				<span <?php $widget->print_render_attribute_string( 'content-wrapper' ); ?>>
			<?php if ( $has_icon ) : ?>
				<span <?php $widget->print_render_attribute_string( 'icon' ); ?>>
				<?php
				if ( $new_icon ) :
					Icons_Manager::render_icon( $raw['selected_icon'], array( 'aria-hidden' => 'true' ) );
				else :
					?>
					<i class="<?php echo esc_attr( $raw['icon'] ); ?>" aria-hidden="true"></i>
				<?php endif; ?>
			</span>
			<?php endif; ?>
			<?php if ( ! empty( $raw['text'] ) ) : ?>
			<span <?php $widget->print_render_attribute_string( 'text' ); ?>><?php echo wp_kses_post( $raw['text'] ); ?></span>
			<?php endif; ?>
		</span>
			</a>
		</div>
		<?php
	}
}
