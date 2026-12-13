<?php
/**
 * Base for templates that print in a part of the page (header, footer, section).
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\ThemeBuilder\Documents;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Section-like theme template.
 */
abstract class Theme_Section_Document extends Theme_Document {

	/**
	 * {@inheritdoc}
	 */
	public static function get_properties() {
		$properties                   = parent::get_properties();
		$properties['condition_type'] = 'general';
		return $properties;
	}

	/**
	 * {@inheritdoc}
	 */
	public static function get_preview_as_options() {
		return array_merge(
			array( '' => __( 'Select...', 'openbuilder' ) ),
			Archive::get_preview_as_options(),
			Single::get_preview_as_options()
		);
	}
}
