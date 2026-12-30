<?php
/**
 * Slides widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Creative;

use Elementor\Control_Media;
use Elementor\Icons_Manager;
use Elementor\Utils;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Full width slider with background, heading, text and button per slide.
 */
class Slides extends Base {

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'slides';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Slides', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_icon() {
		return 'eicon-slides';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_keywords() {
		return array( 'slides', 'slider', 'carousel', 'hero', 'banner' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_script_depends() {
		return array( 'imagesloaded', 'swiper', 'ob-slides' );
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
		return array( 'e-swiper', 'widget-slides' );
	}

	/**
	 * Prints a navigation arrow icon.
	 *
	 * @param string $which previous|next.
	 */
	private static function print_arrow( $which ) {
		$side = 'next' === $which ? 'right' : 'left';
		if ( is_rtl() ) {
			$side = 'right' === $side ? 'left' : 'right';
		}
		Icons_Manager::render_icon(
			array(
				'library' => 'eicons',
				'value'   => 'eicon-chevron-' . $side,
			),
			array( 'aria-hidden' => 'true' )
		);
	}

	/**
	 * Markup of one slide.
	 *
	 * @param array $slide Slide.
	 * @param int   $index Index.
	 * @param array $s     Settings.
	 * @return string
	 */
	private function slide_html( array $slide, $index, array $s ) {
		$outer_tag   = 'div';
		$outer_attrs = '';
		$button_tag  = 'div';
		$button_link = '';

		if ( ! empty( $slide['link']['url'] ) ) {
			$this->add_link_attributes( 'slide_link' . $index, $slide['link'] );
			if ( 'button' === $slide['link_click'] ) {
				$button_tag  = 'a';
				$button_link = $this->get_render_attribute_string( 'slide_link' . $index );
			} else {
				$outer_tag   = 'a';
				$outer_attrs = $this->get_render_attribute_string( 'slide_link' . $index );
			}
		}

		$bg_key = 'slide_bg_' . $index;
		$this->add_render_attribute( $bg_key, 'class', 'swiper-slide-bg' );
		if ( $slide['background_ken_burns'] ) {
			$this->add_render_attribute( $bg_key, 'class', array( 'elementor-ken-burns', 'elementor-ken-burns--' . $slide['zoom_direction'] ) );
		}
		if ( ! empty( $slide['background_image']['id'] ) ) {
			$this->add_render_attribute( $bg_key, 'role', 'img' );
			$this->add_render_attribute( $bg_key, 'aria-label', Control_Media::get_image_alt( $slide['background_image'] ) );
		}

		$title_tag = Utils::validate_html_tag( $s['slides_title_tag'] );
		$desc_tag  = Utils::validate_html_tag( $s['slides_description_tag'] );

		$html = '<div ' . $this->get_render_attribute_string( $bg_key ) . '></div>';
		if ( 'yes' === $slide['background_overlay'] ) {
			$html .= '<div class="elementor-background-overlay"></div>';
		}
		$html .= '<' . $outer_tag . ' class="swiper-slide-inner" ' . $outer_attrs . '><div class="swiper-slide-contents">';
		if ( $slide['heading'] ) {
			$html .= '<' . $title_tag . ' class="elementor-slide-heading">' . wp_kses_post( $slide['heading'] ) . '</' . $title_tag . '>';
		}
		if ( $slide['description'] ) {
			$html .= '<' . $desc_tag . ' class="elementor-slide-description">' . wp_kses_post( $slide['description'] ) . '</' . $desc_tag . '>';
		}
		if ( $slide['button_text'] ) {
			$html .= '<' . $button_tag . ' ' . $button_link . ' ' . $this->get_render_attribute_string( 'button' ) . '>' . wp_kses_post( $slide['button_text'] ) . '</' . $button_tag . '>';
		}
		$html .= '</div></' . $outer_tag . '>';

		return '<div class="elementor-repeater-item-' . esc_attr( $slide['_id'] ) . ' swiper-slide" role="group" aria-roledescription="slide">' . $html . '</div>';
	}

	/**
	 * {@inheritdoc}
	 */
	protected function render() {
		$s = $this->get_settings_for_display();
		if ( empty( $s['slides'] ) ) {
			return;
		}

		$optimized = self::optimized_markup();

		$this->add_render_attribute(
			'wrapper',
			array(
				'class'                => array( 'elementor-slides-wrapper', 'elementor-main-swiper', 'swiper' ),
				'role'                 => 'region',
				'aria-roledescription' => 'carousel',
				'aria-label'           => $s['slides_name'],
				'dir'                  => is_rtl() ? 'rtl' : 'ltr',
				'data-animation'       => $s['content_animation'],
			)
		);
		$this->add_render_attribute( 'button', 'class', array( 'elementor-button', 'elementor-slide-button' ) );
		if ( ! empty( $s['button_size'] ) ) {
			$this->add_render_attribute( 'button', 'class', 'elementor-size-' . $s['button_size'] );
		}

		$html = '';
		foreach ( array_values( $s['slides'] ) as $index => $slide ) {
			$html .= $this->slide_html( $slide, $index, $s );
		}

		$arrows = in_array( $s['navigation'], array( 'arrows', 'both' ), true );
		$dots   = in_array( $s['navigation'], array( 'dots', 'both' ), true );
		$many   = count( $s['slides'] ) > 1;
		?>
		<?php if ( ! $optimized ) : ?>
		<div class="elementor-swiper">
		<?php endif; ?>
			<div <?php $this->print_render_attribute_string( 'wrapper' ); ?>>
				<div class="swiper-wrapper elementor-slides">
					<?php echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Slide text is filtered, tags are validated or fixed, and attributes are escaped. ?>
				</div>
				<?php if ( $many && $arrows ) : ?>
						<div class="elementor-swiper-button elementor-swiper-button-prev" role="button" tabindex="0" aria-label="<?php echo esc_attr( self::text( 'Previous slide' ) ); ?>">
							<?php self::print_arrow( 'previous' ); ?>
						</div>
						<div class="elementor-swiper-button elementor-swiper-button-next" role="button" tabindex="0" aria-label="<?php echo esc_attr( self::text( 'Next slide' ) ); ?>">
							<?php self::print_arrow( 'next' ); ?>
						</div>
				<?php endif; ?>
				<?php if ( $many && $dots ) : ?>
						<div class="swiper-pagination"></div>
				<?php endif; ?>
			</div>
		<?php if ( ! $optimized ) : ?>
		</div>
		<?php endif; ?>
		<?php
	}
}
