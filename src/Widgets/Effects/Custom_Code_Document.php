<?php
/**
 * Custom code snippet document.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Effects;

use OpenBuilder\ThemeBuilder\Documents\Theme_Document;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Document type `code_snippet` for `elementor_snippet` posts, so snippets take
 * part in the theme builder's conditions index and locations like templates.
 */
class Custom_Code_Document extends Theme_Document {

	/**
	 * Options already applied in this request.
	 *
	 * @var array<string, bool>
	 */
	private static $applied = array();

	/**
	 * Properties.
	 *
	 * @return array
	 */
	public static function get_properties() {
		$properties                        = parent::get_properties();
		$properties['cpt']                 = array( Custom_Code::CPT );
		$properties['admin_tab_group']     = '';
		$properties['show_in_library']     = false;
		$properties['support_site_editor'] = false;
		return $properties;
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public static function get_title() {
		return esc_html__( 'Custom Code', 'openbuilder' );
	}

	/**
	 * Type.
	 *
	 * @return string
	 */
	public static function get_type() {
		return Custom_Code::DOCUMENT_TYPE;
	}

	/**
	 * Name.
	 *
	 * @return string
	 */
	public function get_name() {
		return Custom_Code::DOCUMENT_TYPE;
	}

	/**
	 * New snippet URL.
	 *
	 * @return string
	 */
	public static function get_create_url() {
		return add_query_arg( array( 'post_type' => Custom_Code::CPT ), admin_url( 'post-new.php' ) );
	}

	/**
	 * Prints the snippet as saved.
	 */
	public function print_content() {
		Custom_Code::print_snippet( $this->post );
	}

	/**
	 * Applies snippet options once per request.
	 *
	 * @param mixed $options Saved options.
	 */
	public static function apply_options( $options ) {
		if ( ! is_array( $options ) ) {
			return;
		}

		foreach ( $options as $option ) {
			if ( ! is_string( $option ) || ! empty( self::$applied[ $option ] ) ) {
				continue;
			}

			if ( 'ensure_jquery' === $option ) {
				wp_enqueue_script( 'jquery' );
				// Print jQuery before the snippet that needs it. WordPress prints the head
				// scripts before the snippets run, so a late enqueue would land in the footer.
				if ( 'wp_footer' === current_filter() ) {
					wp_print_footer_scripts();
				} elseif ( 'wp_head' === current_filter() && ! wp_script_is( 'jquery', 'done' ) ) {
					wp_print_scripts( 'jquery' );
				}
			}

			self::$applied[ $option ] = true;
		}
	}
}
