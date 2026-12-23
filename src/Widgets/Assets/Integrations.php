<?php
/**
 * Adobe project and Font Awesome kit integrations.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Assets;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings for the Adobe Fonts and Font Awesome Pro kits.
 */
final class Integrations {
	const ADOBE      = 'elementor_typekit-kit-id';
	const ADOBE_DATA = 'elementor_typekit-data';
	const AWESOME    = 'elementor_font_awesome_pro_kit_id';

	/**
	 * Registers the hooks.
	 */
	public function register() {
		add_action( 'admin_menu', array( $this, 'menu' ), 60 );
		add_action( 'admin_post_openbuilder_asset_settings', array( $this, 'save' ) );
		add_filter( 'elementor/fonts/additional_fonts', array( $this, 'fonts' ) );
		add_action( 'elementor/fonts/print_font_links/typekit', array( $this, 'adobe_styles' ) );
		add_action( 'elementor/preview/enqueue_styles', array( $this, 'adobe_styles' ) );
		add_filter( 'elementor/icons_manager/native', array( $this, 'awesome_tabs' ) );
		add_action( 'elementor/editor/after_enqueue_scripts', array( $this, 'kit' ) );
		add_action( 'elementor/frontend/after_enqueue_scripts', array( $this, 'kit' ) );
	}

	/**
	 * Adds the settings submenu page.
	 */
	public function menu() {
		add_submenu_page( 'openbuilder', __( 'Font & Icon Settings', 'openbuilder' ), __( 'Font & Icon Settings', 'openbuilder' ), 'manage_options', 'openbuilder-asset-settings', array( $this, 'page' ) );
	}

	/**
	 * Prints the settings page.
	 */
	public function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		require OPENBUILDER_PATH . 'views/assets/settings.php';
	}

	/**
	 * Returns a kit ID reduced to letters, digits, underscores and hyphens.
	 *
	 * @param mixed $value Value.
	 * @return mixed
	 */
	public static function id( $value ) {
		return is_string( $value ) ? substr( preg_replace( '/[^a-zA-Z0-9_-]/', '', $value ), 0, 100 ) : '';
	}

	/**
	 * Saves the kit IDs and, when asked, synchronizes the Adobe fonts.
	 */
	public function save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Access denied.', 'openbuilder' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'openbuilder-asset-settings' );
		$adobe   = self::id( isset( $_POST['adobe_id'] ) ? wp_unslash( $_POST['adobe_id'] ) : '' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- self::id() keeps only [a-zA-Z0-9_-].
		$awesome = self::id( isset( $_POST['awesome_id'] ) ? wp_unslash( $_POST['awesome_id'] ) : '' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- self::id() keeps only [a-zA-Z0-9_-].
		if ( get_option( self::ADOBE, '' ) !== $adobe ) {
			delete_option( self::ADOBE_DATA );
		}
		update_option( self::ADOBE, $adobe );
		update_option( self::AWESOME, $awesome );
		$status = 'saved';
		// Remote synchronization is an explicit administrator action, never a page-load side effect.
		if ( $adobe && isset( $_POST['sync_adobe'] ) ) {
			$result = wp_safe_remote_get(
				'https://typekit.com/api/v1/json/kits/' . rawurlencode( $adobe ) . '/published',
				array(
					'timeout'             => 15,
					'limit_response_size' => MB_IN_BYTES,
				)
			);
			$body   = is_wp_error( $result ) ? null : json_decode( wp_remote_retrieve_body( $result ), true );
			if ( ! is_wp_error( $result ) && 200 === wp_remote_retrieve_response_code( $result ) && isset( $body['kit']['families'] ) && is_array( $body['kit']['families'] ) ) {
				$fonts = array();
				foreach ( $body['kit']['families'] as $family ) {
					$name = $family['css_names'][0] ?? ( $family['slug'] ?? '' );
					if ( is_string( $name ) && preg_match( '/^[a-zA-Z0-9_-]+$/D', $name ) ) {
						$fonts[ $name ] = 'typekit';
					}
				}
				update_option( self::ADOBE_DATA, $fonts );
			} else {
				$status = 'sync-error';
			}
		}
		wp_safe_redirect(
			add_query_arg(
				array(
					'page'         => 'openbuilder-asset-settings',
					'asset_status' => $status,
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Adds the synchronized Adobe fonts to the font list.
	 *
	 * @param mixed $fonts Fonts.
	 * @return mixed
	 */
	public function fonts( $fonts ) {
		$data = get_option( self::ADOBE_DATA, array() );
		return is_array( $data ) ? array_merge( $data, $fonts ) : $fonts;
	}

	/**
	 * Enqueues the Adobe Fonts stylesheet.
	 */
	public function adobe_styles() {
		$id = self::id( get_option( self::ADOBE, '' ) );
		if ( $id ) {
			wp_enqueue_style( 'elementor-typekit', 'https://use.typekit.net/' . rawurlencode( $id ) . '.css', array(), null );
		}
	}

	/**
	 * Adds the Font Awesome Pro tabs to the icon library.
	 *
	 * @param mixed $tabs Tabs.
	 * @return mixed
	 */
	public function awesome_tabs( $tabs ) {
		if ( ! self::id( get_option( self::AWESOME, '' ) ) ) {
			return $tabs;
		}
		$catalog     = require __DIR__ . '/icon-names.php';
		$prefixes    = array(
			'regular' => 'far',
			'solid'   => 'fas',
			'brands'  => 'fab',
			'light'   => 'fal',
			'duotone' => 'fad',
		);
		$label_icons = array(
			'regular' => 'fab fa-font-awesome-alt',
			'solid'   => 'fab fa-font-awesome',
			'brands'  => 'fab fa-font-awesome-flag',
			'light'   => 'fal fa-flag',
			'duotone' => 'fad fa-flag',
		);
		$labels      = array(
			'regular' => __( 'Font Awesome - Regular Pro', 'openbuilder' ),
			'solid'   => __( 'Font Awesome - Solid Pro', 'openbuilder' ),
			'brands'  => __( 'Font Awesome - Brands Pro', 'openbuilder' ),
			'light'   => __( 'Font Awesome - Light Pro', 'openbuilder' ),
			'duotone' => __( 'Font Awesome - Duotone Pro', 'openbuilder' ),
		);
		foreach ( $prefixes as $style => $prefix ) {
			$tabs[ 'fa-' . $style ] = array(
				'name'          => 'fa-' . $style,
				'label'         => $labels[ $style ],
				'url'           => false,
				'enqueue'       => false,
				'prefix'        => 'fa-',
				'displayPrefix' => $prefix,
				'labelIcon'     => $label_icons[ $style ],
				'ver'           => '5.15.1-pro',
				'native'        => true,
				'icons'         => explode( ' ', $catalog[ $style ] ),
			);
		}
		return $tabs;
	}

	/**
	 * Enqueues the Font Awesome Pro kit script.
	 */
	public function kit() {
		$id = self::id( get_option( self::AWESOME, '' ) );
		if ( $id ) {
			// The administrator's own Font Awesome Pro kit: a paid service that is served only from the account's address (see External services in readme.txt).
			wp_enqueue_script( 'font-awesome-pro', 'https://kit.fontawesome.com/' . rawurlencode( $id ) . '.js', array(), null, false ); // phpcs:ignore PluginCheck.CodeAnalysis.EnqueuedResourceOffloading.OffloadedContent, WordPress.WP.EnqueuedResourceParameters.MissingVersion
		}
	}
}
