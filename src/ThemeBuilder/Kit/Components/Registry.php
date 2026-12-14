<?php
/**
 * The kit components that exist on this site.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\ThemeBuilder\Kit\Components;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Finds the components without a list that every package would have to edit.
 *
 * A component package adds one folder, `Components/<Name>/Component.php`, with the class
 * `OpenBuilder\ThemeBuilder\Kit\Components\<Name>\Component` implementing Component_Interface. Anything
 * else (another plugin, a test) adds components with the `openbuilder/kit/components` filter or register().
 */
final class Registry {

	/**
	 * Components by name, or null before the first lookup.
	 *
	 * @var Component_Interface[]|null
	 */
	private static $components = null;

	/**
	 * Components added by code, kept across reset().
	 *
	 * @var Component_Interface[]
	 */
	private static $added = array();

	/**
	 * All components, sorted by name, available or not.
	 *
	 * @return Component_Interface[]
	 */
	public static function all() {
		if ( null === self::$components ) {
			$found = array();
			foreach ( self::discover() as $component ) {
				$found[ $component->get_name() ] = $component;
			}
			foreach ( self::$added as $component ) {
				$found[ $component->get_name() ] = $component;
			}

			/**
			 * Components that travel in a kit.
			 *
			 * @param Component_Interface[] $components Components found in the Components folder.
			 */
			$filtered = apply_filters( 'openbuilder/kit/components', array_values( $found ) );
			$found    = array();
			foreach ( is_array( $filtered ) ? $filtered : array() as $component ) {
				if ( self::is_valid( $component ) ) {
					$found[ $component->get_name() ] = $component;
				}
			}
			ksort( $found );
			self::$components = $found;
		}
		return self::$components;
	}

	/**
	 * Components that can run here.
	 *
	 * @return Component_Interface[]
	 */
	public static function available() {
		return array_filter(
			self::all(),
			static function ( Component_Interface $component ) {
				try {
					return (bool) $component->is_available();
				} catch ( \Throwable $error ) {
					return false;
				}
			}
		);
	}

	/**
	 * One component.
	 *
	 * @param string $name Component name.
	 * @return Component_Interface|null
	 */
	public static function get( $name ) {
		$all = self::all();
		return is_string( $name ) && isset( $all[ $name ] ) ? $all[ $name ] : null;
	}

	/**
	 * Adds a component from code.
	 *
	 * @param Component_Interface $component Component.
	 * @return bool False when it is not valid.
	 */
	public static function register( Component_Interface $component ) {
		if ( ! self::is_valid( $component ) ) {
			return false;
		}
		self::$added[ $component->get_name() ] = $component;
		self::$components                      = null;
		return true;
	}

	/**
	 * Forgets a component added with register().
	 *
	 * @param string $name Component name.
	 */
	public static function unregister( $name ) {
		unset( self::$added[ (string) $name ] );
		self::$components = null;
	}

	/**
	 * Forgets the found components so the next lookup scans again (tests).
	 */
	public static function reset() {
		self::$components = null;
	}

	/**
	 * Whether a value is a usable component: right type, a plain name, a known group, a plain flag.
	 *
	 * @param mixed $component Value.
	 * @return bool
	 */
	public static function is_valid( $component ) {
		if ( ! $component instanceof Component_Interface ) {
			return false;
		}
		try {
			return 1 === preg_match( '/^[a-z][a-z0-9-]{0,47}$/', $component->get_name() )
				&& in_array( $component->get_group(), array( 'settings', 'templates' ), true )
				&& 1 === preg_match( '/^[A-Za-z][A-Za-z0-9]{0,47}$/', $component->get_flag() );
		} catch ( \Throwable $error ) {
			return false;
		}
	}

	/**
	 * Components in `Components/<Name>/Component.php`.
	 *
	 * @return Component_Interface[]
	 */
	private static function discover() {
		$found = array();
		$files = glob( __DIR__ . '/*/Component.php' );
		sort( $files );

		foreach ( $files ? $files : array() as $file ) {
			$folder = basename( dirname( $file ) );
			if ( ! preg_match( '/^[A-Z][A-Za-z0-9]*$/', $folder ) ) {
				continue;
			}
			$class = __NAMESPACE__ . '\\' . $folder . '\\Component';
			try {
				if ( ! class_exists( $class ) || ! is_subclass_of( $class, Component_Interface::class ) ) {
					continue;
				}
				$reflection = new \ReflectionClass( $class );
				if ( $reflection->isAbstract() ) {
					continue;
				}
				$found[] = new $class();
			} catch ( \Throwable $error ) {
				continue;
			}
		}
		return $found;
	}
}
