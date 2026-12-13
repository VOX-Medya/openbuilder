<?php
/**
 * Builds the attribute string of an atomic element.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Atomic;

use Elementor\Modules\AtomicWidgets\PropsResolver\Props_Resolver_Context;
use Elementor\Modules\AtomicWidgets\PropsResolver\Transformer_Base;
use Elementor\Utils;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * `key="value"` pairs joined by spaces. Event handlers and other risky names
 * print only for documents last saved by a user allowed to post unfiltered HTML.
 */
class Attributes_Transformer extends Transformer_Base {

	/**
	 * Whether risky names may print in the current document.
	 *
	 * @return bool
	 */
	private function trusted() {
		$trust = '\Elementor\Modules\AtomicWidgets\Utils\Custom_Attributes_Trust';
		if ( class_exists( $trust ) && method_exists( $trust, 'can_print_unfiltered_in_current_document' ) ) {
			return $trust::can_print_unfiltered_in_current_document();
		}
		return false;
	}

	/**
	 * Whether a name may print.
	 *
	 * @param mixed $name    Name.
	 * @param bool  $trusted Trusted document.
	 * @return bool
	 */
	private function allowed_name( $name, $trusted ) {
		if ( method_exists( Utils::class, 'is_allowed_custom_attribute_name' ) ) {
			return Utils::is_allowed_custom_attribute_name( $name, $trusted );
		}
		if ( ! is_string( $name ) || ! preg_match( '/^[a-zA-Z0-9_-]+$/D', $name ) ) {
			return false;
		}
		if ( $trusted ) {
			return true;
		}
		$lower = strtolower( $name );
		return 'srcdoc' !== $lower && ! preg_match( '/^on[a-z]*$/iD', $name ) && 0 !== strpos( $lower, 'x-' );
	}

	/**
	 * Cleans a value for its attribute.
	 *
	 * @param string $name  Name.
	 * @param string $value Value.
	 * @return string
	 */
	private function clean_value( $name, $value ) {
		if ( method_exists( Utils::class, 'sanitize_custom_attribute_value' ) ) {
			return Utils::sanitize_custom_attribute_value( $name, $value );
		}
		$lower = strtolower( $name );
		if ( in_array( $lower, array( 'action', 'formaction', 'href', 'src' ), true ) ) {
			return wp_kses_bad_protocol( $value, wp_allowed_protocols() );
		}
		return 'srcdoc' === $lower ? wp_kses_post( $value ) : $value;
	}

	/**
	 * {@inheritdoc}
	 *
	 * @param mixed                  $value   Resolved key/value items.
	 * @param Props_Resolver_Context $context Context.
	 */
	public function transform( $value, Props_Resolver_Context $context ) {
		if ( ! is_array( $value ) ) {
			return null;
		}

		$trusted = $this->trusted();
		$pairs   = array();
		foreach ( $value as $item ) {
			if ( ! isset( $item['key'], $item['value'] ) || ! is_string( $item['key'] ) || ! is_string( $item['value'] ) || '' === $item['value'] ) {
				continue;
			}
			// Elementor seeds data-e-type and data-id on every element. Container templates print
			// them too, but widget templates (heading, paragraph, form fields...) do not, so they
			// are kept here like the add-on does; a repeated attribute is ignored by browsers.
			if ( ! $this->allowed_name( $item['key'], $trusted ) ) {
				continue;
			}
			$decoded = html_entity_decode( $item['value'], ENT_QUOTES | ENT_HTML5, 'UTF-8' );
			$pairs[] = $item['key'] . '="' . esc_attr( $this->clean_value( $item['key'], $decoded ) ) . '"';
		}

		return implode( ' ', $pairs );
	}
}
