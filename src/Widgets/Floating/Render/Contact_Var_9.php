<?php
/**
 * Renderer of the Animated Classic contact buttons.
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
 * Markup of the Animated Classic variant.
 */
class Contact_Var_9 extends Contact_Buttons_Core_Render {

	use Contact_Markup;

	/**
	 * {@inheritdoc}
	 */
	protected function render_chat_button(): void {
		$classes = 'e-contact-buttons__chat-button e-contact-buttons__chat-button-drop-shadow';
		if ( ! empty( $this->settings['style_chat_button_size'] ) ) {
			$classes .= ' has-size-' . $this->settings['style_chat_button_size'];
		}

		$this->link_attributes( 'formatted-cta', $this->chat_link(), 'chat_button', $classes, false );
		?>
		<div class="e-contact-buttons__chat-button-container">
			<a <?php $this->widget->print_render_attribute_string( 'formatted-cta' ); ?>>
				<span class="e-contact-buttons__chat-button-icon-container"><?php
					$this->render_chat_button_icon();
				?></span>
				<span class="e-contact-buttons__chat-button-text"><?php echo esc_html( $this->settings['chat_button_display_text'] ); ?></span>
			</a>
		</div>
		<?php
	}

	/**
	 * {@inheritdoc}
	 */
	protected function build_layout_render_attribute(): void {
		$this->add_layout_render_attribute( $this->layout_classes( array( 'h', 'v', 'animations', 'custom', 'platform' ) ) );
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
