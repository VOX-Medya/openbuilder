<?php
/**
 * Generated MX Icons library definitions.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Icons;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Exposes generated variant metadata and registers Elementor icon-library tabs.
 */
final class Mx_Icon_Library {

	/**
	 * Cached generated variant metadata.
	 *
	 * @var array|null
	 */
	private static $variants = null;

	/**
	 * Get generated variant metadata without parsing manifests.
	 *
	 * @return array
	 */
	public static function variants() {
		if ( null !== self::$variants ) {
			return self::$variants;
		}

		$file = OPENBUILDER_PATH . 'assets/mx-icons/libraries.php';
		if ( ! is_readable( $file ) ) {
			self::$variants = array();
			return self::$variants;
		}

		$data           = include $file;
		self::$variants = is_array( $data ) ? $data : array();

		return self::$variants;
	}

	/**
	 * Register generated tabs with Elementor.
	 *
	 * @param array $tabs Existing additional tabs.
	 * @return array
	 */
	public static function additional_tabs( $tabs ) {
		if ( defined( 'MX_ICONS_FOR_ELEMENTOR_VERSION' ) ) {
			return is_array( $tabs ) ? $tabs : array();
		}

		if ( ! is_array( $tabs ) ) {
			$tabs = array();
		}

		foreach ( self::variants() as $variant => $metadata ) {
			if ( ! is_string( $variant ) || ! preg_match( '/^[a-z0-9-]+$/', $variant ) ) {
				continue;
			}

			$library          = 'mx-icons-' . $variant;
			$tabs[ $library ] = array(
				'name'            => $library,
				'label'           => sprintf(
					/* translators: %s: MX Icons variant name. */
					esc_html__( 'MX Icons - %s', 'openbuilder' ),
					esc_html( isset( $metadata['label'] ) ? $metadata['label'] : ucfirst( $variant ) )
				),
				'url'             => false,
				'enqueue'         => array(),
				'prefix'          => 'mx-icon-',
				'displayPrefix'   => $library,
				'labelIcon'       => 'eicon-library-open',
				'ver'             => OPENBUILDER_VERSION,
				'fetchJson'       => OPENBUILDER_URL . 'assets/mx-icons/manifests/' . rawurlencode( $variant ) . '.json',
				'native'          => false,
				'render_callback' => array( Mx_Svg_Renderer::class, 'render_icon' ),
			);
		}

		return $tabs;
	}

	/**
	 * Check whether a generated variant is known.
	 *
	 * @param string $variant Variant slug.
	 * @return bool
	 */
	public static function has_variant( $variant ) {
		$variants = self::variants();

		return isset( $variants[ $variant ] );
	}
}
