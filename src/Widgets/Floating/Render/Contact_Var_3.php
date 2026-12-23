<?php
/**
 * Renderer of the Info Button Box contact buttons.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Floating\Render;

use Elementor\Modules\FloatingButtons\Classes\Render\Contact_Buttons_Core_Render;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Markup of the Info Button Box variant.
 */
class Contact_Var_3 extends Contact_Buttons_Core_Render {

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
	protected function render_chat_button(): void {
		$this->widget->add_render_attribute(
			'button-',
			array(
				'class'         => $this->button_classes( 'e-contact-buttons__chat-button e-contact-buttons__chat-button-shadow' ),
				'aria-controls' => 'e-contact-buttons__content-wrapper',
				'type'          => 'button',
				/* translators: %1$s: accessible name. */
				'aria-label'    => self::label( __( 'Toggle %1$s', 'openbuilder' ), $this->settings['chat_aria_label'] ),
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
		</div>
		<?php
	}

	/**
	 * {@inheritdoc}
	 */
	protected function render_top_bar(): void {
		$title = $this->setting( 'top_bar_title' );

		$this->widget->add_render_attribute(
			'close-button',
			array(
				'class'         => 'e-contact-buttons__close-button',
				'aria-controls' => 'e-contact-buttons__content-wrapper',
				/* translators: %1$s: accessible name. */
				'aria-label'    => self::label( __( 'Close %1$s', 'openbuilder' ), $this->settings['chat_aria_label'] ),
				'type'          => 'button',
			)
		);
		?>
		<div class="e-contact-buttons__top-bar">
			<button <?php $this->widget->print_render_attribute_string( 'close-button' ); ?>>
				<i class="eicon-close"></i>
			</button>
			<div class="e-contact-buttons__top-bar-details">
				<?php if ( ! empty( $title ) ) : ?>
					<p class="e-contact-buttons__top-bar-title"><?php echo esc_html( $title ); ?></p>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * {@inheritdoc}
	 */
	protected function render_contact_section(): void {
		$classes = 'e-contact-buttons__contact-icon-link';
		if ( ! empty( $this->settings['style_info_links_icon_position'] ) ) {
			$classes .= ' has-icon-position-' . $this->settings['style_info_links_icon_position'];
		}
		if ( 'yes' === $this->settings['style_info_links_dividers'] ) {
			$classes .= ' has-dividers';
		}
		if ( ! empty( $this->settings['style_info_links_hover_animation'] ) ) {
			$classes .= ' elementor-animation-' . $this->settings['style_info_links_hover_animation'];
		}
		?>
		<div class="e-contact-buttons__links">
			<?php foreach ( $this->setting( 'contact_repeater', array() ) as $key => $row ) : ?>
				<?php
				$this->link_attributes( 'icon-link-' . $key, $this->row_link( $row ), 'contact_icon', $classes, true );
				$tooltip = isset( $row['contact_tooltip'] ) ? $row['contact_tooltip'] : '';
				?>

				<a <?php $this->widget->print_render_attribute_string( 'icon-link-' . $key ); ?>>
					<span class="e-contact-buttons__contact-icon-container">
						<?php $this->platform_icon( $row['contact_icon_platform'] ); ?>
					</span>
					<?php if ( ! empty( $tooltip ) ) : ?>
						<span class="e-contact-buttons__contact-tooltip"><?php echo esc_html( $tooltip ); ?></span>
					<?php endif; ?>
				</a>
			<?php endforeach; ?>
		</div>
		<?php
	}

	/**
	 * Prints the call to action link under the info links.
	 */
	protected function render_send_button_section(): void {
		$text    = $this->settings['send_button_text'];
		$classes = 'e-contact-buttons__cta-button';
		if ( ! empty( $this->settings['style_send_hover_animation'] ) ) {
			$classes .= ' elementor-animation-' . $this->settings['style_send_hover_animation'];
		}

		$this->widget->add_render_attribute(
			'send-button',
			array(
				'aria-label' => esc_attr( $text ),
				'class'      => $classes,
				'href'       => esc_url( $this->settings['send_button_url']['url'] ),
				'rel'        => 'noopener noreferrer',
				'target'     => '_blank',
			)
		);
		?>
		<a <?php $this->widget->print_render_attribute_string( 'send-button' ); ?>>
		<?php echo esc_html( $text ); ?>
		</a>
		<?php
	}

	/**
	 * {@inheritdoc}
	 */
	protected function build_layout_render_attribute(): void {
		$this->widget->add_render_attribute(
			'layout',
			array(
				'class' => $this->layout_classes( array( 'h', 'v', 'corners', 'animations', 'custom' ) ),
				'id'    => $this->settings['advanced_custom_css_id'],
			)
		);
	}

	/**
	 * {@inheritdoc}
	 */
	public function render(): void {
		$this->build_layout_render_attribute();
		$this->add_content_wrapper_render_attribute();
		$this->widget->add_render_attribute( 'content', array( 'class' => 'e-contact-buttons__content' ) );
		?>
		<div <?php $this->widget->print_render_attribute_string( 'layout' ); ?>>
			<div <?php $this->widget->print_render_attribute_string( 'content-wrapper' ); ?>>
				<div <?php $this->widget->print_render_attribute_string( 'content' ); ?>>
					<?php
					$this->render_top_bar();
					?>
					<div class="e-contact-buttons__links-container">
						<?php
						$this->render_contact_section();
						$this->render_send_button_section();
						?>
					</div>
				</div>
			</div>
			<?php
				$this->render_chat_button();
			?>
		</div>
		<?php
	}
}
