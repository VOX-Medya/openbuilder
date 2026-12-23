<?php
/**
 * Control registration from spec files for the extras widgets.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Extras;

use OpenBuilder\Widgets\Creative\Controls;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Replays the widget's spec file (see Creative\Controls for the format).
 * An array( 'parent' ) entry marks where the parent class registers its own
 * controls, for widgets built on Elementor's image or button widgets.
 */
trait Spec_Trait {

	/**
	 * Loaded spec files.
	 *
	 * @var array<string, array>
	 */
	private static $ob_specs = array();

	/**
	 * Spec file that holds this widget's controls.
	 *
	 * @return string
	 */
	protected function get_spec_name() {
		return $this->get_name();
	}

	/**
	 * Lets a widget adjust its spec before registration.
	 *
	 * @param array $spec Spec entries.
	 * @return array
	 */
	protected function filter_spec( array $spec ) {
		return $spec;
	}

	/**
	 * Folder of the spec files.
	 *
	 * @return string
	 */
	protected function spec_dir() {
		return __DIR__ . '/controls/';
	}

	/**
	 * Entries of a spec file.
	 *
	 * @param string $name File name without extension.
	 * @return array
	 */
	protected function load_spec( $name ) {
		$file = $this->spec_dir() . $name . '.php';
		if ( ! isset( self::$ob_specs[ $file ] ) ) {
			self::$ob_specs[ $file ] = is_readable( $file ) ? (array) include $file : array();
		}
		return self::$ob_specs[ $file ];
	}

	/**
	 * Spec entries of this widget.
	 *
	 * @return array
	 */
	protected function get_spec() {
		return $this->filter_spec( $this->load_spec( $this->get_spec_name() ) );
	}

	/**
	 * Replays spec entries. Two entries call code instead of adding controls:
	 * array( 'parent' ) runs the parent widget's register_controls(), and
	 * array( 'call', method, args ) runs one of Elementor's control helpers
	 * (the parent's version when the method is the one being replayed).
	 *
	 * @param array  $spec    Spec entries.
	 * @param string $current Method whose spec this is.
	 */
	protected function apply_spec( array $spec, $current = '' ) {
		$part = array();
		foreach ( $spec as $entry ) {
			if ( 'parent' !== $entry[0] && 'call' !== $entry[0] ) {
				$part[] = $entry;
				continue;
			}
			Controls::apply( $this, $part );
			$part = array();
			if ( 'parent' === $entry[0] ) {
				$this->register_parent_controls();
				continue;
			}
			$method = $entry[1];
			$args   = isset( $entry[2] ) ? (array) $entry[2] : array();
			if ( $method === $current ) {
				parent::$method( ...$args );
			} else {
				$this->$method( ...$args );
			}
		}
		Controls::apply( $this, $part );
	}

	/**
	 * Registers the parent widget's controls (where the spec says so).
	 */
	protected function register_parent_controls() {}

	/**
	 * Translates visible front-end text using the OpenBuilder domain by default.
	 *
	 * @param string $text   English text.
	 * @param string $domain Text domain that holds the translation.
	 * @return string
	 */
	protected static function text( $text, $domain = 'openbuilder' ) {
		if ( 0 === strpos( get_locale(), 'en_' ) ) {
			return $text;
		}
		return translate( $text, $domain ); // phpcs:ignore WordPress.WP.I18n
	}

	/**
	 * Whether the optimized markup feature (no inner widget wrapper) is on.
	 *
	 * @return bool
	 */
	protected static function optimized_markup() {
		return \Elementor\Plugin::$instance->experiments->is_feature_active( 'e_optimized_markup' );
	}
}
