<?php
/**
 * Renderer of the ticker floating bar.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Floating\Render;

use Elementor\Icons_Manager;
use Elementor\Modules\FloatingButtons\Classes\Render\Floating_Bars_Core_Render;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Markup of the ticker variant: scrolling headlines with pause/play and
 * close controls.
 */
class Bars_Var_2 extends Floating_Bars_Core_Render {

	/**
	 * Prints the scrolling headlines.
	 */
	protected function render_headlines(): void {
		$classes = 'e-floating-bars__headlines';
		if ( 'yes' === $this->settings['style_ticker_pause_hover'] ) {
			$classes .= ' has-pause-hover';
		}
		$this->widget->add_render_attribute( 'headlines', array( 'class' => $classes ) );
		?>
		<div <?php $this->widget->print_render_attribute_string( 'headlines' ); ?>>
			<div class="e-floating-bars__headlines-inner">
			<?php foreach ( (array) $this->settings['headlines_repeater'] as $key => $headline ) : ?>
				<?php
				$this->widget->add_render_attribute( 'headline-' . $key, array( 'class' => 'e-floating-bars__headline' ) );
				$this->widget->add_link_attributes( 'headline-' . $key, $headline['headlines_url'] );
				?>

				<?php if ( ! empty( $headline['headlines_text'] ) ) : ?>
					<a <?php $this->widget->print_render_attribute_string( 'headline-' . $key ); ?>>
						<?php if ( ! empty( $headline['headlines_icon']['value'] ) ) : ?>
							<span class="e-floating-bars__headline-icon"><?php Icons_Manager::render_icon( $headline['headlines_icon'], array( 'aria-hidden' => 'true' ) ); ?></span>
						<?php endif; ?>
						<span class="e-floating-bars__headline-text"><?php echo esc_html( $headline['headlines_text'] ); ?></span>
					</a>
				<?php endif; ?>
			<?php endforeach; ?>
			</div>
			<div class="e-floating-bars__overlay"></div>
		</div>
		<?php
	}

	/**
	 * Prints the pause and play buttons.
	 */
	protected function render_pause_play_buttons(): void {
		$name = $this->settings['accessible_name'];

		$this->widget->add_render_attribute(
			'pause-button',
			array(
				'class'      => 'e-floating-bars__pause-button',
				'aria-label' => self::label( 'Pause %1$s', $name ),
			)
		);
		$this->widget->add_render_attribute(
			'play-button',
			array(
				'class'      => 'e-floating-bars__play-button',
				'aria-label' => self::label( 'Play %1$s', $name ),
			)
		);
		?>
		<div class="e-floating-bars__play-pause-controls">
			<button <?php $this->widget->print_render_attribute_string( 'pause-button' ); ?>><?php Icons_Manager::render_icon( $this->settings['floating_bar_pause_icon'], array( 'aria-hidden' => 'true' ) ); ?></button>
			<button <?php $this->widget->print_render_attribute_string( 'play-button' ); ?>><?php Icons_Manager::render_icon( $this->settings['floating_bar_play_icon'], array( 'aria-hidden' => 'true' ) ); ?></button>
		</div>
		<?php
	}

	/**
	 * Aria label text from the original add-on's translations.
	 *
	 * @param string $text Text with a %1$s placeholder.
	 * @param string $name Accessible name.
	 * @return string
	 */
	private static function label( $text, $name ) {
		if ( 0 !== strpos( get_locale(), 'en_' ) ) {
			$text = translate( $text, 'elementor-pro' ); // phpcs:ignore WordPress.WP.I18n
		}
		return esc_attr( sprintf( $text, $name ) );
	}

	/**
	 * {@inheritdoc}
	 */
	public function render(): void {
		$this->build_layout_render_attribute();
		$close = 'yes' === $this->settings['floating_bar_close_switch'];
		$pause = 'yes' === $this->settings['floating_bar_pause_switch'];
		?>
		<div <?php $this->widget->print_render_attribute_string( 'layout' ); ?>>
			<?php
			$this->render_headlines();

			if ( $pause || $close ) {
				?>
				<div class="e-floating-bars__ticker-controls">
					<?php
					if ( $pause ) {
						$this->render_pause_play_buttons();
					}
					if ( $close ) {
						$this->render_close_button();
					}
					?>
				</div>
				<?php
			}
			?>
		</div>
		<?php
	}
}
