<?php
/**
 * Testimonial Carousel widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Creative;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Carousel of quotes with author image, name and title.
 */
class Testimonial_Carousel extends Carousel_Base {

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'testimonial-carousel';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Testimonial Carousel', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_icon() {
		return 'eicon-testimonial-carousel';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_keywords() {
		return array( 'testimonial', 'carousel', 'quote', 'review', 'image' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_style_depends(): array {
		return array( 'e-swiper', 'widget-testimonial-carousel', 'widget-carousel-module-base' );
	}

	/**
	 * Prints the name and title when they belong at this location.
	 *
	 * @param array  $slide Slide.
	 * @param string $where inside|outside (of the content box).
	 */
	private function print_cite( array $slide, $where ) {
		if ( empty( $slide['name'] ) && empty( $slide['title'] ) ) {
			return;
		}
		$layout = 'bubble' === $this->get_settings( 'skin' ) ? 'image_inline' : $this->get_settings( 'layout' );
		$places = array(
			'outside' => array( 'image_above', 'image_right', 'image_left' ),
			'inside'  => array( 'image_inline', 'image_stacked' ),
		);
		if ( ! in_array( $layout, $places[ $where ], true ) ) {
			return;
		}
		$html = '<cite class="elementor-testimonial__cite">';
		if ( ! empty( $slide['name'] ) ) {
			$html .= '<span class="elementor-testimonial__name">' . $slide['name'] . '</span>';
		}
		if ( ! empty( $slide['title'] ) ) {
			$html .= '<span class="elementor-testimonial__title">' . $slide['title'] . '</span>';
		}
		echo $html . '</cite>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Widget text, printed as saved.
	}

	/**
	 * {@inheritdoc}
	 */
	protected function print_slide( array $slide, array $s, $key ) {
		$lazy = 'yes' === $this->get_settings( 'lazyload' );

		$this->add_render_attribute( $key . '-testimonial', 'class', 'elementor-testimonial' );

		if ( ! empty( $slide['image']['url'] ) ) {
			$attrs        = self::image_attributes( $this->slide_image_url( $slide, $s ), $lazy );
			$attrs['alt'] = ! empty( $slide['image']['alt'] ) ? $slide['image']['alt'] : $slide['name'];
			$this->add_render_attribute( $key . '-image', $attrs );
		}
		?>
		<div <?php $this->print_render_attribute_string( $key . '-testimonial' ); ?>>
			<?php if ( $slide['content'] ) : ?>
				<div class="elementor-testimonial__content">
					<div class="elementor-testimonial__text">
						<?php echo $slide['content']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Widget text, printed as saved. ?>
					</div>
					<?php $this->print_cite( $slide, 'outside' ); ?>
				</div>
			<?php endif; ?>
			<div class="elementor-testimonial__footer">
				<?php if ( $slide['image']['url'] ) : ?>
					<div class="elementor-testimonial__image">
						<img <?php $this->print_render_attribute_string( $key . '-image' ); ?>>
						<?php if ( $lazy ) : ?>
							<div class="swiper-lazy-preloader"></div>
						<?php endif; ?>
					</div>
				<?php endif; ?>
				<?php $this->print_cite( $slide, 'inside' ); ?>
			</div>
		</div>
		<?php
	}
}
