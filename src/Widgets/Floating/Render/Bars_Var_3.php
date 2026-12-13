<?php
/**
 * Renderer of the coupon floating bar.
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
 * Markup of the coupon variant: announcement, icon and a coupon button
 * that copies the code.
 */
class Bars_Var_3 extends Floating_Bars_Core_Render {

	/**
	 * Background shapes of the coupon button.
	 *
	 * @var array<string, string>
	 */
	const SHAPES = array(
		'price-tag'     => '<svg class="e-floating-bars__shape e-floating-bars__price-tag" fill="none" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 130.67 42"><path class="shape path" d="M124.67 1H21.37c-1.3 0-2.56.51-3.49 1.42l-15.37 15a5.005 5.005 0 0 0 0 7.16l15.38 15c.93.91 2.19 1.42 3.49 1.42h103.29c2.76 0 5-2.24 5-5V6c0-2.76-2.24-5-5-5ZM15.34 25c-2.21 0-4-1.79-4-4s1.79-4 4-4 4 1.79 4 4-1.79 4-4 4Z"/></svg>',
		'gift-tag'      => "<svg class=\"e-floating-bars__shape e-floating-bars__gift-tag\" viewBox=\"0 0 111 40\" fill=\"none\" xmlns=\"http://www.w3.org/2000/svg\">\n<path d=\"M1 20C1 9.50229 9.50229 1 20 1H110V39H20C9.50229 39 1 30.4977 1 20ZM11 20C11 22.7623 13.2377 25 16 25C18.7623 25 21 22.7623 21 20C21 17.2377 18.7623 15 16 15C13.2377 15 11 17.2377 11 20Z\" class=\"shape path\"/>\n</svg>",
		'round-ticket'  => '<svg class="e-floating-bars__shape e-floating-bars__round-ticket" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 104 40"><path class="shape path" d="M96.5 8.51v.522l.428.298A12.972 12.972 0 0 1 102.5 20c0 4.42-2.199 8.319-5.572 10.67l-.428.298V39h-89v-8.032l-.428-.298A12.972 12.972 0 0 1 1.5 20c0-4.42 2.199-8.319 5.572-10.67l.428-.298V1h89v7.51Z"/></svg>',
		'square-ticket' => '<svg class="e-floating-bars__shape e-floating-bars__square-ticket" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 106 40"><path class="shape path" d="M7.429 1H99.57a7.003 7.003 0 0 0 4.929 5.712v26.576A7.015 7.015 0 0 0 99.57 39H7.43A7.011 7.011 0 0 0 1.5 33.071V6.93A7.012 7.012 0 0 0 7.429 1Z"/></svg>',
	);

	/**
	 * Prints the coupon's background shape.
	 */
	public function render_shape(): void {
		$type = $this->settings['style_coupon_type'];
		if ( isset( self::SHAPES[ $type ] ) ) {
			echo self::SHAPES[ $type ]; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG.
		}
	}

	/**
	 * Prints the coupon button.
	 */
	public function render_coupon_button(): void {
		$code      = isset( $this->settings['coupon_code'] ) ? $this->settings['coupon_code'] : '';
		$message   = isset( $this->settings['coupon_success_message'] ) ? $this->settings['coupon_success_message'] : '';
		$copy      = isset( $this->settings['coupon_copy_icon'] ) ? $this->settings['coupon_copy_icon'] : array( 'value' => '' );
		$success   = isset( $this->settings['coupon_success_icon'] ) ? $this->settings['coupon_success_icon'] : array( 'value' => '' );
		$animation = $this->settings['style_coupon_animation'];
		$type      = $this->settings['style_coupon_type'];

		$classes = 'e-floating-bars__coupon-button';
		if ( ! empty( $animation ) && 'none' !== $animation ) {
			$classes .= ' has-entrance-animation';
		}
		if ( ! empty( $type ) ) {
			$classes .= ' is-type-' . $type;
		}
		if ( 'yes' === $this->settings['style_coupon_show_border'] ) {
			$classes .= ' has-border';
		}

		$text = 'Copy %1$s coupon code';
		if ( 0 !== strpos( get_locale(), 'en_' ) ) {
			$text = translate( $text, 'elementor-pro' ); // phpcs:ignore WordPress.WP.I18n
		}
		$this->widget->add_render_attribute(
			'coupon-button',
			array(
				'class'      => $classes,
				'type'       => 'button',
				'aria-label' => esc_attr( sprintf( $text, $this->settings['accessible_name'] ) ),
			)
		);

		if ( '' === $code ) {
			return;
		}
		?>
				<button <?php $this->widget->print_render_attribute_string( 'coupon-button' ); ?>>
					<?php $this->render_shape(); ?>
					<span class="e-floating-bars__coupon-text-group e-floating-bars__coupon-code">
						<?php if ( '' !== $copy['value'] ) : ?>
							<span class="e-floating-bars__coupon-icon"><?php Icons_Manager::render_icon( $copy, array( 'aria-hidden' => 'true' ) ); ?></span>
						<?php endif; ?>
						<span class="e-floating-bars__coupon-text"><?php echo esc_html( $code ); ?></span>
					</span>
					<span class="e-floating-bars__coupon-text-group e-floating-bars__coupon-success is-hidden">
						<?php if ( '' !== $success['value'] ) : ?>
							<span class="e-floating-bars__coupon-icon e-floating-bars__coupon-success-icon"><?php Icons_Manager::render_icon( $success, array( 'aria-hidden' => 'true' ) ); ?></span>
						<?php endif; ?>
						<span class="e-floating-bars__coupon-text e-floating-bars__coupon-success-message"><?php echo esc_html( $message ); ?></span>
					</span>
				</button>
			<?php
	}

	/**
	 * {@inheritdoc}
	 */
	public function render(): void {
		$this->build_layout_render_attribute();
		?>
		<div <?php $this->widget->print_render_attribute_string( 'layout' ); ?>>
			<?php
			$this->render_announcement_text();
			$this->render_announcement_icon();
			$this->render_coupon_button();
			if ( 'yes' === $this->settings['floating_bar_close_switch'] ) {
				$this->render_close_button();
			}
			?>
			<div class="e-floating-bars__overlay"></div>
		</div>
		<?php
	}
}
