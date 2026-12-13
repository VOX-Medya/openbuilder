<?php
/**
 * Assets lifecycle and restricted WordPress administration.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Assets;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Meta boxes, nonces and cache clearing for the custom font and icon posts.
 */
final class Manager {
	/** Register only after every plugin has had a chance to load Pro. */
	public function register() {
		if ( defined( 'ELEMENTOR_PRO_VERSION' ) ) {
			return;
		}
		if ( doing_action( 'plugins_loaded' ) || ! did_action( 'plugins_loaded' ) ) {
			add_action( 'plugins_loaded', array( $this, 'boot' ), 30 );
		} else {
			$this->boot();
		}
	}

	/** Pro owns these identifiers when present. */
	public function boot() {
		if ( defined( 'ELEMENTOR_PRO_VERSION' ) ) {
			return;
		}
		( new Fonts() )->register();
		( new Icons() )->register();
		( new Integrations() )->register();
		add_action( 'init', array( $this, 'post_types' ) );
		add_action( 'admin_menu', array( $this, 'menu' ), 60 );
		add_action( 'admin_enqueue_scripts', array( $this, 'admin_assets' ) );
		add_action( 'add_meta_boxes', array( $this, 'boxes' ) );
		add_action( 'post_edit_form_tag', array( $this, 'form_encoding' ) );
		add_action( 'admin_notices', array( $this, 'notice' ) );
		add_action( 'transition_post_status', array( $this, 'invalidate' ), 10, 3 );
		add_action( 'before_delete_post', array( $this, 'remove_icon_files' ), 5 );
		add_action( 'before_delete_post', array( $this, 'deleted' ) );
	}

	/** Both lists and all post operations require manage_options. */
	public function post_types() {
		$capabilities = array();
		foreach ( array( 'edit_post', 'read_post', 'delete_post', 'edit_posts', 'edit_others_posts', 'publish_posts', 'read_private_posts', 'delete_posts', 'delete_private_posts', 'delete_published_posts', 'delete_others_posts', 'edit_private_posts', 'edit_published_posts', 'create_posts' ) as $capability ) {
			$capabilities[ $capability ] = 'manage_options';
		}
		foreach ( array(
			'elementor_font'  => __( 'Custom Fonts', 'openbuilder' ),
			'elementor_icons' => __( 'Custom Icons', 'openbuilder' ),
		) as $type => $label ) {
			register_post_type(
				$type,
				array(
					'labels'              => array(
						'name'          => $label,
						'singular_name' => $label,
						'add_new_item'  => __( 'Add New', 'openbuilder' ),
						'edit_item'     => __( 'Edit Asset', 'openbuilder' ),
					),
					'public'              => false,
					'show_ui'             => true,
					'show_in_menu'        => false,
					'show_in_nav_menus'   => false,
					'exclude_from_search' => true,
					'rewrite'             => false,
					'supports'            => array( 'title' ),
					'map_meta_cap'        => false,
					'capabilities'        => $capabilities,
				)
			);
		}
		register_taxonomy(
			'elementor_font_type',
			'elementor_font',
			array(
				'public'       => false,
				'show_ui'      => false,
				'rewrite'      => false,
				'capabilities' => array(
					'manage_terms' => 'manage_options',
					'edit_terms'   => 'manage_options',
					'delete_terms' => 'manage_options',
					'assign_terms' => 'manage_options',
				),
			)
		);
	}

	/** OpenBuilder owns the navigation, Elementor owns the data identifiers. */
	public function menu() {
		foreach ( array(
			'elementor_font'  => __( 'Custom Fonts', 'openbuilder' ),
			'elementor_icons' => __( 'Custom Icons', 'openbuilder' ),
		) as $type => $label ) {
			add_submenu_page( 'openbuilder', $label, $label, 'manage_options', 'edit.php?post_type=' . $type );
		}
	}

	/** Load media only on our edit screens. */
	public function admin_assets() {
		$screen = get_current_screen();
		if ( ! current_user_can( 'manage_options' ) || ! $screen || ! in_array( $screen->post_type, array( 'elementor_font', 'elementor_icons' ), true ) ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_script( 'openbuilder-assets-admin', \OpenBuilder\Support\Assets::src( 'assets/js/assets-admin.js' ), array( 'jquery', 'media-views' ), OPENBUILDER_VERSION, true );
		wp_localize_script(
			'openbuilder-assets-admin',
			'openbuilderAssets',
			array(
				'nonce'  => wp_create_nonce( 'openbuilder-font-upload' ),
				'select' => __( 'Select font file', 'openbuilder' ),
			)
		);
		wp_enqueue_style( 'openbuilder-assets-admin', \OpenBuilder\Support\Assets::src( 'assets/css/assets-admin.css' ), array(), OPENBUILDER_VERSION );
	}

	/** Register custom editing views. */
	public function boxes() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		add_meta_box( 'openbuilder-font-files', __( 'Font Variations', 'openbuilder' ), array( $this, 'font_box' ), 'elementor_font', 'normal' );
		add_meta_box( 'openbuilder-icon-files', __( 'Icon Set', 'openbuilder' ), array( $this, 'icon_box' ), 'elementor_icons', 'normal' );
	}

	/**
	 * Prints the font files meta box.
	 *
	 * @param mixed $post Post object.
	 */
	public function font_box( $post ) {
		$rows = get_post_meta( $post->ID, Fonts::FILES, true );
		$rows = is_array( $rows ) && $rows ? $rows : array( array() );
		wp_nonce_field( 'openbuilder-asset-' . $post->ID, 'openbuilder_asset_nonce' );
		require OPENBUILDER_PATH . 'views/assets/fonts.php';
	}

	/**
	 * Prints the icon set meta box.
	 *
	 * @param mixed $post Post object.
	 */
	public function icon_box( $post ) {
		$config = json_decode( (string) get_post_meta( $post->ID, Icons::META, true ), true );
		wp_nonce_field( 'openbuilder-asset-' . $post->ID, 'openbuilder_asset_nonce' );
		require OPENBUILDER_PATH . 'views/assets/icons.php';
	}

	/**
	 * Makes the post form accept file uploads on the icon set screen.
	 */
	public function form_encoding() {
		if ( 'elementor_icons' === get_post_type() && current_user_can( 'manage_options' ) ) {
			echo ' enctype="multipart/form-data"';
		}
	}

	/**
	 * Single authorization predicate for form saves.
	 *
	 * @param mixed $id ID.
	 * @return mixed
	 */
	public static function can_save( $id ) {
		return ! ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) && ! wp_is_post_revision( $id ) && current_user_can( 'manage_options' ) && current_user_can( 'edit_post', $id ) && isset( $_POST['openbuilder_asset_nonce'] ) && is_string( $_POST['openbuilder_asset_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['openbuilder_asset_nonce'] ) ), 'openbuilder-asset-' . $id );
	}

	/**
	 * Invalidate Pro's derived caches across trash, restore and publication.
	 *
	 * @param mixed $new  New value.
	 * @param mixed $old  Old value.
	 * @param mixed $post Post object.
	 */
	public function invalidate( $new, $old, $post ) {
		$this->deleted( $post->ID );
	}

	/**
	 * Clears the cached catalog when a font or icon post is removed.
	 *
	 * @param mixed $id ID.
	 */
	public function deleted( $id ) {
		if ( 'elementor_font' === get_post_type( $id ) ) {
			delete_option( Fonts::FONTS );
			delete_option( Fonts::TYPES );
			Fonts::flush();
		} elseif ( 'elementor_icons' === get_post_type( $id ) ) {
			delete_option( Icons::OPTION );
			Icons::flush();
		}
	}

	/**
	 * Removes the extracted files of an icon set that is deleted for good.
	 * Only a folder inside uploads/elementor/custom-icons is ever touched.
	 *
	 * @param int $id Post ID.
	 */
	public function remove_icon_files( $id ) {
		if ( 'elementor_icons' !== get_post_type( $id ) ) {
			return;
		}
		$path   = (string) get_post_meta( $id, '_elementor_icon_set_path', true );
		$upload = wp_upload_dir();
		$base   = realpath( trailingslashit( $upload['basedir'] ) . 'elementor/custom-icons' );
		$real   = '' !== $path ? realpath( $path ) : false;
		if ( ! $base || ! $real || $real === $base || ! is_dir( $real ) || 0 !== strpos( trailingslashit( $real ), trailingslashit( $base ) ) ) {
			return;
		}
		$items = new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $real, \FilesystemIterator::SKIP_DOTS ), \RecursiveIteratorIterator::CHILD_FIRST );
		foreach ( $items as $item ) {
			if ( $item->isLink() || $item->isFile() ) {
				wp_delete_file( $item->getPathname() );
			} elseif ( $item->isDir() ) {
				rmdir( $item->getPathname() ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- Empty folder inside the verified icon set folder.
			}
		}
		rmdir( $real ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	}

	/** Redirect carries a generic error only; uploaded content is never echoed. */
	public function notice() {
		if ( current_user_can( 'manage_options' ) && ! empty( $_GET['openbuilder_asset_error'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only flag that only selects a fixed notice; nothing is changed or echoed.
			echo '<div class="notice notice-error"><p>' . esc_html__( 'The icon archive could not be imported. Use a valid Fontello, IcoMoon or Fontastic export (maximum 20 MB; 50 MB expanded). Existing icons were preserved.', 'openbuilder' ) . '</p></div>';
		}
	}
}
