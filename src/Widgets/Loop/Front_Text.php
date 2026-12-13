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
		if ( 0 === strpos( get_locale(), 'en_' ) ) {
			return $text;
		}
		$translated = translate( $text, 'elementor-pro' ); // phpcs:ignore WordPress.WP.I18n
		return $translated === $text ? translate( $text, 'openbuilder' ) : $translated; // phpcs:ignore WordPress.WP.I18n
	}
}
