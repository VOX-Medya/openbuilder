<?php
/**
 * Visible front end text of the loop widgets.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Loop;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Translates loop widget button labels and screen reader text using
 * OpenBuilder's text domain.
 */
final class Front_Text {

	/**
	 * Translated text.
	 *
	 * @param string $text English text.
	 * @return string
	 */
	public static function get( $text ) {
		return \OpenBuilder\Support\I18n::front_text( $text );
	}
}
