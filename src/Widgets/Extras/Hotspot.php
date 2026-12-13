<?php
/**
 * Hotspot widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Extras;

use Elementor\Group_Control_Image_Size;
use Elementor\Icons_Manager;
use Elementor\Utils;
use Elementor\Widget_Image;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * An image with pins that open tooltips. Built on Elementor's image widget.
 */
class Hotspot extends Widget_Image {

	use Spec_Trait;

	/**
	 * {@inheritdoc}
	 */
	protected function register_controls() {
		$this->apply_spec( $this->get_spec() );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'hotspot';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Hotspot', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_icon() {
		return 'eicon-image-hotspot';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_categories() {
		return array( 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_keywords() {
		return array( 'image', 'tooltip', 'CTA', 'dot' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function is_dynamic_content(): bool {
		return false;
	}

	/**
	 * {@inheritdoc}
	 */
	public function has_widget_inner_wrapper(): bool {
		return true;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_style_depends(): array {
		return array( 'widget-hotspot' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_script_depends() {
		return array( 'ob-hotspot' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function register_parent_controls() {
		parent::register_controls();
	}

	/**
	 * {@inheritdoc}
	 */
	protected function render() {
		$s = $this->get_settings_for_display();

		if ( empty( $s['image']['url'] ) ) {
			return;
		}

		$direction_animation = in_array( $s['tooltip_animation'], array( 'e-hotspot--slide-direction', 'e-hotspot--fade-direction' ), true );
		$always_open         = 'none' === $s['tooltip_trigger'];
		$sequenced           = 'yes' === $s['hotspot_sequenced_animation'] ? 'e-hotspot--sequenced' : '';

		Group_Control_Image_Size::print_attachment_image_html( $s, 'image', 'image' );

		foreach ( $s['hotspot'] as $index => $item ) :
			$has_icon  = ! empty( $item['hotspot_icon']['value'] );
			$has_label = ! empty( $item['hotspot_label'] );
			$is_link   = ! empty( $item['hotspot_link']['url'] );
			$tag       = $is_link ? 'a' : 'div';
			$no_tip    = 'click' === $s['tooltip_trigger'] && $is_link;
			// Items saved before the offsets existed (older Elementor) have none.
			$offset_x_unit = isset( $item['hotspot_offset_x']['unit'] ) ? $item['hotspot_offset_x']['unit'] : '';
			$offset_y_unit = isset( $item['hotspot_offset_y']['unit'] ) ? $item['hotspot_offset_y']['unit'] : '';

			$key = $this->get_repeater_setting_key( 'hotspot', 'hotspots', $index );
			$this->add_render_attribute(
				$key,
				array(
					'class' => array(
						'e-hotspot',
						'elementor-repeater-item-' . $item['_id'],
						$sequenced,
						'%' === $offset_x_unit ? 'e-hotspot--position-' . $item['hotspot_horizontal'] : '',
						'%' === $offset_y_unit ? 'e-hotspot--position-' . $item['hotspot_vertical'] : '',
						$is_link ? 'e-hotspot--link' : '',
						$no_tip ? 'e-hotspot--no-tooltip' : '',
					),
				)
			);
			if ( ! $has_label && ! $has_icon ) {
				$this->add_render_attribute( $key, 'class', 'e-hotspot--circle' );
			} elseif ( ! $has_label ) {
				$this->add_render_attribute( $key, 'class', 'e-hotspot--icon' );
			}
			if ( $is_link ) {
				$this->add_link_attributes( $key, $item['hotspot_link'] );
			}

			$trigger = $this->get_repeater_setting_key( 'trigger', 'hotspots', $index );
			$this->add_render_attribute( $trigger, array( 'class' => array( 'e-hotspot__button', $s['hotspot_animation'] ) ) );

			$mask = $this->get_repeater_setting_key( 'e-hotspot__direction-mask', 'hotspots', $index );
			$this->add_render_attribute( $mask, array( 'class' => array( 'e-hotspot__direction-mask', $direction_animation ? 'e-hotspot--tooltip-position' : '' ) ) );

			$from = ( $direction_animation && $item['hotspot_tooltip_position'] && $item['hotspot_position'] ) ? 'e-hotspot--override-tooltip-animation-from-' . $item['hotspot_position'] : '';
			$tip  = $this->get_repeater_setting_key( 'tooltip', 'hotspots', $index );
			$this->add_render_attribute(
				$tip,
				array(
					'class' => array(
						'e-hotspot__tooltip',
						$always_open ? 'e-hotspot--show-tooltip' : '',
						$direction_animation ? '' : 'e-hotspot--tooltip-position',
						$always_open ? '' : $s['tooltip_animation'],
						$from,
					),
				)
			);
			?>

			<<?php Utils::print_validated_html_tag( $tag ); ?> <?php $this->print_render_attribute_string( $key ); ?>>

				<div <?php $this->print_render_attribute_string( $trigger ); ?>>
					<?php if ( ! $has_label && ! $has_icon ) : ?>
						<div class="e-hotspot__outer-circle"></div>
						<div class="e-hotspot__inner-circle"></div>
					<?php else : ?>
						<?php if ( $has_icon ) : ?>
							<div class="e-hotspot__icon"><?php Icons_Manager::render_icon( $item['hotspot_icon'] ); ?></div>
						<?php endif; ?>
						<?php if ( $has_label ) : ?>
							<div class="e-hotspot__label"><?php echo $item['hotspot_label']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Widget text. ?></div>
						<?php endif; ?>
					<?php endif; ?>
				</div>

				<?php if ( $item['hotspot_tooltip_content'] && ! $no_tip ) : ?>
					<?php if ( $direction_animation ) : ?>
						<div <?php $this->print_render_attribute_string( $mask ); ?>>
					<?php endif; ?>
					<div <?php $this->print_render_attribute_string( $tip ); ?> >
						<?php echo $item['hotspot_tooltip_content']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Widget text. ?>
					</div>
					<?php if ( $direction_animation ) : ?>
						</div>
					<?php endif; ?>
				<?php endif; ?>

			</<?php Utils::print_validated_html_tag( $tag ); ?>>

			<?php
		endforeach;
	}

	/**
	 * No editor template: the preview uses server rendering.
	 */
	protected function content_template() {}
}
