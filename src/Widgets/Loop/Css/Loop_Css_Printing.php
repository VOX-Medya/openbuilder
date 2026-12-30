<?php
/**
 * Inline printing of loop item CSS.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Loop\Css;

use Elementor\Core\Files\CSS\Base;
use Elementor\Icons_Manager;
use OpenBuilder\Support\Inline_Style;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Loop item CSS is printed inline once per page, in front of the first item
 * that uses the template.
 */
trait Loop_Css_Printing {

	/**
	 * Handles already printed on this page.
	 *
	 * @var array<string, bool>
	 */
	private static $printed_loop_css = array();

	/**
	 * In the editor the CSS goes to a file, so it is not repeated per item.
	 *
	 * @return bool
	 */
	protected function use_external_file() {
		if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
			return true;
		}
		return 'internal' !== get_option( 'elementor_css_print_method' );
	}

	/**
	 * Prints the template CSS, after the template's raw custom CSS (as saved
	 * pages show it).
	 *
	 * @param int $post_id Template id, 0 to leave out the custom CSS.
	 */
	public function print_all_css( $post_id ) {
		$handle = $this->get_file_handle_id();
		if ( isset( self::$printed_loop_css[ $handle ] ) ) {
			return;
		}

		$custom = '';
		if ( $post_id > 0 ) {
			$document = \Elementor\Plugin::$instance->documents->get( $post_id );
			$custom   = $document ? (string) $document->get_settings( 'custom_css' ) : '';
		}

		Inline_Style::print_css( 'openbuilder-' . $handle, esc_html( $custom ) . $this->get_content() );

		if ( \Elementor\Plugin::$instance->editor->is_edit_mode() && method_exists( \Elementor\Plugin::$instance->frontend, 'print_fonts_links' ) ) {
			$this->print_font_links();
		}

		self::$printed_loop_css[ $handle ] = true;
	}

	/**
	 * {@inheritdoc}
	 */
	public function print_css() {
		$this->print_all_css( 0 );
	}

	/**
	 * Enqueues and prints the fonts the template uses (editor only).
	 */
	private function print_font_links() {
		$frontend = \Elementor\Plugin::$instance->frontend;
		$meta     = $this->get_meta();

		if ( Base::CSS_STATUS_EMPTY !== $meta['status'] ) {
			if ( '' === $meta['status'] || $this->is_update_required() ) {
				$this->update();
				$meta = $this->get_meta();
			}
			foreach ( isset( $meta['fonts'] ) ? (array) $meta['fonts'] : array() as $font ) {
				$frontend->enqueue_font( $font );
			}
			$tabs = Icons_Manager::get_icon_manager_tabs();
			foreach ( isset( $meta['icons'] ) ? (array) $meta['icons'] : array() as $icon_font ) {
				if ( isset( $tabs[ $icon_font ] ) ) {
					$frontend->enqueue_font( $icon_font );
				}
			}
		}

		// Elementor loads the fonts itself: its Google Fonts switch, its local copies and its filters all apply.
		$queued = wp_styles()->queue;
		$frontend->print_fonts_links();
		$added = array_values( array_diff( wp_styles()->queue, $queued ) );
		if ( $added ) {
			wp_print_styles( $added ); // The template is rendered after wp_head or over AJAX.
		}
	}
}
