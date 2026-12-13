<?php
/**
 * Shared behaviour of single and archive templates.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\ThemeBuilder\Documents;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Single or archive template.
 */
abstract class Archive_Single_Base extends Theme_Page_Document {

	/**
	 * Sub type that sets a default condition when the template is created.
	 *
	 * @return string
	 */
	public static function get_sub_type() {
		return '';
	}

	/**
	 * {@inheritdoc}
	 */
	public static function get_create_url() {
		$url      = parent::get_create_url();
		$sub_type = static::get_sub_type();
		if ( $sub_type ) {
			$url = add_query_arg( self::REMOTE_CATEGORY_META_KEY, $sub_type, $url );
		}
		return $url;
	}

	/**
	 * Saves the type and, for a new template created from a sub type link,
	 * a matching default condition.
	 */
	public function save_template_type() {
		parent::save_template_type();

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read during Elementor's own create request.
		$sub_type = isset( $_REQUEST[ self::REMOTE_CATEGORY_META_KEY ] ) ? sanitize_key( wp_unslash( $_REQUEST[ self::REMOTE_CATEGORY_META_KEY ] ) ) : '';
		if ( '' === $sub_type ) {
			return;
		}

		$conditions = \OpenBuilder\ThemeBuilder\Module::instance()->get_conditions_manager();
		if ( ! $conditions->get_condition( $sub_type ) ) {
			return;
		}

		$this->update_meta( self::REMOTE_CATEGORY_META_KEY, $sub_type );
		$conditions->save_conditions(
			$this->post->ID,
			array( 'include/' . $this->get_property( 'condition_type' ) . '/' . $sub_type )
		);
	}
}
