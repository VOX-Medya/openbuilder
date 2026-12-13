<?php
/**
 * Registers widget controls from declarative spec files.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Creative;

use Elementor\Controls_Stack;
use Elementor\Repeater;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Each widget of this family describes its controls in a file under
 * `controls/`, one entry per registration step:
 *
 *  - array( 'section', id, args ) / array( 'end_section' )
 *  - array( 'tabs', id ) / array( 'tab', id, args ) / array( 'end_tab' ) / array( 'end_tabs' )
 *  - array( 'popover_start' ) / array( 'popover_end' )
 *  - array( 'control' | 'responsive', id, args [, options] )
 *  - array( 'group', type, args [, options] )
 *  - array( 'update' | 'update_responsive', id, args [, options] )
 *  - array( 'remove' | 'remove_responsive', id )
 *  - array( 'injection_start', position ) / array( 'injection_end' )
 *
 * Repeater fields are given as `'fields' => array( '__ops' => array( ...entries ) )`.
 */
final class Controls {

	/**
	 * Control types whose string defaults are visible text.
	 *
	 * @var string[]
	 */
	const TEXT_TYPES = array( 'text', 'textarea', 'wysiwyg' );

	/**
	 * Loaded spec files.
	 *
	 * @var array<string, array>
	 */
	private static $specs = array();

	/**
	 * Spec entries of a widget.
	 *
	 * @param string $name Spec file name without extension.
	 * @return array
	 */
	public static function spec( $name ) {
		if ( ! isset( self::$specs[ $name ] ) ) {
			$file                 = __DIR__ . '/controls/' . $name . '.php';
			self::$specs[ $name ] = is_readable( $file ) ? (array) include $file : array();
		}
		return self::$specs[ $name ];
	}

	/**
	 * Registers the controls of a spec on a stack.
	 *
	 * @param Controls_Stack $stack Widget or repeater.
	 * @param array          $spec  Spec entries.
	 */
	public static function apply( $stack, array $spec ) {
		foreach ( $spec as $entry ) {
			$step    = $entry[0];
			$id      = isset( $entry[1] ) ? $entry[1] : null;
			$args    = isset( $entry[2] ) ? $entry[2] : array();
			$options = isset( $entry[3] ) ? $entry[3] : array();

			switch ( $step ) {
				case 'section':
					$stack->start_controls_section( $id, $args );
					break;
				case 'end_section':
					$stack->end_controls_section();
					break;
				case 'tabs':
					$stack->start_controls_tabs( $id, $args );
					break;
				case 'tab':
					$stack->start_controls_tab( $id, $args );
					break;
				case 'end_tab':
					$stack->end_controls_tab();
					break;
				case 'end_tabs':
					$stack->end_controls_tabs();
					break;
				case 'injection_start':
					$stack->start_injection( $id );
					break;
				case 'injection_end':
					$stack->end_injection();
					break;
				case 'popover_start':
					$stack->start_popover();
					break;
				case 'popover_end':
					$stack->end_popover();
					break;
				case 'control':
					$stack->add_control( $id, self::prepare( $args ), $options );
					break;
				case 'responsive':
					$stack->add_responsive_control( $id, self::prepare( $args ), $options );
					break;
				case 'group':
					$stack->add_group_control( $id, $args, $options );
					break;
				case 'update':
					$stack->update_control( $id, $args, $options );
					break;
				case 'update_responsive':
					$stack->update_responsive_control( $id, $args, $options );
					break;
				case 'remove':
					$stack->remove_control( $id );
					break;
				case 'remove_responsive':
					$stack->remove_responsive_control( $id );
					break;
			}
		}
	}

	/**
	 * Builds repeater fields and localizes visible default text.
	 *
	 * @param array $args Control arguments.
	 * @return array
	 */
	private static function prepare( array $args ) {
		$type = isset( $args['type'] ) ? $args['type'] : '';

		if ( isset( $args['fields']['__ops'] ) ) {
			$repeater = new Repeater();
			self::apply( $repeater, $args['fields']['__ops'] );
			$args['fields'] = $repeater->get_controls();

			if ( ! empty( $args['default'] ) && is_array( $args['default'] ) ) {
				foreach ( $args['default'] as $i => $row ) {
					foreach ( (array) $row as $key => $value ) {
						if ( is_string( $value ) && isset( $args['fields'][ $key ]['type'] ) && in_array( $args['fields'][ $key ]['type'], self::TEXT_TYPES, true ) ) {
							$args['default'][ $i ][ $key ] = self::default_text( $value );
						}
					}
				}
			}
		} elseif ( isset( $args['default'] ) && is_string( $args['default'] ) && in_array( $type, self::TEXT_TYPES, true ) ) {
			$args['default'] = self::default_text( $args['default'] );
		}

		return $args;
	}

	/**
	 * Default content text. Sites that switch from the premium add-on often
	 * still have its language pack installed; reading the same strings from
	 * it keeps translated default content unchanged.
	 *
	 * @param string $text English text.
	 * @return string
	 */
	public static function default_text( $text ) {
		if ( '' === $text || 0 === strpos( get_locale(), 'en_' ) ) {
			return $text;
		}
		return translate( $text, 'elementor-pro' ); // phpcs:ignore WordPress.WP.I18n
	}
}
