<?php
/**
 * Call to Action widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Creative;

use Elementor\Control_Media;
use Elementor\Group_Control_Image_Size;
use Elementor\Icons_Manager;
use Elementor\Utils;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Promo box with background image, graphic, texts, button and ribbon.
 */
class Call_To_Action extends Base {

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'call-to-action';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Call to Action', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_icon() {
		return 'eicon-image-rollover';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_keywords() {
		return array( 'call to action', 'cta', 'button', 'banner', 'promo' );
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
		return array( 'widget-call-to-action', 'e-transitions' );
	}

	/**
	 * Prints the ribbon.
	 *
	 * @param array $s Settings.
	 */
	private function print_ribbon( array $s ) {
		if ( empty( $s['ribbon_title'] ) ) {
			return;
		}
		$this->add_render_attribute( 'ribbon-wrapper', 'class', 'elementor-ribbon' );
		if ( ! empty( $s['ribbon_horizontal_position'] ) ) {
			$this->add_render_attribute( 'ribbon-wrapper', 'class', 'elementor-ribbon-' . $s['ribbon_horizontal_position'] );
		}
		$this->add_render_attribute( 'ribbon_title', 'class', 'elementor-ribbon-inner' );
		$this->add_inline_editing_attributes( 'ribbon_title' );
		?>
			<div <?php $this->print_render_attribute_string( 'ribbon-wrapper' ); ?>>
				<div <?php $this->print_render_attribute_string( 'ribbon_title' ); ?>>
					<?php echo wp_kses_post( $s['ribbon_title'] ); ?>
				</div>
			</div>
		<?php
	}

	/**
	 * Prints the graphic element (image or icon).
	 *
	 * @param array $s Settings.
	 */
	private function print_graphic( array $s ) {
		if ( 'image' === $s['graphic_element'] && ! empty( $s['graphic_image']['url'] ) ) {
			?>
					<div <?php $this->print_render_attribute_string( 'graphic_element' ); ?>>
						<?php Group_Control_Image_Size::print_attachment_image_html( $s, 'graphic_image' ); ?>
					</div>
			<?php
		} elseif ( 'icon' === $s['graphic_element'] && ( ! empty( $s['icon'] ) || ! empty( $s['selected_icon'] ) ) ) {
			$use_new = ( empty( $s['icon'] ) && Icons_Manager::is_migration_allowed() ) || isset( $s['__fa4_migrated']['selected_icon'] );
			?>
					<div <?php $this->print_render_attribute_string( 'graphic_element' ); ?>>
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
	}

	/**
	 * Prints a text item (title or description).
	 *
	 * @param string $tag  HTML tag.
	 * @param string $key  Setting and attribute key.
	 * @param string $text Content.
	 */
	private function print_item( $tag, $key, $text ) {
		if ( empty( $text ) ) {
			return;
		}
		?>
					<<?php Utils::print_validated_html_tag( $tag ); ?> <?php $this->print_render_attribute_string( $key ); ?>>
						<?php echo wp_kses_post( $text ); ?>
					</<?php Utils::print_validated_html_tag( $tag ); ?>>
		<?php
	}

	/**
	 * {@inheritdoc}
	 */
	protected function render() {
		$s          = $this->get_settings_for_display();
		$outer_tag  = 'div';
		$button_tag = 'a';
		$animation  = '';
		$bg         = '';

		if ( ! empty( $s['bg_image']['id'] ) ) {
			$bg = Group_Control_Image_Size::get_attachment_image_src( $s['bg_image']['id'], 'bg_image', $s );
		} elseif ( ! empty( $s['bg_image']['url'] ) ) {
			$bg = $s['bg_image']['url'];
		}

		$show_bg      = ! ( empty( $bg ) && 'classic' === $s['skin'] );
		$show_content = ! ( empty( $s['title'] ) && empty( $s['description'] ) && empty( $s['button'] ) && 'none' === $s['graphic_element'] );

		$this->add_render_attribute( 'wrapper', 'class', 'elementor-cta' );
		$this->add_render_attribute(
			'background_image',
			array(
				'style'      => 'background-image: url(' . esc_url( $bg ) . ');',
				'role'       => 'img',
				'aria-label' => Control_Media::get_image_alt( $s['bg_image'] ),
			)
		);
		$this->add_render_attribute( 'title', 'class', array( 'elementor-cta__title', 'elementor-cta__content-item', 'elementor-content-item' ) );
		$this->add_render_attribute( 'description', 'class', array( 'elementor-cta__description', 'elementor-cta__content-item', 'elementor-content-item' ) );
		$this->add_render_attribute( 'button', 'class', array( 'elementor-cta__button', 'elementor-button', 'elementor-size-' . $s['button_size'] ) );
		$this->add_render_attribute( 'graphic_element', 'class', array( 'elementor-content-item', 'elementor-cta__content-item' ) );

		if ( 'icon' === $s['graphic_element'] ) {
			$this->add_render_attribute( 'graphic_element', 'class', array( 'elementor-icon-wrapper', 'elementor-cta__icon' ) );
			$this->add_render_attribute( 'graphic_element', 'class', 'elementor-view-' . $s['icon_view'] );
			if ( 'default' !== $s['icon_view'] ) {
				$this->add_render_attribute( 'graphic_element', 'class', 'elementor-shape-' . $s['icon_shape'] );
			}
			if ( ! isset( $s['icon'] ) && ! Icons_Manager::is_migration_allowed() ) {
				$s['icon'] = 'fa fa-star'; // Value saved before icon libraries existed.
			}
			if ( ! empty( $s['icon'] ) ) {
				$this->add_render_attribute( 'icon', 'class', $s['icon'] );
			}
		} elseif ( 'image' === $s['graphic_element'] && ! empty( $s['graphic_image']['url'] ) ) {
			$this->add_render_attribute( 'graphic_element', 'class', 'elementor-cta__image' );
		}

		if ( ! empty( $s['content_animation'] ) && 'cover' === $s['skin'] ) {
			$animation = 'elementor-animated-item--' . $s['content_animation'];
			foreach ( array( 'title', 'graphic_element', 'description' ) as $key ) {
				$this->add_render_attribute( $key, 'class', $animation );
			}
		}

		if ( ! empty( $s['link']['url'] ) ) {
			$target = 'button';
			if ( 'box' === $s['link_click'] ) {
				$outer_tag  = 'a';
				$button_tag = 'span';
				$target     = 'wrapper';
			}
			$this->add_link_attributes( $target, $s['link'] );
		}

		$this->add_inline_editing_attributes( 'title' );
		$this->add_inline_editing_attributes( 'description' );
		$this->add_inline_editing_attributes( 'button' );
		?>
		<<?php Utils::print_validated_html_tag( $outer_tag ); ?> <?php $this->print_render_attribute_string( 'wrapper' ); ?>>
		<?php if ( $show_bg ) : ?>
			<div class="elementor-cta__bg-wrapper">
				<div class="elementor-cta__bg elementor-bg" <?php $this->print_render_attribute_string( 'background_image' ); ?>></div>
				<div class="elementor-cta__bg-overlay"></div>
			</div>
		<?php endif; ?>
		<?php if ( $show_content ) : ?>
			<div class="elementor-cta__content">
				<?php
				$this->print_graphic( $s );
				$this->print_item( Utils::validate_html_tag( $s['title_tag'] ), 'title', $s['title'] );
				$this->print_item( Utils::validate_html_tag( $s['description_tag'] ), 'description', $s['description'] );
				?>
				<?php if ( ! empty( $s['button'] ) ) : ?>
					<div class="elementor-cta__button-wrapper elementor-cta__content-item elementor-content-item <?php echo esc_attr( $animation ); ?>">
					<<?php Utils::print_validated_html_tag( $button_tag ); ?> <?php $this->print_render_attribute_string( 'button' ); ?>>
						<?php echo wp_kses_post( $s['button'] ); ?>
					</<?php Utils::print_validated_html_tag( $button_tag ); ?>>
					</div>
				<?php endif; ?>
			</div>
		<?php endif; ?>
		<?php $this->print_ribbon( $s ); ?>
		</<?php Utils::print_validated_html_tag( $outer_tag ); ?>>
		<?php
	}
}
