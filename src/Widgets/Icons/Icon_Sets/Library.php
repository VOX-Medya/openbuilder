<?php
/**
 * Elementor icon library tabs of the bundled icon sets.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Icons\Icon_Sets;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers one tab per variant and hides the tabs of switched-off sets from the picker.
 *
 * How a switched-off set keeps rendering: Elementor reads one list for two jobs.
 * `Icons_Manager::render_font_icon()` finds a library's render_callback through the
 * `elementor/icons_manager/additional_tabs` filter, and the editor's picker is built from
 * the same list, sent to the browser as `icons.libraries` in the editor settings. So
 * additional_tabs() always lists every variant whose files exist, on or off, and saved
 * icons render as inline SVG on the front end and in server-rendered widgets either way.
 * Only editor_settings() looks at the module switches: it removes the tabs of
 * switched-off sets from the editor settings, which takes them out of the picker tabs,
 * "All Icons" and search, and their manifests are never fetched. The editor renderer
 * (assets/js/editor/icon-sets-renderer.js) gets those hidden tabs separately so saved
 * icons still show in the editor canvas.
 */
final class Library {

	/**
	 * Adds a tab for every variant, whatever the module state (see the class comment).
	 *
	 * @param mixed $tabs Existing additional tabs.
	 * @return array
	 */
	public static function additional_tabs( $tabs ) {
		if ( ! is_array( $tabs ) ) {
			$tabs = array();
		}
		foreach ( array_keys( Catalog::variants() ) as $variant ) {
			$tabs[ Catalog::library( $variant ) ] = self::tab( $variant );
		}
		return $tabs;
	}

	/**
	 * Tab configuration of one variant.
	 *
	 * There is no `url`: Elementor registers and enqueues a stylesheet for every tab that
	 * has one, and these sets need none. Icons are inline SVG.
	 *
	 * @param string $variant Variant name.
	 * @return array
	 */
	public static function tab( $variant ) {
		$data    = Catalog::variant( $variant );
		$library = Catalog::library( $variant );
		$version = Catalog::version( $variant );

		return array(
			'name'            => $library,
			'label'           => $data ? $data['label'] : $variant,
			'enqueue'         => array(),
			'prefix'          => Catalog::ICON_PREFIX,
			'displayPrefix'   => $library,
			'labelIcon'       => 'eicon-library-open',
			'ver'             => $version,
			'fetchJson'       => $data ? Catalog::url( $data['set'] ) . 'manifests/' . rawurlencode( $variant ) . '.json?ver=' . rawurlencode( $version ) : '',
			'native'          => false,
			'render_callback' => array( Svg_Renderer::class, 'render_icon' ),
		);
	}

	/**
	 * Library names of the variants whose set is switched off.
	 *
	 * @return array<string, string> Library => variant.
	 */
	public static function hidden_libraries() {
		$hidden = array();
		foreach ( Catalog::variants() as $variant => $data ) {
			if ( ! Catalog::is_set_active( $data['set'] ) ) {
				$hidden[ Catalog::library( $variant ) ] = $variant;
			}
		}
		return $hidden;
	}

	/**
	 * Removes the tabs of switched-off sets from the editor settings, so the picker does
	 * not offer them. Hooked to `elementor/editor/localize_settings`.
	 *
	 * @param mixed $settings Editor settings.
	 * @return mixed
	 */
	public static function editor_settings( $settings ) {
		if ( ! is_array( $settings ) || ! isset( $settings['icons']['libraries'] ) || ! is_array( $settings['icons']['libraries'] ) ) {
			return $settings;
		}

		$hidden = self::hidden_libraries();
		if ( ! $hidden ) {
			return $settings;
		}

		$settings['icons']['libraries'] = array_values(
			array_filter(
				$settings['icons']['libraries'],
				static function ( $tab ) use ( $hidden ) {
					return ! ( is_array( $tab ) && isset( $tab['name'] ) && is_string( $tab['name'] ) && isset( $hidden[ $tab['name'] ] ) );
				}
			)
		);

		return $settings;
	}
}
