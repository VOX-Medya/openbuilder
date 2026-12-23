<?php
/**
 * Renderer of the Resource Box contact buttons.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Floating\Render;

use Elementor\Modules\FloatingButtons\Classes\Render\Contact_Buttons_Core_Render;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Markup of the Resource Box variant.
 */
class Contact_Var_8 extends Contact_Buttons_Core_Render {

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
				'aria-label'    => self::label( __( 'Open %1$s', 'openbuilder' ), $this->settings['chat_aria_label'] ),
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
	protected function build_layout_render_attribute(): void {
		$this->add_layout_render_attribute( $this->layout_classes( array( 'corners', 'h', 'v', 'animations', 'custom' ) ) );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function render_top_bar(): void {
		$title    = $this->setting( 'top_bar_title' );
		$subtitle = $this->setting( 'top_bar_subtitle' );
		?>
		<div class="e-contact-buttons__top-bar">
			<div class="e-contact-buttons__top-bar-details">
				<?php if ( ! empty( $title ) ) : ?>
					<p class="e-contact-buttons__top-bar-title"><?php echo esc_html( $title ); ?></p>
				<?php endif; ?>
				<?php if ( ! empty( $subtitle ) ) : ?>
					<p class="e-contact-buttons__top-bar-subtitle"><?php echo esc_html( $subtitle ); ?></p>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * {@inheritdoc}
	 */
	protected function render_contact_section(): void {
		$size   = $this->settings['style_resource_links_button_size'];
		$hover  = $this->settings['style_resource_links_hover_animation'];
		$colors = $this->settings['style_resource_links_color_select'];
		?>
		<div class="e-contact-buttons__links-container">
			<div class="e-contact-buttons__contact-links">
				<?php foreach ( $this->setting( 'contact_repeater', array() ) as $key => $row ) : ?>
					<?php
					$classes = 'e-contact-buttons__contact-icon-link';
					$name    = \Elementor\Core\Base\Providers\Social_Network_Provider::get_name_mapping( $row['contact_icon_platform'] );
					if ( ! empty( $size ) ) {
						$classes .= ' has-size-' . $size;
					}
					if ( ! empty( $name ) ) {
						$classes .= ' has-platform-' . $name;
					}
					if ( ! empty( $colors ) ) {
						$classes .= ' has-colors-type-' . $colors;
					}
					if ( ! empty( $hover ) ) {
						$classes .= ' elementor-animation-' . $hover;
					}
					$this->link_attributes( 'icon-link-' . $key, $this->row_link( $row ), 'contact_icon', $classes, true );
					$title       = isset( $row['contact_title'] ) ? $row['contact_title'] : '';
					$description = isset( $row['contact_description'] ) ? $row['contact_description'] : '';
					?>

					<a <?php $this->widget->print_render_attribute_string( 'icon-link-' . $key ); ?>>
						<span class="e-contact-buttons__contact-icon-container">
							<?php $this->platform_icon( $row['contact_icon_platform'] ); ?>
						</span>
						<?php if ( ! empty( $title ) ) : ?>
							<span class="e-contact-buttons__contact-title"><?php echo esc_html( $title ); ?></span>
						<?php endif; ?>
						<?php if ( ! empty( $description ) ) : ?>
							<span class="e-contact-buttons__contact-description"><?php echo esc_html( $description ); ?></span>
						<?php endif; ?>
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
		$this->widget->add_render_attribute( 'content', array( 'class' => 'e-contact-buttons__content' ) );
		?>
		<div <?php $this->widget->print_render_attribute_string( 'layout' ); ?>>
			<div <?php $this->widget->print_render_attribute_string( 'content-wrapper' ); ?>>
				<div <?php $this->widget->print_render_attribute_string( 'content' ); ?>>
					<?php
					$this->render_top_bar();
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
