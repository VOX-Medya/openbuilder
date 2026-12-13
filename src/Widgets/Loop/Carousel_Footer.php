<?php
/**
 * Arrows and pagination markup of swiper based widgets.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Loop;

use Elementor\Icons_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Prints the navigation arrows and the pagination element after the slides.
 * Arrows and pagination only show when more than one slide is possible.
 */
trait Carousel_Footer {

	/**
	 * Prints the arrows and pagination.
	 *
	 * @param array $settings Settings for display.
	 */
	public function render_carousel_footer( $settings ) {
		$several = $this->carousel_has_several_slides( $settings );

		if ( isset( $settings['arrows'] ) && 'yes' === $settings['arrows'] && $several ) {
			?>
			<div class="elementor-swiper-button elementor-swiper-button-prev" role="button" tabindex="0" aria-label="<?php echo esc_attr( Front_Text::get( 'Previous' ) ); ?>">
				<?php $this->render_carousel_arrow( 'previous' ); ?>
			</div>
			<div class="elementor-swiper-button elementor-swiper-button-next" role="button" tabindex="0" aria-label="<?php echo esc_attr( Front_Text::get( 'Next' ) ); ?>">
				<?php $this->render_carousel_arrow( 'next' ); ?>
			</div>
			<?php
		}

		if ( ! empty( $settings['pagination'] ) && $several ) {
			?>
			<div class="swiper-pagination"></div>
			<?php
		}
	}

	/**
	 * Prints an arrow icon.
	 *
	 * @param string $type `previous` or `next`.
	 */
	private function render_carousel_arrow( $type ) {
		$icon = $this->get_settings_for_display( 'navigation_' . $type . '_icon' );
		if ( empty( $icon['value'] ) ) {
			return;
		}
		Icons_Manager::render_icon( $icon, array( 'aria-hidden' => 'true' ) );
	}

	/**
	 * Number of slides the carousel can hold.
	 *
	 * @param array $settings Settings.
	 * @return mixed
	 */
	protected function carousel_item_count( array $settings ) {
		return isset( $settings['posts_per_page'] ) ? $settings['posts_per_page'] : null;
	}

	/**
	 * Whether arrows and pagination make sense.
	 *
	 * @param array $settings Settings.
	 * @return bool
	 */
	private function carousel_has_several_slides( array $settings ) {
		$count = $this->carousel_item_count( $settings );
		return ( isset( $count ) && 1 < $count ) || '' == $count; // phpcs:ignore Universal.Operators.StrictComparisons.LooseEqual -- An empty setting means "no limit".
	}
}
