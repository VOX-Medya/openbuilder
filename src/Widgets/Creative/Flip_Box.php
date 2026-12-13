<?php
/**
 * Flip Box widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Creative;

use Elementor\Group_Control_Image_Size;
use Elementor\Icons_Manager;
use Elementor\Utils;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Two-sided box that turns over on hover or focus.
 */
class Flip_Box extends Base {

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'flip-box';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Flip Box', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_icon() {
		return 'eicon-flip-box';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_keywords() {
		return array( 'flip', 'box', 'card', 'hover', 'rotate', '3d' );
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
		return ! self::optimized_markup();
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_style_depends(): array {
		return array( 'widget-flip-box' );
	}

	/**
	 * Prints a heading or description of one side.
	 *
	 * @param string $tag   HTML tag.
	 * @param string $class CSS class.
	 * @param string $text  Content.
	 */
	private static function print_text( $tag, $class, $text ) {
		if ( empty( $text ) ) {
			return;
		}
		?>
							<<?php Utils::print_validated_html_tag( $tag ); ?> class="<?php echo esc_attr( $class ); ?>">
								<?php echo wp_kses_post( $text ); ?>
							</<?php Utils::print_validated_html_tag( $tag ); ?>>
		<?php
	}

	/**
	 * Prints the front graphic (image or icon).
	 *
	 * @param array $s Settings.
	 */
	private function print_graphic( array $s ) {
		$migration = Icons_Manager::is_migration_allowed();

		if ( 'image' === $s['graphic_element'] && ! empty( $s['image']['url'] ) ) {
			?>
							<div class="elementor-flip-box__image">
								<?php Group_Control_Image_Size::print_attachment_image_html( $s ); ?>
							</div>
			<?php
			return;
		}

		if ( 'icon' !== $s['graphic_element'] ) {
			return;
		}

		$this->add_render_attribute( 'icon-wrapper', 'class', array( 'elementor-icon-wrapper', 'elementor-view-' . $s['icon_view'] ) );
		if ( 'default' !== $s['icon_view'] ) {
			$this->add_render_attribute( 'icon-wrapper', 'class', 'elementor-shape-' . $s['icon_shape'] );
		}
		if ( ! isset( $s['icon'] ) && ! $migration ) {
			$s['icon'] = 'fa fa-star'; // Value saved before icon libraries existed.
		}
		if ( ! empty( $s['icon'] ) ) {
			$this->add_render_attribute(
				'icon',
				array(
					'class'       => $s['icon'],
					'aria-hidden' => 'true',
				)
			);
		}

		if ( empty( $s['icon'] ) && empty( $s['selected_icon'] ) ) {
			return;
		}
		$use_new = ( empty( $s['icon'] ) && $migration ) || isset( $s['__fa4_migrated']['selected_icon'] );
		?>
							<div <?php $this->print_render_attribute_string( 'icon-wrapper' ); ?>>
								<div class="elementor-icon">
									<?php
									if ( $use_new ) {
										Icons_Manager::render_icon( $s['selected_icon'], array( 'aria-hidden' => 'true' ) );
									} else {
										echo '<i ' . $this->get_render_attribute_string( 'icon' ) . '></i>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
									}
									?>
								</div>
							</div>
		<?php
	}

	/**
	 * {@inheritdoc}
	 */
	protected function render() {
		$s          = $this->get_settings_for_display();
		$back_tag   = 'div';
		$button_tag = 'a';
		$title_tag  = Utils::validate_html_tag( $s['title_tag'] );
		$desc_tag   = Utils::validate_html_tag( $s['description_tag'] );

		$this->add_render_attribute( 'button', 'class', array( 'elementor-flip-box__button', 'elementor-button', 'elementor-size-' . $s['button_size'] ) );
		$this->add_render_attribute( 'wrapper', 'class', 'elementor-flip-box__layer elementor-flip-box__back' );

		if ( ! empty( $s['link']['url'] ) ) {
			$target = 'button';
			if ( 'box' === $s['link_click'] ) {
				$back_tag   = 'a';
				$button_tag = 'span';
				$target     = 'wrapper';
			}
			$this->add_link_attributes( $target, $s['link'] );
		} else {
			$this->add_render_attribute(
				'button',
				array(
					'role'     => 'button',
					'tabindex' => '0',
				)
			);
		}
		?>
		<div class="elementor-flip-box" tabindex="0">
			<div class="elementor-flip-box__layer elementor-flip-box__front">
				<div class="elementor-flip-box__layer__overlay">
					<div class="elementor-flip-box__layer__inner">
						<?php
						$this->print_graphic( $s );
						self::print_text( $title_tag, 'elementor-flip-box__layer__title', $s['title_text_a'] );
						self::print_text( $desc_tag, 'elementor-flip-box__layer__description', $s['description_text_a'] );
						?>
					</div>
				</div>
			</div>
			<<?php Utils::print_validated_html_tag( $back_tag ); ?> <?php $this->print_render_attribute_string( 'wrapper' ); ?>>
			<div class="elementor-flip-box__layer__overlay">
				<div class="elementor-flip-box__layer__inner">
					<?php
					self::print_text( $title_tag, 'elementor-flip-box__layer__title', $s['title_text_b'] );
					self::print_text( $desc_tag, 'elementor-flip-box__layer__description', $s['description_text_b'] );
					if ( ! empty( $s['button_text'] ) ) :
						?>
						<<?php Utils::print_validated_html_tag( $button_tag ); ?> <?php $this->print_render_attribute_string( 'button' ); ?>>
							<?php echo wp_kses_post( $s['button_text'] ); ?>
						</<?php Utils::print_validated_html_tag( $button_tag ); ?>>
					<?php endif; ?>
			</div>
		</div>
		</<?php Utils::print_validated_html_tag( $back_tag ); ?>>
		</div>
		<?php
	}
}
