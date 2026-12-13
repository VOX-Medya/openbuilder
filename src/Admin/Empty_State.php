<?php
/**
 * The empty state shared by every OpenBuilder list screen.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Admin;

use OpenBuilder\Support\Icons;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Icon, title, one sentence on what the screen is for and a primary button.
 */
final class Empty_State {

	/**
	 * Markup of an empty state.
	 *
	 * @param array $args {
	 *     Content.
	 *
	 *     @type string $icon   Icon alias.
	 *     @type string $title  Heading.
	 *     @type string $text   One sentence.
	 *     @type string $label  Button label (no button when empty).
	 *     @type string $url    Button link; a button with data-run-scan when empty and $scan is true.
	 *     @type array  $attrs  Extra attributes of the button.
	 * }
	 * @return string
	 */
	public static function get( array $args ) {
		$args = array_merge(
			array(
				'icon'  => 'info',
				'title' => '',
				'text'  => '',
				'label' => '',
				'url'   => '',
				'attrs' => array(),
			),
			$args
		);

		$html  = '<div class="ob-empty-state"><span class="ob-empty-state__icon">' . Icons::get( $args['icon'], '', 28 ) . '</span>';
		$html .= '<h2 class="ob-empty-state__title">' . esc_html( $args['title'] ) . '</h2>';
		if ( '' !== $args['text'] ) {
			$html .= '<p class="ob-empty-state__text">' . esc_html( $args['text'] ) . '</p>';
		}
		if ( '' !== $args['label'] ) {
			$attrs = '';
			foreach ( (array) $args['attrs'] as $name => $value ) {
				$attrs .= ' ' . sanitize_key( $name ) . '="' . esc_attr( $value ) . '"';
			}
			if ( '' !== $args['url'] ) {
				$html .= '<a class="ob-button ob-button--primary" href="' . esc_url( $args['url'] ) . '"' . $attrs . '>' . esc_html( $args['label'] ) . '</a>';
			} else {
				$html .= '<button type="button" class="ob-button ob-button--primary"' . $attrs . '>' . esc_html( $args['label'] ) . '</button>';
			}
		}
		return $html . '</div>';
	}

	/**
	 * Prints an empty state.
	 *
	 * @param array $args See get().
	 */
	public static function render( array $args ) {
		echo self::get( $args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in get().
	}
}
