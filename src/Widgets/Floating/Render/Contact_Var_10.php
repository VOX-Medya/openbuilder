<?php
/**
 * Renderer of the Interactive contact buttons.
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
 * Markup of the Interactive variant.
 */
class Contact_Var_10 extends Contact_Buttons_Core_Render {

	use Contact_Markup;

	/**
	 * {@inheritdoc}
	 */
	protected function build_layout_render_attribute(): void {
		$this->add_layout_render_attribute( $this->layout_classes( array( 'h', 'v', 'custom' ) ) );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function render_contact_section(): void {
		$classes = 'e-contact-buttons__contact-icon-link e-contact-buttons__contact-box-shadow';
		if ( ! empty( $this->settings['style_contact_button_size'] ) ) {
			$classes .= ' has-size-' . $this->settings['style_contact_button_size'];
		}
		if ( ! empty( $this->settings['style_contact_corners'] ) ) {
			$classes .= ' has-corners-' . $this->settings['style_contact_corners'];
		}
		?>
		<div class="e-contact-buttons__links-container">
			<div class="e-contact-buttons__contact-links">
				<?php foreach ( $this->setting( 'contact_repeater', array() ) as $key => $row ) : ?>
					<?php
					$this->link_attributes( 'icon-link-' . $key, $this->row_link( $row ), 'contact_icon', $classes, true );
					$title = isset( $row['contact_title'] ) ? $row['contact_title'] : '';
					?>

					<a <?php $this->widget->print_render_attribute_string( 'icon-link-' . $key ); ?>>
						<?php if ( ! empty( $title ) ) : ?>
							<span class="e-contact-buttons__contact-title"><?php echo esc_html( $title ); ?></span>
						<?php endif; ?>
						<span class="e-contact-buttons__contact-icon-container">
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
		$this->widget->add_render_attribute( 'content', array( 'class' => 'e-contact-buttons__content' ) );
		?>
		<div <?php $this->widget->print_render_attribute_string( 'layout' ); ?>>
			<?php $this->render_contact_section(); ?>
		</div>
		<?php
	}
}
