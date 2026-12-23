<?php
/**
 * Renderer of the Quick Access Bar contact buttons.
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
 * Markup of the Quick Access Bar variant.
 */
class Contact_Var_6 extends Contact_Buttons_Core_Render {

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
	protected function render_contact_links(): void {
		$size    = $this->setting( 'style_contact_button_size', 'small' );
		$hover   = $this->settings['style_contact_button_hover_animation'];
		$corners = $this->settings['style_contact_button_bar_corners'];
		$wrapper = 'e-contact-buttons__contact-links';
		if ( ! empty( $corners ) ) {
			$wrapper .= ' has-corners-' . $corners;
		}
		$this->widget->add_render_attribute( 'contact-links', array( 'class' => $wrapper ) );
		?>
			<div <?php $this->widget->print_render_attribute_string( 'contact-links' ); ?>>
				<?php foreach ( $this->setting( 'contact_repeater', array() ) as $key => $row ) : ?>
					<?php
					$classes = 'e-contact-buttons__contact-icon-link has-size-' . $size;
					if ( ! empty( $hover ) ) {
						$classes .= ' elementor-animation-' . $hover;
					}
					/* translators: 1: accessible name, 2: platform name. */
					$label = self::label( __( 'Access %1$s %2$s', 'openbuilder' ), $this->settings['contact_aria_label'], Networks::get_text_mapping( $row['contact_icon_platform'] ) );
					$this->link_attributes( 'icon-link-' . $key, $this->row_link( $row, false ), 'contact_icon', $classes, false, $label );
					?>

					<a <?php $this->widget->print_render_attribute_string( 'icon-link-' . $key ); ?>>
						<?php $this->platform_icon( $row['contact_icon_platform'] ); ?>
					</a>
				<?php endforeach; ?>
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
				$this->render_contact_links();
			?>
		</div>
		<?php
	}
}
