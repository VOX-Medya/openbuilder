<?php
/**
 * Renderer of the Classic contact buttons.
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
 * Markup of the Classic variant.
 */
class Contact_Var_5 extends Contact_Buttons_Core_Render {

	use Contact_Markup;

	/**
	 * {@inheritdoc}
	 */
	protected function build_layout_render_attribute(): void {
		$this->add_layout_render_attribute( $this->layout_classes( array( 'h', 'v', 'animations', 'custom', 'platform' ) ) );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function render_chat_button(): void {
		$platform = $this->setting( 'chat_button_platform' );
		$classes  = $this->button_classes( 'e-contact-buttons__chat-button e-contact-buttons__chat-button-shadow', false );
		if ( 'yes' === $this->setting( 'chat_button_show_dot' ) ) {
			$classes .= ' has-dot';
		}
		/* translators: 1: accessible name, 2: platform name. */
		$label = self::label( __( 'Open %1$s %2$s', 'openbuilder' ), $this->settings['chat_aria_label'], Networks::get_text_mapping( $platform ) );

		$this->link_attributes( 'formatted-cta', $this->chat_link( false ), 'chat_button', $classes, false, $label );
		?>
		<div class="e-contact-buttons__chat-button-container">
			<a <?php $this->widget->print_render_attribute_string( 'formatted-cta' ); ?>>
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
