<?php
/**
 * Inline printing of loop item CSS.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Loop\Css;

use Elementor\Core\Files\CSS\Base;
use Elementor\Icons_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Loop item CSS is printed in a `<style id="loop-{id}">` tag once per page,
 * in front of the first item that uses the template.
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

		echo '<style id="' . esc_attr( $handle ) . '">' . esc_html( $custom ) . $this->get_content() . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Generated CSS.

		if ( \Elementor\Plugin::$instance->editor->is_edit_mode() && method_exists( \Elementor\Plugin::$instance->frontend, 'get_list_of_google_fonts_by_type' ) ) {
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

		$fonts = $frontend->get_list_of_google_fonts_by_type();
		if ( ! empty( $fonts['google'] ) ) {
			// phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedStylesheet -- Printed with a template that is rendered after wp_head or over AJAX.
			echo '<link rel="stylesheet" id="fonts-' . esc_attr( $this->get_file_handle_id() ) . '" href="' . esc_attr( $frontend->get_stable_google_fonts_url( $fonts['google'] ) ) . '" />';
		}
		if ( ! empty( $fonts['early'] ) && method_exists( $frontend, 'get_early_access_google_font_urls' ) ) {
			foreach ( $frontend->get_early_access_google_font_urls( $fonts['early'] ) as $url ) {
				// phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedStylesheet -- Same.
				echo '<link rel="stylesheet" type="text/css" href="' . esc_attr( $url ) . '">';
			}
		}
	}
}
