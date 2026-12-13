<?php
/**
 * Link in bio renderer with the icons under the call to action links.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Floating\Render;

use Elementor\Modules\LinkInBio\Classes\Render\Render_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Identity image, bio, links, then icons.
 */
class Icons_Below_Cta extends Render_Base {

	/**
	 * {@inheritdoc}
	 */
	public function render(): void {
		$this->build_layout_render_attribute();
		?>
		<div <?php $this->widget->print_render_attribute_string( 'layout' ); ?>>
			<div class="e-link-in-bio__content">
				<?php
				$this->render_identity_image();
				$this->render_bio();
				$this->render_ctas();
				$this->render_icons();
				?>
			</div>
			<div class="e-link-in-bio__bg">
				<div class="e-link-in-bio__bg-overlay"></div>
			</div>
		</div>
		<?php
	}
}
