<?php
/**
 * Shared parts of the carousel widgets.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Creative;

use Elementor\Group_Control_Image_Size;
use Elementor\Icons_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Swiper based carousel: markup of the slider frame, arrows and pagination.
 */
abstract class Carousel_Base extends Base {

	/**
	 * Spacing defaults for every active device, largest to smallest.
	 *
	 * @return array
	 */
	public static function space_between_defaults() {
		$breakpoints = \Elementor\Plugin::$instance->breakpoints->get_active_breakpoints();
		$devices     = array_reverse( array_keys( $breakpoints ) );
		$position    = in_array( 'widescreen', $devices, true ) ? 1 : 0;
		array_splice( $devices, $position, 0, array( 'desktop' ) );

		$defaults = array();
		foreach ( $devices as $device ) {
			$defaults[ $device . '_default' ] = array( 'size' => 10 );
		}
		return $defaults;
	}

	/**
	 * Slides printed so far (keys stay unique when a slider prints twice).
	 *
	 * @var int
	 */
	private $printed_slides = 0;

	/**
	 * Prints the inside of one slide.
	 *
	 * @param array  $slide Slide.
	 * @param array  $s     Settings.
	 * @param string $key   Unique render attribute key.
	 */
	abstract protected function print_slide( array $slide, array $s, $key );

	/**
	 * {@inheritdoc}
	 */
	public function get_script_depends() {
		return array( 'swiper', 'ob-carousel' );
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
	public function get_group_name() {
		return 'carousel';
	}

	/**
	 * {@inheritdoc}
	 */
	protected function render() {
		$this->print_slider();
	}

	/**
	 * Prints the slider.
	 *
	 * @param array|null $s Settings (display settings when null).
	 */
	protected function print_slider( ?array $s = null ) {
		if ( null === $s ) {
			$s = $this->get_settings_for_display();
		}
		$s = array_merge(
			array(
				'container_class' => 'elementor-main-swiper',
				'video_play_icon' => true,
			),
			$s
		);

		$optimized = self::optimized_markup();
		$many      = count( $s['slides'] ) > 1;

		$this->add_render_attribute(
			'wrapper',
			array(
				'class'                => array( $s['container_class'], 'swiper' ),
				'role'                 => 'region',
				'aria-roledescription' => 'carousel',
				'aria-label'           => $s['slides_name'],
			)
		);
		?>
		<?php if ( ! $optimized ) : ?>
		<div class="elementor-swiper">
		<?php endif; ?>
			<div <?php $this->print_render_attribute_string( 'wrapper' ); ?>>
				<div class="swiper-wrapper">
					<?php
					foreach ( $s['slides'] as $index => $slide ) :
						++$this->printed_slides;
						?>
						<div class="swiper-slide" role="group" aria-roledescription="slide">
							<?php $this->print_slide( $slide, $s, 'slide-' . $index . '-' . $this->printed_slides ); ?>
						</div>
					<?php endforeach; ?>
				</div>
				<?php if ( $many && $s['show_arrows'] ) : ?>
						<div class="elementor-swiper-button elementor-swiper-button-prev" role="button" tabindex="0" aria-label="<?php echo esc_attr( self::text( 'Previous' ) ); ?>">
							<?php self::print_arrow( 'previous' ); ?>
						</div>
						<div class="elementor-swiper-button elementor-swiper-button-next" role="button" tabindex="0" aria-label="<?php echo esc_attr( self::text( 'Next' ) ); ?>">
							<?php self::print_arrow( 'next' ); ?>
						</div>
				<?php endif; ?>
				<?php if ( $many && $s['pagination'] ) : ?>
						<div class="swiper-pagination"></div>
				<?php endif; ?>
			</div>
		<?php if ( ! $optimized ) : ?>
		</div>
		<?php endif; ?>
		<?php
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
	 * Image URL of a slide in the chosen size.
	 *
	 * @param array $slide Slide.
	 * @param array $s     Settings.
	 * @return string
	 */
	protected function slide_image_url( array $slide, array $s ) {
		$url = Group_Control_Image_Size::get_attachment_image_src( $slide['image']['id'], 'image_size', $s );
		return $url ? $url : $slide['image']['url'];
	}

	/**
	 * Lazy-load or direct image attributes.
	 *
	 * @param string $src      Image URL.
	 * @param bool   $lazy     Whether lazy loading is on.
	 * @param string $url_attr Attribute holding the URL when not lazy (src or style).
	 * @return array
	 */
	protected static function image_attributes( $src, $lazy, $url_attr = 'src' ) {
		if ( $lazy ) {
			return array(
				'class'                                    => 'swiper-lazy',
				( 'style' === $url_attr ? 'data-background' : 'data-src' ) => $src,
			);
		}
		if ( 'style' === $url_attr ) {
			return array( 'style' => "background-image: url('" . $src . "')" );
		}
		return array( 'src' => $src );
	}
}
