<?php
/**
 * Step field.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Forms\Fields;

use Elementor\Icons_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Marks the start of a step; the front end script builds the steps from it.
 */
class Step extends Field_Base {

	/**
	 * {@inheritdoc}
	 */
	public function get_type() {
		return 'step';
	}

	/**
	 * {@inheritdoc}
	 */
	public function render( $item, $index, $form ) {
		$icon      = isset( $item['selected_icon'] ) && is_array( $item['selected_icon'] ) ? $item['selected_icon'] : array(
			'value'   => '',
			'library' => '',
		);
		$is_svg    = 'svg' === $icon['library'];
		$font_icon = '';

		if ( $icon['value'] && \Elementor\Plugin::$instance->experiments->is_feature_active( 'e_font_icon_svg' ) ) {
			$font_icon = $is_svg ? Icons_Manager::render_uploaded_svg_icon( $icon['value'] ) : Icons_Manager::render_font_icon( $icon );
		}

		$form->add_render_attribute(
			'step' . $index,
			array(
				'class'               => 'e-field-step elementor-hidden',
				'data-label'          => $item['field_label'],
				'data-previousButton' => $item['previous_button'],
				'data-nextButton'     => $item['next_button'],
				'data-iconUrl'        => $is_svg && $icon['value'] ? $icon['value']['url'] : '',
				'data-iconLibrary'    => ! $is_svg && $icon['value'] ? $icon['value'] : '',
				'data-icon'           => $font_icon,
			)
		);

		echo "\t\t<div " . $form->get_render_attribute_string( 'step' . $index ) . " ></div>\n\n\t\t"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}
