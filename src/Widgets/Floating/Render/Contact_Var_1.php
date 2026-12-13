<?php
/**
 * Renderer of the Multi Chat contact buttons.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Floating\Render;

use Elementor\Modules\FloatingButtons\Classes\Render\Contact_Buttons_Core_Render;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Markup of the Multi Chat variant.
 */
class Contact_Var_1 extends Contact_Buttons_Core_Render {

	use Contact_Markup;

	/**
	 * {@inheritdoc}
	 */
	protected function render_chat_button_icon(): void {
		$this->custom_icon();
	}

	/**
	 * {@inheritdoc}
	 */
	protected function render_message_bubble(): void {
		$this->widget->add_render_attribute( 'message-bubble', array( 'class' => 'e-contact-buttons__message-bubble' ) );
		?>
		<div <?php $this->widget->print_render_attribute_string( 'message-bubble' ); ?>>
			<?php
				$this->render_message_bubble_container();
			?>
		</div>
		<?php
	}

	/**
	 * {@inheritdoc}
	 */
	public function render(): void {
		$this->build_layout_render_attribute();
		$this->add_content_wrapper_render_attribute();

		$classes  = 'e-contact-buttons__content';
		$duration = $this->settings['style_chat_box_animation_duration'];
		if ( ! empty( $duration ) ) {
			$classes .= ' has-animation-duration-' . $duration;
		}
		$this->widget->add_render_attribute( 'content', array( 'class' => $classes ) );
		?>
		<div <?php $this->widget->print_render_attribute_string( 'layout' ); ?>>
			<div <?php $this->widget->print_render_attribute_string( 'content-wrapper' ); ?>>
				<div <?php $this->widget->print_render_attribute_string( 'content' ); ?>>
					<?php
					$this->render_top_bar();
					$this->render_message_bubble();
					$this->render_contact_section();
					?>
				</div>
			</div>
			<?php
			$this->render_chat_button();
			?>
		</div>
		<?php
	}
}
