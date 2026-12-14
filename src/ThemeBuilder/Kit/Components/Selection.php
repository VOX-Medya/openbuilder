<?php
/**
 * Which components a kit process includes.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\ThemeBuilder\Kit\Components;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Resolves the choice for each component from the request, the user's saved choice and the defaults.
 *
 * Request flags have the shape Pro's kit dialogs send:
 * `customization.settings.customFonts = true` (a plain boolean) and
 * `customization.templates.siteTemplates = { enabled: true }`. OpenBuilder adds its own flag,
 * `customization.openbuilder.components.<name>`, which also reaches components that need an explicit
 * choice. Order, first one that speaks wins:
 *
 * 1. OpenBuilder's own request flag.
 * 2. Pro-shaped request flag. A `false` always excludes. A `true` switches on a component that does not
 *    need an explicit choice; the stock screens never send one for the rest.
 * 3. The choice the user saved in the selection screen.
 * 4. The component's default (always off for a component that needs an explicit choice).
 * 5. The `openbuilder/kit/component_selected` filter, which has the last word.
 */
final class Selection {

	/**
	 * User meta that holds the saved choice.
	 */
	const META_KEY = 'openbuilder_kit_components';

	/**
	 * Resolves one component.
	 *
	 * @param Component_Interface $component Component.
	 * @param array               $data      Runner data with `customization`.
	 * @param string              $context   Component_Interface::CONTEXT_EXPORT or CONTEXT_IMPORT.
	 * @return array{selected:bool,explicit:bool,source:string} `explicit` is true when something other than the default chose.
	 */
	public static function resolve( Component_Interface $component, array $data, $context ) {
		$context = self::context( $context );
		$name    = $component->get_name();
		$must    = $component->requires_explicit_selection( $context );
		$result  = null;

		$request = isset( $data['customization'] ) && is_array( $data['customization'] ) ? $data['customization'] : array();

		$own = isset( $request['openbuilder']['components'] ) && is_array( $request['openbuilder']['components'] ) && array_key_exists( $name, $request['openbuilder']['components'] )
			? Safe_Input::bool( $request['openbuilder']['components'][ $name ] )
			: null;
		if ( null !== $own ) {
			$result = array(
				'selected' => $own,
				'explicit' => true,
				'source'   => 'request',
			);
		}

		if ( null === $result ) {
			$pro = self::pro_flag( $request, $component );
			if ( false === $pro || ( true === $pro && ! $must ) ) {
				$result = array(
					'selected' => $pro,
					'explicit' => true,
					'source'   => 'request',
				);
			}
		}

		if ( null === $result ) {
			$stored = self::stored( get_current_user_id() );
			if ( isset( $stored[ $context ][ $name ] ) ) {
				$result = array(
					'selected' => (bool) $stored[ $context ][ $name ],
					'explicit' => true,
					'source'   => 'saved',
				);
			}
		}

		if ( null === $result ) {
			$result = array(
				'selected' => ! $must && $component->default_selected( $context ),
				'explicit' => false,
				'source'   => 'default',
			);
		}

		/**
		 * Last word on whether a component is part of a kit process.
		 *
		 * @param bool   $selected Resolved choice.
		 * @param string $name     Component name.
		 * @param string $context  `export` or `import`.
		 * @param array  $data     Runner data.
		 */
		$filtered = (bool) apply_filters( 'openbuilder/kit/component_selected', $result['selected'], $name, $context, $data );
		if ( $filtered !== $result['selected'] ) {
			$result = array(
				'selected' => $filtered,
				'explicit' => true,
				'source'   => 'filter',
			);
		}

		return $result;
	}

	/**
	 * Whether a component takes part: chosen, and its part of the kit is in the process.
	 *
	 * The `settings` part must be in `include`. The stock screens of a site without the premium add-on never
	 * list `templates` (it is locked there), so a templates component also takes part when something other
	 * than its default chose it.
	 *
	 * @param Component_Interface $component Component.
	 * @param array               $data      Runner data with `include`.
	 * @param string              $context   Component_Interface::CONTEXT_EXPORT or CONTEXT_IMPORT.
	 * @return bool
	 */
	public static function is_active( Component_Interface $component, array $data, $context ) {
		$choice = self::resolve( $component, $data, $context );
		if ( ! $choice['selected'] ) {
			return false;
		}
		$group   = $component->get_group();
		$include = isset( $data['include'] ) && is_array( $data['include'] ) ? $data['include'] : array();
		if ( in_array( $group, $include, true ) ) {
			return true;
		}
		return 'templates' === $group && $choice['explicit'];
	}

	/**
	 * Value of a Pro-shaped flag.
	 *
	 * @param array               $customization `customization` of the request.
	 * @param Component_Interface $component     Component.
	 * @return bool|null Null when the request has none.
	 */
	private static function pro_flag( array $customization, Component_Interface $component ) {
		$group = $component->get_group();
		$flag  = $component->get_flag();
		if ( ! isset( $customization[ $group ] ) || ! is_array( $customization[ $group ] ) || ! array_key_exists( $flag, $customization[ $group ] ) ) {
			return null;
		}
		$value = $customization[ $group ][ $flag ];
		if ( is_array( $value ) ) {
			return array_key_exists( 'enabled', $value ) ? Safe_Input::bool( $value['enabled'] ) : null;
		}
		return Safe_Input::bool( $value );
	}

	/**
	 * The choice a user saved.
	 *
	 * @param int $user_id User ID.
	 * @return array{export:array<string,bool>,import:array<string,bool>}
	 */
	public static function stored( $user_id ) {
		$empty = array(
			Component_Interface::CONTEXT_EXPORT => array(),
			Component_Interface::CONTEXT_IMPORT => array(),
		);
		if ( (int) $user_id <= 0 ) {
			return $empty;
		}
		$raw = get_user_meta( (int) $user_id, self::META_KEY, true );
		if ( ! is_array( $raw ) ) {
			return $empty;
		}
		foreach ( array_keys( $empty ) as $context ) {
			if ( isset( $raw[ $context ] ) && is_array( $raw[ $context ] ) ) {
				foreach ( $raw[ $context ] as $name => $value ) {
					if ( is_string( $name ) && is_bool( $value ) ) {
						$empty[ $context ][ $name ] = $value;
					}
				}
			}
		}
		return $empty;
	}

	/**
	 * Saves a user's choice. Names that are no component and values that are no booleans are dropped.
	 *
	 * @param int   $user_id User ID.
	 * @param array $input   `export` and `import`, each a map of component name to boolean.
	 * @return array The saved choice.
	 */
	public static function save( $user_id, array $input ) {
		$clean = array(
			Component_Interface::CONTEXT_EXPORT => array(),
			Component_Interface::CONTEXT_IMPORT => array(),
		);
		$known = Registry::available();
		foreach ( array_keys( $clean ) as $context ) {
			if ( ! isset( $input[ $context ] ) || ! is_array( $input[ $context ] ) ) {
				continue;
			}
			foreach ( $input[ $context ] as $name => $value ) {
				$value = Safe_Input::bool( $value );
				if ( is_string( $name ) && isset( $known[ $name ] ) && null !== $value ) {
					$clean[ $context ][ $name ] = $value;
				}
			}
		}
		if ( (int) $user_id > 0 ) {
			update_user_meta( (int) $user_id, self::META_KEY, $clean );
		}
		return $clean;
	}

	/**
	 * What the selection screen shows: every available component with its current choice per side.
	 *
	 * @param int $user_id User ID.
	 * @return array[]
	 */
	public static function describe( $user_id ) {
		$stored = self::stored( $user_id );
		$rows   = array();
		foreach ( Registry::available() as $name => $component ) {
			$row = array(
				'name'        => $name,
				'label'       => $component->get_label(),
				'description' => $component->get_description(),
				'group'       => $component->get_group(),
				'capability'  => $component->get_capability(),
			);
			foreach ( array( Component_Interface::CONTEXT_EXPORT, Component_Interface::CONTEXT_IMPORT ) as $context ) {
				$must                          = $component->requires_explicit_selection( $context );
				$row[ $context ]               = isset( $stored[ $context ][ $name ] ) ? $stored[ $context ][ $name ] : ( ! $must && $component->default_selected( $context ) );
				$row[ 'explicit_' . $context ] = $must;
			}
			$rows[] = $row;
		}
		return $rows;
	}

	/**
	 * Normalizes a context.
	 *
	 * @param string $context Context.
	 * @return string
	 */
	private static function context( $context ) {
		return Component_Interface::CONTEXT_IMPORT === $context ? Component_Interface::CONTEXT_IMPORT : Component_Interface::CONTEXT_EXPORT;
	}
}
