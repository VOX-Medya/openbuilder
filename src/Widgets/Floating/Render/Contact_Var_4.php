<?php
/**
 * Renderer of the Vertical Links contact buttons.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Floating\Render;

use Elementor\Modules\FloatingButtons\Classes\Render\Contact_Buttons_Core_Render;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Markup of the Vertical Links variant.
 */
class Contact_Var_4 extends Contact_Buttons_Core_Render {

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
	protected function build_layout_render_attribute(): void {
		$this->add_layout_render_attribute( $this->layout_classes( array( 'animations', 'h', 'v', 'custom' ) ) );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function render_close_button(): void {
		$classes = 'e-contact-buttons__close-button e-contact-buttons__chat-button-shadow';
		if ( ! empty( $this->settings['style_chat_button_size'] ) ) {
			$classes .= ' has-size-' . $this->settings['style_chat_button_size'];
		}
		$this->widget->add_render_attribute(
			'close-button',
			array(
				'class'         => $classes,
				'aria-controls' => 'e-contact-buttons__content-wrapper',
				/* translators: %1$s: accessible name. */
				'aria-label'    => self::label( __( 'Close %1$s', 'openbuilder' ), $this->settings['chat_aria_label'] ),
				'type'          => 'button',
				'aria-expanded' => 'false',
			)
		);
		?>
			<button <?php $this->widget->print_render_attribute_string( 'close-button' ); ?>>
				<i class="eicon-close"></i>
			</button>
		<?php
	}


	/**
	 * {@inheritdoc}
	 */
	protected function render_chat_button(): void {
		$this->widget->add_render_attribute(
			'button-',
			array(
				'class'         => $this->button_classes( 'e-contact-buttons__chat-button e-contact-buttons__chat-button-shadow' ),
				'aria-controls' => 'e-contact-buttons__content-wrapper',
				/* translators: %1$s: accessible name. */
				'aria-label'    => self::label( __( 'Expand %1$s', 'openbuilder' ), $this->settings['chat_aria_label'] ),
				'type'          => 'button',
				'aria-expanded' => 'true',
			)
		);
		?>
		<div class="e-contact-buttons__chat-button-container">
			<button <?php $this->widget->print_render_attribute_string( 'button-' ); ?>>
				<?php
					$this->render_chat_button_icon();
				?>
			</button>
			<?php
				$this->render_close_button();
			?>
		</div>
		<?php
	}


	/**
	 * {@inheritdoc}
	 */
	protected function render_contact_section(): void {
		$classes = 'e-contact-buttons__contact-icon-link has-size-' . $this->settings['style_chat_button_size'];
		?>
		<div class="e-contact-buttons__contact">
		<div class="e-contact-buttons__contact-links">
				<?php foreach ( $this->setting( 'contact_repeater', array() ) as $key => $row ) : ?>
					<?php
					$this->link_attributes( 'icon-link-' . $key, $this->row_link( $row ), 'contact_icon', $classes, true );
					$tooltip = isset( $row['contact_tooltip'] ) ? $row['contact_tooltip'] : '';
					?>

					<a <?php $this->widget->print_render_attribute_string( 'icon-link-' . $key ); ?>>
						<?php if ( ! empty( $tooltip ) ) : ?>
							<span class="e-contact-buttons__contact-tooltip e-contact-buttons__contact-box-shadow"><?php echo esc_html( $tooltip ); ?></span>
						<?php endif; ?>
						<span class="e-contact-buttons__contact-icon-container e-contact-buttons__contact-box-shadow">
							<?php $this->platform_icon( $row['contact_icon_platform'] ); ?>
						</span>
					</a>
				<?php endforeach; ?>
			</div>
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
