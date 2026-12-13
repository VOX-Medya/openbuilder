<?php
/**
 * Store notices widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Woo;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Prints store notices where the widget is placed.
 */
class Notices extends Base {

	/**
	 * Saved widget name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'woocommerce-notices';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'WooCommerce Notices', 'openbuilder' );
	}

	/**
	 * Style handles.
	 *
	 * @return string[]
	 */
	public function get_style_depends(): array {
		return array( 'widget-woocommerce-notices' );
	}

	/**
	 * Script handles.
	 *
	 * @return string[]
	 */
	public function get_script_depends(): array {
		return array( 'ob-woo-pages' );
	}

	/**
	 * Prints a sample notice in the editor, the notices on the site.
	 */
	protected function render() {
		$elementor = \Elementor\Plugin::$instance;
		if ( $elementor->editor->is_edit_mode() || $elementor->preview->is_preview_mode() ) {
			echo '<div class="e-notices-demo-notice">';
			wc_get_template(
				'notices/notice.php',
				array(
					'notices' => array(
						array(
							'notice' => esc_html__( 'This is an example of a WooCommerce notice. (You won\'t see this while previewing your site.)', 'openbuilder' ),
							'data'   => array(),
						),
					),
				)
			);
			echo '</div>';
			return;
		}
		?>
		<style>
			.woocommerce-notices-wrapper,
			.woocommerce-message,
			.woocommerce-error,
			.woocommerce-info {
				display: none;
			}
		</style>
		<div class="e-woocommerce-notices-wrapper e-woocommerce-notices-wrapper-loading">
			<?php woocommerce_output_all_notices(); ?>
		</div>
		<?php
	}
}
