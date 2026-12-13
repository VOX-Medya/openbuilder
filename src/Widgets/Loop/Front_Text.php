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
 * Text that saved pages already show in the site language (button labels,
 * screen reader text). Sites that switch often keep the previous add-on's
 * language pack, so its translation is used when there is one.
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
