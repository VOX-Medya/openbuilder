<?php
/**
 * Motion effects group control.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Effects;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Group control `motion_fx`. Field names, defaults and the order of fields are
 * part of the saved data and of each element's `data-settings`, so they follow
 * the format existing pages use: `{name}_motion_fx_scrolling`,
 * `{name}_{effect}_effect`, `{name}_{effect}_{option}`, `{name}_devices`...
 */
class Motion_Fx_Group extends Group_Control_Base {

	/**
	 * Fields cache required by the base class.
	 *
	 * @var array
	 */
	protected static $fields;

	/**
	 * Control type.
	 *
	 * @return string
	 */
	public static function get_type() {
		return 'motion_fx';
	}

	/**
	 * Fields.
	 *
	 * @return array
	 */
	protected function init_fields() {
		$fields = array(
			'motion_fx_scrolling' => array(
				'label'              => esc_html__( 'Scroll effects', 'openbuilder' ),
				'type'               => Controls_Manager::SWITCHER,
				'label_off'          => esc_html__( 'Off', 'openbuilder' ),
				'label_on'           => esc_html__( 'On', 'openbuilder' ),
				'render_type'        => 'ui',
				'frontend_available' => true,
			),
		);

		$this->add_effects( 'scrolling', $this->scrolling_effects(), $fields );

		$origin_conditions = array(
			'terms' => array(
				array(
					'name'  => 'motion_fx_scrolling',
					'value' => 'yes',
				),
				array(
					'relation' => 'or',
					'terms'    => array(
						array(
							'name'  => 'rotateZ_effect',
							'value' => 'yes',
						),
						array(
							'name'  => 'scale_effect',
							'value' => 'yes',
						),
					),
				),
			),
		);

		$fields['transform_origin_x'] = array(
			'label'       => esc_html__( 'Horizontal anchor', 'openbuilder' ),
			'type'        => Controls_Manager::CHOOSE,
			'default'     => 'center',
			'options'     => array(
				'left'   => array(
					'title' => esc_html__( 'Left', 'openbuilder' ),
					'icon'  => 'eicon-h-align-left',
				),
				'center' => array(
					'title' => esc_html__( 'Center', 'openbuilder' ),
					'icon'  => 'eicon-h-align-center',
				),
				'right'  => array(
					'title' => esc_html__( 'Right', 'openbuilder' ),
					'icon'  => 'eicon-h-align-right',
				),
			),
			'conditions'  => $origin_conditions,
			'toggle'      => false,
			'render_type' => 'ui',
			'selectors'   => array(
				'{{SELECTOR}}' => '--e-transform-origin-x: {{VALUE}}',
			),
		);

		$fields['transform_origin_y'] = array(
			'label'      => esc_html__( 'Vertical anchor', 'openbuilder' ),
			'type'       => Controls_Manager::CHOOSE,
			'default'    => 'center',
			'options'    => array(
				'top'    => array(
					'title' => esc_html__( 'Top', 'openbuilder' ),
					'icon'  => 'eicon-v-align-top',
				),
				'center' => array(
					'title' => esc_html__( 'Center', 'openbuilder' ),
					'icon'  => 'eicon-v-align-middle',
				),
				'bottom' => array(
					'title' => esc_html__( 'Bottom', 'openbuilder' ),
					'icon'  => 'eicon-v-align-bottom',
				),
			),
			'conditions' => $origin_conditions,
			'selectors'  => array(
				'{{SELECTOR}}' => '--e-transform-origin-y: {{VALUE}}',
			),
			'toggle'     => false,
		);

		$fields['devices'] = array(
			'label'              => esc_html__( 'Run on', 'openbuilder' ),
			'type'               => Controls_Manager::SELECT2,
			'multiple'           => true,
			'label_block'        => true,
			'default'            => Sticky::devices(),
			'options'            => Sticky::device_options(),
			'condition'          => array(
				'motion_fx_scrolling' => 'yes',
			),
			'render_type'        => 'none',
			'frontend_available' => true,
		);

		$fields['range'] = array(
			'label'              => esc_html__( 'Measure scroll against', 'openbuilder' ),
			'type'               => Controls_Manager::SELECT,
			'options'            => array(
				''         => esc_html__( 'Default', 'openbuilder' ),
				'viewport' => esc_html__( 'Viewport', 'openbuilder' ),
				'page'     => esc_html__( 'Whole page', 'openbuilder' ),
			),
			'condition'          => array(
				'motion_fx_scrolling' => 'yes',
			),
			'render_type'        => 'none',
			'frontend_available' => true,
		);

		$fields['motion_fx_mouse'] = array(
			'label'              => esc_html__( 'Mouse effects', 'openbuilder' ),
			'type'               => Controls_Manager::SWITCHER,
			'label_off'          => esc_html__( 'Off', 'openbuilder' ),
			'label_on'           => esc_html__( 'On', 'openbuilder' ),
			'separator'          => 'before',
			'render_type'        => 'none',
			'frontend_available' => true,
		);

		$this->add_effects( 'mouse', $this->mouse_effects(), $fields );

		return $fields;
	}

	/**
	 * No popover around the whole group.
	 *
	 * @return array
	 */
	protected function get_default_options() {
		return array(
			'popover' => false,
		);
	}

	/**
	 * Slider with a single value.
	 *
	 * @param string $label   Label.
	 * @param float  $default Default size.
	 * @param array  $range   Range for px.
	 * @return array
	 */
	private function slider( $label, $default, array $range ) {
		return array(
			'label'   => $label,
			'type'    => Controls_Manager::SLIDER,
			'default' => array(
				'size' => $default,
			),
			'range'   => array(
				'px' => $range,
			),
		);
	}

	/**
	 * Two handle slider for the part of the viewport an effect runs in.
	 *
	 * @param int $start Start percent.
	 * @param int $end   End percent.
	 * @return array
	 */
	private function viewport( $start, $end ) {
		return array(
			'label'   => esc_html__( 'Viewport', 'openbuilder' ),
			'type'    => Controls_Manager::SLIDER,
			'default' => array(
				'sizes' => array(
					'start' => $start,
					'end'   => $end,
				),
				'unit'  => '%',
			),
			'labels'  => array(
				esc_html__( 'Bottom', 'openbuilder' ),
				esc_html__( 'Top', 'openbuilder' ),
			),
			'scales'  => 1,
			'handles' => 'range',
		);
	}

	/**
	 * Direction select.
	 *
	 * @param array  $options Options.
	 * @param string $default Default, or null for none.
	 * @return array
	 */
	private function direction( array $options, $default = null ) {
		$field = array(
			'label'   => esc_html__( 'Direction', 'openbuilder' ),
			'type'    => Controls_Manager::SELECT,
			'options' => $options,
		);
		if ( null !== $default ) {
			$field['default'] = $default;
		}
		return $field;
	}

	/**
	 * Fade style direction options.
	 *
	 * @param string $in  Label for the "in" direction.
	 * @param string $out Label for the "out" direction.
	 * @return array
	 */
	private function in_out_options( $in, $out ) {
		return array(
			'out-in'     => $in,
			'in-out'     => $out,
			/* translators: 1: first direction, 2: second direction. */
			'in-out-in'  => sprintf( esc_html__( '%1$s then %2$s', 'openbuilder' ), $out, $in ),
			/* translators: 1: first direction, 2: second direction. */
			'out-in-out' => sprintf( esc_html__( '%1$s then %2$s', 'openbuilder' ), $in, $out ),
		);
	}

	/**
	 * Scroll effects and their options.
	 *
	 * @return array
	 */
	private function scrolling_effects() {
		$speed = array(
			'max'  => 10,
			'step' => 0.1,
		);

		$left_right = array(
			''         => esc_html__( 'To the left', 'openbuilder' ),
			'negative' => esc_html__( 'To the right', 'openbuilder' ),
		);

		return array(
			'translateY' => array(
				'label'  => esc_html__( 'Vertical scroll', 'openbuilder' ),
				'fields' => array(
					'direction'     => $this->direction(
						array(
							''         => esc_html__( 'Up', 'openbuilder' ),
							'negative' => esc_html__( 'Down', 'openbuilder' ),
						)
					),
					'speed'         => $this->slider( esc_html__( 'Speed', 'openbuilder' ), 4, $speed ),
					'affectedRange' => $this->viewport( 0, 100 ),
				),
			),
			'translateX' => array(
				'label'  => esc_html__( 'Horizontal scroll', 'openbuilder' ),
				'fields' => array(
					'direction'     => $this->direction( $left_right ),
					'speed'         => $this->slider( esc_html__( 'Speed', 'openbuilder' ), 4, $speed ),
					'affectedRange' => $this->viewport( 0, 100 ),
				),
			),
			'opacity'    => array(
				'label'  => esc_html__( 'Transparency', 'openbuilder' ),
				'fields' => array(
					'direction' => $this->direction( $this->in_out_options( esc_html__( 'Fade in', 'openbuilder' ), esc_html__( 'Fade out', 'openbuilder' ) ), 'out-in' ),
					'level'     => $this->slider(
						esc_html__( 'Level', 'openbuilder' ),
						10,
						array(
							'min'  => 1,
							'max'  => 10,
							'step' => 0.1,
						)
					),
					'range'     => $this->viewport( 20, 80 ),
				),
			),
			'blur'       => array(
				'label'  => esc_html__( 'Blur', 'openbuilder' ),
				'fields' => array(
					'direction' => $this->direction( $this->in_out_options( esc_html__( 'Fade in', 'openbuilder' ), esc_html__( 'Fade out', 'openbuilder' ) ), 'out-in' ),
					'level'     => $this->slider(
						esc_html__( 'Level', 'openbuilder' ),
						7,
						array(
							'min' => 1,
							'max' => 15,
						)
					),
					'range'     => $this->viewport( 20, 80 ),
				),
			),
			'rotateZ'    => array(
				'label'  => esc_html__( 'Rotate', 'openbuilder' ),
				'fields' => array(
					'direction'     => $this->direction( $left_right ),
					'speed'         => $this->slider( esc_html__( 'Speed', 'openbuilder' ), 1, $speed ),
					'affectedRange' => $this->viewport( 0, 100 ),
				),
			),
			'scale'      => array(
				'label'  => esc_html__( 'Scale', 'openbuilder' ),
				'fields' => array(
					'direction' => $this->direction( $this->in_out_options( esc_html__( 'Grow', 'openbuilder' ), esc_html__( 'Shrink', 'openbuilder' ) ), 'out-in' ),
					'speed'     => $this->slider(
						esc_html__( 'Speed', 'openbuilder' ),
						4,
						array(
							'min' => -10,
							'max' => 10,
						)
					),
					'range'     => $this->viewport( 20, 80 ),
				),
			),
		);
	}

	/**
	 * Mouse effects and their options.
	 *
	 * @return array
	 */
	private function mouse_effects() {
		$speed = array(
			'max'  => 10,
			'step' => 0.1,
		);

		return array(
			'mouseTrack' => array(
				'label'  => esc_html__( 'Follow the mouse', 'openbuilder' ),
				'fields' => array(
					'direction' => $this->direction(
						array(
							''         => esc_html__( 'Away from the mouse', 'openbuilder' ),
							'negative' => esc_html__( 'With the mouse', 'openbuilder' ),
						),
						''
					),
					'speed'     => $this->slider( esc_html__( 'Speed', 'openbuilder' ), 1, $speed ),
				),
			),
			'tilt'       => array(
				'label'  => esc_html__( '3D tilt', 'openbuilder' ),
				'fields' => array(
					'direction' => $this->direction(
						array(
							''         => esc_html__( 'Toward the mouse', 'openbuilder' ),
							'negative' => esc_html__( 'Away from the mouse', 'openbuilder' ),
						),
						''
					),
					'speed'     => $this->slider( esc_html__( 'Speed', 'openbuilder' ), 4, $speed ),
				),
			),
		);
	}

	/**
	 * Adds a popover toggle per effect followed by its option fields.
	 *
	 * @param string $group   `scrolling` or `mouse`.
	 * @param array  $effects Effects.
	 * @param array  $fields  Fields, by reference.
	 */
	private function add_effects( $group, array $effects, array &$fields ) {
		$switch = 'motion_fx_' . $group;

		foreach ( $effects as $effect => $effect_args ) {
			$fields[ $effect . '_effect' ] = array(
				'label'              => $effect_args['label'],
				'type'               => Controls_Manager::POPOVER_TOGGLE,
				'condition'          => array(
					$switch => 'yes',
				),
				'render_type'        => 'none',
				'frontend_available' => true,
			);

			$names = array_keys( $effect_args['fields'] );
			$first = reset( $names );
			$last  = end( $names );

			foreach ( $effect_args['fields'] as $name => $field ) {
				if ( $name === $first ) {
					$field['popover']['start'] = true;
				}
				if ( $name === $last ) {
					$field['popover']['end'] = true;
				}

				$field['condition']          = array(
					$switch             => 'yes',
					$effect . '_effect' => 'yes',
				);
				$field['render_type']        = 'none';
				$field['frontend_available'] = true;

				$fields[ $effect . '_' . $name ] = $field;
			}
		}
	}
}
