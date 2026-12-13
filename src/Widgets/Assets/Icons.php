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

final class Icons {
	const META = 'elementor_custom_icon_set_config';
	const OPTION = 'elementor_custom_icon_sets_config';

	public function register() {
		add_action( 'save_post_elementor_icons', array( $this, 'save' ) );
		add_filter( 'elementor/icons_manager/additional_tabs', array( $this, 'tabs' ) );
		add_filter( 'elementor/editor/localize_settings', array( $this, 'editor_settings' ) );
	}

	public function save( $id ) {
		if ( ! Manager::can_save( $id ) ) {
			return;
		}
		if ( isset( $_FILES['openbuilder_icon_zip'] ) && UPLOAD_ERR_NO_FILE !== $_FILES['openbuilder_icon_zip']['error'] ) {
			$config = ( new Icon_Importer() )->import( $_FILES['openbuilder_icon_zip'], $id );
			if ( is_wp_error( $config ) ) {
				add_filter( 'redirect_post_location', static function ( $url ) {
					return add_query_arg( 'openbuilder_asset_error', '1', $url );
				} );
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
		$this->catalog();
	}

	/** Always rebuild from published records so trash/restore/title changes cannot stale the cache. */
	public function catalog() {
		$sets = array();
		foreach ( get_posts( array( 'post_type' => 'elementor_icons', 'post_status' => 'publish', 'numberposts' => -1 ) ) as $post ) {
			$config = json_decode( (string) get_post_meta( $post->ID, self::META, true ), true );
			if ( ! is_array( $config ) || empty( $config['name'] ) || ! is_string( $config['name'] ) ) {
				continue;
			}
			$config['custom_icon_post_id'] = $post->ID;
			$config['label'] = $post->post_title;
			if ( ! empty( $config['fetchJson'] ) ) {
				unset( $config['icons'] );
			}
			$sets[ $config['name'] ] = $config;
		}
		if ( get_option( self::OPTION ) !== $sets ) {
			update_option( self::OPTION, $sets );
		}
		return $sets;
	}

	public function tabs( $tabs ) {
		return array_replace( $tabs, $this->catalog() );
	}

	public function editor_settings( $settings ) {
		$settings['customIconsURL'] = admin_url( 'edit.php?post_type=elementor_icons' );
		return $settings;
	}
}
