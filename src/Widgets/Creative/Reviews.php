<?php
/**
 * Reviews widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Creative;

use Elementor\Icons_Manager;
use Elementor\Utils;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Carousel of reviews with star rating and a network icon.
 */
class Reviews extends Carousel_Base {

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'reviews';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Reviews', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_icon() {
		return 'eicon-review';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_keywords() {
		return array( 'reviews', 'rating', 'stars', 'testimonial', 'carousel', 'social' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_style_depends(): array {
		return array( 'e-swiper', 'widget-testimonial-carousel', 'widget-reviews', 'widget-star-rating', 'widget-carousel-module-base' );
	}

	/**
	 * Star rating markup.
	 *
	 * @param array $slide Slide.
	 * @param array $s     Settings.
	 * @return string
	 */
	private static function stars( array $slide, array $s ) {
		$outline = 'outline' === $s['unmarked_star_style'];
		if ( 'star_unicode' === $s['star_style'] ) {
			$glyph = $outline ? '&#9734;' : '&#9733;';
		} else {
			$glyph = ( 'star_fontawesome' === $s['star_style'] && $outline ) ? '&#xE933;' : '&#xE934;';
		}

		$rating = (float) $slide['rating'] > 5 ? 5 : $slide['rating'];
		$whole  = (int) $rating;
		$html   = '';
		for ( $star = 1; $star <= 5; $star++ ) {
			if ( $star <= $whole ) {
				$class = 'elementor-star-full';
			} elseif ( $whole + 1 === $star && $rating !== $whole ) {
				$class = 'elementor-star-' . ( $rating - $whole ) * 10;
			} else {
				$class = 'elementor-star-empty';
			}
			$html .= '<i class="' . $class . '">' . $glyph . '</i>';
		}
		return '<div class="elementor-star-rating">' . $html . '</div>';
	}

	/**
	 * Prints name, stars and title.
	 *
	 * @param array $slide Slide.
	 * @param array $s     Settings.
	 */
	private function print_cite( array $slide, array $s ) {
		if ( empty( $slide['name'] ) && empty( $slide['title'] ) ) {
			return;
		}
		$html = '<cite class="elementor-testimonial__cite">';
		if ( ! empty( $slide['name'] ) ) {
			$html .= '<span class="elementor-testimonial__name">' . $slide['name'] . '</span>';
		}
		if ( ! empty( $slide['rating'] ) ) {
			$html .= self::stars( $slide, $s );
		}
		if ( ! empty( $slide['title'] ) ) {
			$html .= '<span class="elementor-testimonial__title">' . $slide['title'] . '</span>';
		}
		echo wp_kses_post( $html . '</cite>' );
	}

	/**
	 * Prints the network icon.
	 *
	 * @param array  $slide Slide.
	 * @param string $key   Attribute key.
	 */
	private function print_icon( array $slide, $key ) {
		$migration = Icons_Manager::is_migration_allowed();
		if ( ! isset( $slide['social_icon'] ) && ! $migration ) {
			$slide['social_icon'] = 'fa fa-twitter'; // Value saved before icon libraries existed.
		}
		if ( empty( $slide['social_icon'] ) && empty( $slide['selected_social_icon'] ) ) {
			return;
		}

		$use_new = ( empty( $slide['social_icon'] ) && $migration ) || isset( $slide['__fa4_migrated']['selected_social_icon'] );
		$network = empty( $slide['social_icon'] ) ? '' : str_replace( 'fa fa-', '', $slide['social_icon'] );

		if ( $use_new ) {
			ob_start();
			Icons_Manager::render_icon( $slide['selected_social_icon'], array( 'aria-hidden' => 'true' ) );
			$icon = ob_get_clean();
			if ( 'svg' !== $slide['selected_social_icon']['library'] ) {
				$parts   = explode( ' ', $slide['selected_social_icon']['value'], 2 );
				$network = empty( $parts[1] ) ? '' : str_replace( 'fa-', '', $parts[1] );
			}
		} else {
			$icon = '<i class="' . esc_attr( $slide['social_icon'] ) . '" aria-hidden="true"></i>';
		}
		if ( 'svg' === $slide['selected_social_icon']['library'] ) {
			$network = '';
		}

		$wrap = 'icon_wrapper_' . $key;
		$this->add_render_attribute( $wrap, 'class', 'elementor-testimonial__icon elementor-icon' );
		$this->add_render_attribute( $wrap, 'class', 'elementor-icon-' . $network );
		$this->add_render_attribute( $wrap, 'aria-label', esc_attr( self::text( 'Read More' ) ) );

		echo '<div ' . $this->get_render_attribute_string( $wrap ) . '>' . $icon . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icon markup from Elementor, attributes escaped.
	}

	/**
	 * Alt text of the reviewer image.
	 *
	 * @param array $slide Slide.
	 * @return string
	 */
	private static function alt( array $slide ) {
		if ( ! empty( $slide['name'] ) ) {
			return $slide['name'];
		}
		return empty( $slide['image']['alt'] ) ? '' : $slide['image']['alt'];
	}

	/**
	 * {@inheritdoc}
	 */
	protected function print_slide( array $slide, array $s, $key ) {
		$lazy = 'yes' === $this->get_settings( 'lazyload' );

		$this->add_render_attribute( $key . '-testimonial', 'class', 'elementor-testimonial' );
		$this->add_render_attribute( $key . '-testimonial', 'class', 'elementor-repeater-item-' . $slide['_id'] );

		if ( ! empty( $slide['image']['url'] ) ) {
			$attrs        = self::image_attributes( $this->slide_image_url( $slide, $s ), $lazy );
			$attrs['alt'] = self::alt( $slide );
			$this->add_render_attribute( $key . '-image', $attrs );
		}
		?>
		<div <?php $this->print_render_attribute_string( $key . '-testimonial' ); ?>>
			<?php
			if ( $slide['image']['url'] || ! empty( $slide['name'] ) || ! empty( $slide['title'] ) ) :
				$header_tag = empty( $slide['link']['url'] ) ? 'div' : 'a';
				$header     = 'header_' . $slide['_id'];
				$this->add_render_attribute( $header, 'class', 'elementor-testimonial__header' );
				if ( 'a' === $header_tag ) {
					$this->add_link_attributes( $header, $slide['link'] );
				}
				?>
				<<?php Utils::print_validated_html_tag( $header_tag ); ?> <?php $this->print_render_attribute_string( $header ); ?>>
					<?php if ( $slide['image']['url'] ) : ?>
						<div class="elementor-testimonial__image">
							<img <?php $this->print_render_attribute_string( $key . '-image' ); ?>>
							<?php if ( $lazy ) : ?>
								<div class="swiper-lazy-preloader"></div>
							<?php endif; ?>
						</div>
					<?php endif; ?>
					<?php $this->print_cite( $slide, $s ); ?>
					<?php $this->print_icon( $slide, $key ); ?>
				</<?php Utils::print_validated_html_tag( $header_tag ); ?>>
			<?php endif; ?>
			<?php if ( $slide['content'] ) : ?>
				<div class="elementor-testimonial__content">
					<div class="elementor-testimonial__text">
						<?php echo $slide['content']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Widget text, printed as saved. ?>
					</div>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}
}
