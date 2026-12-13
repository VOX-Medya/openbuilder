<?php
/**
 * JSON icon metadata and Elementor library tabs.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Assets;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Custom icon sets: import and editor integration.
 */
final class Icons {
	const META   = 'elementor_custom_icon_set_config';
	const OPTION = 'elementor_custom_icon_sets_config';

	/**
	 * Catalog of this request, so one page load reads it once.
	 *
	 * @var array|null
	 */
	private static $catalog = null;

	/** Forgets the catalog of this request (an icon set was saved, trashed or deleted). */
	public static function flush() {
		self::$catalog = null;
	}

	/**
	 * Registers the hooks.
	 */
	public function register() {
		add_action( 'save_post_elementor_icons', array( $this, 'save' ) );
		add_filter( 'elementor/icons_manager/additional_tabs', array( $this, 'tabs' ) );
		add_filter( 'elementor/editor/localize_settings', array( $this, 'editor_settings' ) );
	}

	/**
	 * Imports an uploaded icon archive when the icon post is saved.
	 *
	 * @param mixed $id ID.
	 */
	public function save( $id ) {
		if ( ! Manager::can_save( $id ) ) {
			return;
		}
		// phpcs:disable WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.ValidatedSanitizedInput.InputNotValidated -- Manager::can_save() verified the asset nonce; the upload array is validated by Icon_Importer::import() and its `error` key is read only after isset() on the array.
		if ( isset( $_FILES['openbuilder_icon_zip'] ) && UPLOAD_ERR_NO_FILE !== $_FILES['openbuilder_icon_zip']['error'] ) {
			$config = ( new Icon_Importer() )->import( $_FILES['openbuilder_icon_zip'], $id );
			// phpcs:enable WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.ValidatedSanitizedInput.InputNotValidated
			if ( is_wp_error( $config ) ) {
				add_filter(
					'redirect_post_location',
					static function ( $url ) {
						return add_query_arg( 'openbuilder_asset_error', '1', $url );
					}
				);
				return;
			}
			foreach ( $this->catalog() as $existing ) {
				if ( $existing['prefix'] === $config['prefix'] ) {
					$config['duplicate_prefix'] = true;
				}
			}
			// Pro expects a JSON string, not a serialized PHP array.
			update_post_meta( $id, self::META, wp_slash( wp_json_encode( $config ) ) );
		}
		$this->catalog( true );
	}

	/**
	 * Icon sets keyed by name. Read from the stored option; rebuilt from the published records only when
	 * asked to or when the option is missing. Every status change and deletion clears the option
	 * (Manager::deleted), so trash, restore and title changes cannot leave it stale.
	 *
	 * @param bool $rebuild Whether to rebuild from the records.
	 * @return array
	 */
	public function catalog( $rebuild = false ) {
		if ( ! $rebuild ) {
			if ( null !== self::$catalog ) {
				return self::$catalog;
			}
			$stored = get_option( self::OPTION, null );
			if ( is_array( $stored ) ) {
				self::$catalog = $stored;
				return $stored;
			}
		}
		$sets = array();
		foreach ( get_posts(
			array(
				'post_type'   => 'elementor_icons',
				'post_status' => 'publish',
				'numberposts' => -1,
			)
		) as $post ) {
			$config = json_decode( (string) get_post_meta( $post->ID, self::META, true ), true );
			if ( ! is_array( $config ) || empty( $config['name'] ) || ! is_string( $config['name'] ) ) {
				continue;
			}
			$config['custom_icon_post_id'] = $post->ID;
			$config['label']               = $post->post_title;
			if ( ! empty( $config['fetchJson'] ) ) {
				unset( $config['icons'] );
			}
			$sets[ $config['name'] ] = $config;
		}
		if ( get_option( self::OPTION ) !== $sets ) {
			update_option( self::OPTION, $sets );
		}
		self::$catalog = $sets;
		return $sets;
	}

	/**
	 * Adds the custom icon sets to the icon library tabs.
	 *
	 * @param mixed $tabs Tabs.
	 * @return mixed
	 */
	public function tabs( $tabs ) {
		return array_replace( $tabs, $this->catalog() );
	}

	/**
	 * Adds the custom icons URL to the editor settings.
	 *
	 * @param mixed $settings Settings.
	 * @return mixed
	 */
	public function editor_settings( $settings ) {
		$settings['customIconsURL'] = admin_url( 'edit.php?post_type=elementor_icons' );
		return $settings;
	}
}
