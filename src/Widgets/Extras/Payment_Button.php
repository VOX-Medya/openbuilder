<?php
/**
 * Shared base of the payment buttons.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Extras;

use Elementor\Utils;
use Elementor\Widget_Button;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Elementor's button with product, pricing and checkout settings.
 */
abstract class Payment_Button extends Widget_Button {

	use Spec_Trait;

	/**
	 * {@inheritdoc}
	 */
	protected function register_controls() {
		$this->apply_spec( $this->get_spec() );
	}

	const TYPE_CHECKOUT     = 'checkout';
	const TYPE_SUBSCRIPTION = 'subscription';
	const TYPE_DONATION     = 'donation';
	const DONATION_FIXED    = 'fixed';
	const ERROR_GLOBAL      = 'global';
	const ERROR_PAYMENT     = 'payment';

	/**
	 * {@inheritdoc}
	 */
	public function get_categories() {
		return array( 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_group_name() {
		return 'payments';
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
	protected function register_parent_controls() {
		parent::register_controls();
	}

	/**
	 * Default error texts.
	 *
	 * @return array
	 */
	protected function default_messages() {
		return array(
			self::ERROR_GLOBAL  => __( 'An error occurred.', 'openbuilder' ),
			self::ERROR_PAYMENT => __( 'No payment method connected. Contact seller.', 'openbuilder' ),
		);
	}

	/**
	 * Error text: the custom one when set, else the default.
	 *
	 * @param string $id Message ID.
	 * @return string
	 */
	protected function message( $id ) {
		$custom = $this->get_settings_for_display( 'error_message_' . $id );
		if ( ! empty( $custom ) ) {
			return $custom;
		}
		$defaults = $this->default_messages();
		return ! empty( $defaults[ $id ] ) ? $defaults[ $id ] : self::text( 'Unknown error.' );
	}

	/**
	 * Validation errors keyed by message ID.
	 *
	 * @return array
	 */
	abstract protected function errors();

	/**
	 * Prints the hidden error messages the front end script reveals.
	 */
	protected function print_errors() {
		foreach ( $this->errors() as $type => $message ) {
			?>
				<div class="elementor-message elementor-message-danger elementor-hidden elementor-error-message-<?php echo esc_attr( $type ); ?>">
					<?php echo esc_html( $message ); ?>
				</div>
				<?php
		}
	}

	/**
	 * Prints the button element itself.
	 *
	 * @param string $tag HTML tag.
	 */
	protected function print_button_tag( $tag ) {
		$this->add_render_attribute( 'button', 'class', 'elementor-payment-button' );
		?>
		<<?php Utils::print_validated_html_tag( $tag ); ?> <?php $this->print_render_attribute_string( 'button' ); ?>>
			<?php $this->render_text(); ?>
		</<?php Utils::print_validated_html_tag( $tag ); ?>>
		<?php
	}

	/**
	 * Prints the checkout form around the button.
	 */
	abstract protected function print_checkout();

	/**
	 * Whether sandbox (test) mode is on.
	 *
	 * @return bool
	 */
	protected function is_sandbox() {
		return 'yes' === $this->get_settings_for_display( 'sandbox_mode' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function render() {
		$s         = $this->get_settings_for_display();
		$optimized = self::optimized_markup();

		if ( ! $optimized ) {
			$this->add_render_attribute( 'wrapper', 'class', 'elementor-button-wrapper' );
		}

		$this->add_render_attribute( 'button', 'class', 'elementor-button' );
		$this->add_render_attribute( 'button', 'role', 'button' );

		if ( ! empty( $s['button_css_id'] ) ) {
			$this->add_render_attribute( 'button', 'id', $s['button_css_id'] );
		}

		$this->add_render_attribute( 'button', 'class', 'elementor-size-' . ( ! empty( $s['size'] ) ? $s['size'] : 'sm' ) );

		if ( $s['hover_animation'] ) {
			$this->add_render_attribute( 'button', 'class', 'elementor-animation-' . $s['hover_animation'] );
		}
		?>
		<?php if ( ! $optimized ) : ?>
		<div <?php $this->print_render_attribute_string( 'wrapper' ); ?>>
		<?php endif; ?>
			<?php $this->print_checkout(); ?>
		<?php if ( ! $optimized ) : ?>
		</div>
		<?php endif; ?>
		<?php
	}

	/**
	 * No editor template: the preview uses server rendering.
	 */
	protected function content_template() {}
}
