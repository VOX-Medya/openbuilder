<?php
/**
 * The page header shared by every OpenBuilder admin screen.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Admin;

use OpenBuilder\Support\Icons;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Logo mark, title, short description and the page actions, in one slim bar.
 */
final class Page_Header {

	/**
	 * Markup of the header.
	 *
	 * @param array $args {
	 *     Header content.
	 *
	 *     @type string  $title       Page title.
	 *     @type string  $description One sentence on what the screen is for.
	 *     @type array[] $actions     Each: label, url (a link) or none (a button), primary (bool), icon, attrs (name => value).
	 * }
	 * @return string
	 */
	public static function get( array $args ) {
		$args = array_merge(
			array(
				'title'       => '',
				'description' => '',
				'actions'     => array(),
			),
			$args
		);

		$html  = '<header class="ob-header">';
		$html .= '<span class="ob-header__mark">' . Icons::get( 'logo', '', 22 ) . '</span>';
		$html .= '<div class="ob-header__text"><h1 class="ob-header__title">' . esc_html( $args['title'] ) . '</h1>';
		if ( '' !== $args['description'] ) {
			$html .= '<p class="ob-header__desc">' . esc_html( $args['description'] ) . '</p>';
		}
		$html .= '</div>';
		if ( $args['actions'] ) {
			$html .= '<div class="ob-header__actions">';
			foreach ( $args['actions'] as $action ) {
				$html .= self::action( $action );
			}
			$html .= '</div>';
		}
		return $html . '</header>';
	}

	/**
	 * Prints the header.
	 *
	 * @param array $args See get().
	 */
	public static function render( array $args ) {
		echo self::get( $args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in get().
	}

	/**
	 * One action button or link.
	 *
	 * @param array $action Action, see get().
	 * @return string
	 */
	private static function action( array $action ) {
		$class = 'ob-button ' . ( ! empty( $action['primary'] ) ? 'ob-button--primary' : 'ob-button--ghost' );
		$attrs = '';
		foreach ( isset( $action['attrs'] ) ? (array) $action['attrs'] : array() as $name => $value ) {
			$attrs .= ' ' . sanitize_key( $name ) . '="' . esc_attr( $value ) . '"';
		}
		$inner = ( ! empty( $action['icon'] ) ? Icons::get( $action['icon'], '', 16 ) : '' ) . esc_html( $action['label'] );
		if ( ! empty( $action['url'] ) ) {
			return '<a class="' . esc_attr( $class ) . '" href="' . esc_url( $action['url'] ) . '"' . $attrs . '>' . $inner . '</a>';
		}
		$type = isset( $action['attrs']['type'] ) ? '' : ' type="button"';
		return '<button class="' . esc_attr( $class ) . '"' . $type . $attrs . '>' . $inner . '</button>';
	}
}
