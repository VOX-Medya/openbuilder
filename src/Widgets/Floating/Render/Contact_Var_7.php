<?php
/**
 * Renderer of the Mobile Bar contact buttons.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Floating\Render;

use Elementor\Core\Base\Providers\Social_Network_Provider as Networks;
use Elementor\Modules\FloatingButtons\Classes\Render\Contact_Buttons_Core_Render;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Markup of the Mobile Bar variant.
 */
class Contact_Var_7 extends Contact_Buttons_Core_Render {

	use Contact_Markup;

	/**
	 * {@inheritdoc}
	 */
	protected function build_layout_render_attribute(): void {
		$this->add_layout_render_attribute( $this->layout_classes( array( 'h', 'v', 'mobile', 'custom', 'platform' ) ) );
	}

	/**
	 * Contact detail shown as the button text when no custom text is set.
	 *
	 * @return string
	 */
	protected function platform_text() {
		switch ( $this->settings['chat_button_platform'] ) {
			case Networks::EMAIL:
				return (string) $this->settings['chat_button_mail'];
			case Networks::MESSENGER:
			case Networks::SKYPE:
				return (string) $this->settings['chat_button_username'];
			case Networks::SMS:
			case Networks::WHATSAPP:
			case Networks::VIBER:
			case Networks::TELEPHONE:
				return (string) $this->settings['chat_button_number'];
			case Networks::WAZE:
				return (string) $this->settings['chat_button_waze']['url'];
			case Networks::URL:
				return (string) $this->settings['chat_button_url']['url'];
		}
		return '';
	}

	/**
	 * {@inheritdoc}
	 */
	protected function render_chat_button(): void {
		$custom = 'cta' === $this->settings['chat_button_display_text_select'];
		$text   = $custom ? $this->settings['chat_button_display_text'] : $this->platform_text();
		/* translators: 1: accessible name, 2: platform name. */
		$label   = $custom ? $this->settings['chat_button_display_text'] : self::label( __( 'Open %1$s %2$s', 'openbuilder' ), $this->settings['chat_aria_label'], Networks::get_text_mapping( $this->setting( 'chat_button_platform' ) ) );
		$classes = 'e-contact-buttons__chat-button';
		if ( ! empty( $this->settings['style_button_color_hover_animation'] ) ) {
			$classes .= ' elementor-animation-' . $this->settings['style_button_color_hover_animation'];
		}

		$this->link_attributes( 'formatted-cta', $this->chat_link(), 'chat_button', $classes, false, $label );
		?>
		<div class="e-contact-buttons__chat-button-container">
			<a <?php $this->widget->print_render_attribute_string( 'formatted-cta' ); ?>>
				<?php if ( ! empty( $text ) ) : ?>
					<span class="e-contact-buttons__chat-button-text">
						<?php echo esc_html( $text ); ?>
					</span>
				<?php endif; ?>
				<?php
					$this->render_chat_button_icon();
				?>
			</a>
		</div>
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
				$this->render_chat_button();
			?>
		</div>
		<?php
	}
}
