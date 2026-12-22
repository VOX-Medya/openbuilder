<?php
/**
 * Data and helpers available to admin views.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Admin;

use OpenBuilder\Environment;
use OpenBuilder\Modules;
use OpenBuilder\Plugin;
use OpenBuilder\Support\Icons;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Passed to view templates as `$ob`.
 */
class ViewContext {

	/**
	 * Where OpenImage is downloaded.
	 */
	const OPENIMAGE_URL = 'https://github.com/VOX-Medya/openimage';

	/**
	 * Module registry.
	 *
	 * @var Modules
	 */
	public $modules;

	/**
	 * Current page slug.
	 *
	 * @var string
	 */
	public $page;

	/**
	 * Page list.
	 *
	 * @var array
	 */
	public $pages;

	/**
	 * Languages of WPML or Polylang, cached per request.
	 *
	 * @var array|null
	 */
	private $languages = null;

	/**
	 * Constructor.
	 *
	 * @param Modules $modules Module registry.
	 * @param string  $page    Current page.
	 * @param array   $pages   Page list.
	 */
	public function __construct( Modules $modules, $page, array $pages ) {
		$this->modules = $modules;
		$this->page    = $page;
		$this->pages   = $pages;
	}

	/**
	 * Includes a view.
	 *
	 * @param string $view View name relative to views/admin.
	 */
	public function render( $view ) {
		$file = OPENBUILDER_PATH . 'views/admin/' . $view . '.php';
		if ( ! is_readable( $file ) ) {
			return;
		}
		$ob = $this; // phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable -- Used in the view.
		include $file;
	}

	/**
	 * Prints an icon.
	 *
	 * @param string $name  Icon alias.
	 * @param string $class Extra classes.
	 * @param int    $size  Size.
	 */
	public function icon( $name, $class = '', $size = 20 ) {
		Icons::render( $name, $class, $size );
	}

	/**
	 * URL of an OpenBuilder page.
	 *
	 * @param string $slug Page slug.
	 * @param array  $args Extra args.
	 * @return string
	 */
	public function url( $slug, $args = array() ) {
		return add_query_arg( array_merge( array( 'page' => $slug ), $args ), admin_url( 'admin.php' ) );
	}

	/**
	 * Whether an OpenBuilder admin page is registered in this request.
	 *
	 * The page of a feature that is not running (the premium add-on is active,
	 * or the feature did not start) is not registered, and a link to it ends on
	 * WordPress's "not allowed to access this page" screen.
	 *
	 * @param string $slug Page slug.
	 * @return bool
	 */
	public function has_page( $slug ) {
		if ( empty( $GLOBALS['submenu']['openbuilder'] ) || ! is_array( $GLOBALS['submenu']['openbuilder'] ) ) {
			return false;
		}
		return in_array( $slug, array_column( $GLOBALS['submenu']['openbuilder'], 2 ), true );
	}

	/**
	 * Left-nav / feature entries the current user can see.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function nav_items() {
		$items = array(
			array(
				'id'          => 'openbuilder',
				'label'       => __( 'Dashboard', 'openbuilder' ),
				'url'         => $this->url( 'openbuilder' ),
				'cap'         => 'edit_posts',
				'icon'        => 'dashicons-admin-home',
				'module'      => null,
				'description' => __( 'Status, shortcuts and every OpenBuilder feature in one place.', 'openbuilder' ),
			),
		);

		if ( $this->modules->is_active( 'theme-builder' ) ) {
			$items[] = array(
				'id'          => 'openbuilder-theme-builder',
				'label'       => __( 'Theme Builder', 'openbuilder' ),
				'url'         => $this->url( 'openbuilder-theme-builder' ),
				'cap'         => 'publish_posts',
				'icon'        => 'dashicons-welcome-widgets-menus',
				'module'      => 'theme-builder',
				'description' => __( 'Headers, footers, single and archive templates with display conditions.', 'openbuilder' ),
			);
		}

		if ( $this->modules->is_active( 'popups' ) && $this->modules->is_active( 'theme-builder' ) && class_exists( '\OpenBuilder\Widgets\Popups\Module' ) ) {
			$items[] = array(
				'id'          => 'popups',
				'label'       => __( 'Popups', 'openbuilder' ),
				'url'         => \OpenBuilder\Widgets\Popups\Module::admin_url(),
				'cap'         => 'publish_posts',
				'icon'        => 'dashicons-external',
				'module'      => 'popups',
				'description' => __( 'Popup templates with triggers and display rules — free, no premium add-on.', 'openbuilder' ),
			);
		}

		if ( $this->modules->is_active( 'custom-code' ) ) {
			$items[] = array(
				'id'          => 'custom-code',
				'label'       => __( 'Custom Code', 'openbuilder' ),
				'url'         => admin_url( 'edit.php?post_type=elementor_snippet' ),
				'cap'         => 'manage_options',
				'icon'        => 'dashicons-editor-code',
				'module'      => 'custom-code',
				'description' => __( 'Head and body snippets with conditions, without a paid add-on.', 'openbuilder' ),
			);
		}

		if ( $this->modules->is_active( 'forms' ) && $this->has_page( 'openbuilder-submissions' ) ) {
			$items[] = array(
				'id'          => 'openbuilder-submissions',
				'label'       => __( 'Form Submissions', 'openbuilder' ),
				'url'         => $this->url( 'openbuilder-submissions' ),
				'cap'         => 'manage_options',
				'icon'        => 'dashicons-email-alt',
				'module'      => 'forms',
				'description' => __( 'Read and manage entries collected by your free Form widget.', 'openbuilder' ),
			);
		}

		if ( post_type_exists( 'elementor_font' ) ) {
			$items[] = array(
				'id'          => 'custom-fonts',
				'label'       => __( 'Custom Fonts', 'openbuilder' ),
				'url'         => admin_url( 'edit.php?post_type=elementor_font' ),
				'cap'         => 'manage_options',
				'icon'        => 'dashicons-editor-textcolor',
				'module'      => null,
				'description' => __( 'Upload and use your own fonts in the editor.', 'openbuilder' ),
			);
		}

		if ( post_type_exists( 'elementor_icons' ) ) {
			$items[] = array(
				'id'          => 'custom-icons',
				'label'       => __( 'Custom Icons', 'openbuilder' ),
				'url'         => admin_url( 'edit.php?post_type=elementor_icons' ),
				'cap'         => 'manage_options',
				'icon'        => 'dashicons-star-filled',
				'module'      => null,
				'description' => __( 'Register custom icon sets for widgets and buttons.', 'openbuilder' ),
			);
		}

		if ( isset( $GLOBALS['submenu']['openbuilder'] ) && in_array( 'openbuilder-asset-settings', array_column( $GLOBALS['submenu']['openbuilder'], 2 ), true ) ) {
			$items[] = array(
				'id'          => 'openbuilder-asset-settings',
				'label'       => __( 'Font & Icon Settings', 'openbuilder' ),
				'url'         => $this->url( 'openbuilder-asset-settings' ),
				'cap'         => 'manage_options',
				'icon'        => 'dashicons-admin-settings',
				'module'      => null,
				'description' => __( 'Connect your font projects and icon kits.', 'openbuilder' ),
			);
		}

		$items[] = array(
			'id'          => 'openbuilder-modules',
			'label'       => __( 'Modules', 'openbuilder' ),
			'url'         => $this->url( 'openbuilder-modules' ),
			'cap'         => 'manage_options',
			'icon'        => 'dashicons-admin-generic',
			'module'      => null,
			'description' => __( 'Switch individual OpenBuilder features on or off.', 'openbuilder' ),
		);

		$items[] = array(
			'id'          => 'openbuilder-migration',
			'label'       => __( 'Migration', 'openbuilder' ),
			'url'         => $this->url( 'openbuilder-migration' ),
			'cap'         => 'manage_options',
			'icon'        => 'dashicons-update',
			'module'      => null,
			'description' => __( 'Scan your site for premium widgets and see what OpenBuilder already covers.', 'openbuilder' ),
		);

		$visible = array();
		foreach ( $items as $item ) {
			if ( ! empty( $item['cap'] ) && ! current_user_can( $item['cap'] ) ) {
				continue;
			}
			$visible[] = $item;
		}
		return $visible;
	}

	/**
	 * Whether a nav item is the current screen.
	 *
	 * @param array $item Nav item.
	 * @return bool
	 */
	public function is_nav_active( array $item ) {
		return isset( $item['id'] ) && $item['id'] === $this->page;
	}

	/**
	 * Dashboard feature cards (modules plus nav-only features).
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function feature_cards() {
		$cards = array();
		$defs  = $this->modules->definitions();

		$screen_urls = array(
			'theme-builder'    => $this->url( 'openbuilder-theme-builder' ),
			'template-library' => admin_url( 'edit.php?post_type=elementor_library&tabs_group=library' ),
			'forms'            => $this->has_page( 'openbuilder-submissions' ) ? $this->url( 'openbuilder-submissions' ) : $this->url( 'openbuilder-modules' ),
			'popups'           => class_exists( '\OpenBuilder\Widgets\Popups\Module' ) ? \OpenBuilder\Widgets\Popups\Module::admin_url() : '',
			'custom-code'      => admin_url( 'edit.php?post_type=elementor_snippet' ),
		);

		// Capability the target screen of each card needs; cards the user cannot open keep no link.
		$library_cap = 'edit_posts';
		$library_obj = get_post_type_object( 'elementor_library' );
		if ( $library_obj && ! empty( $library_obj->cap->edit_posts ) ) {
			$library_cap = $library_obj->cap->edit_posts;
		}
		$screen_caps = array(
			'theme-builder'    => 'publish_posts',
			'template-library' => $library_cap,
			'forms'            => 'manage_options',
			'popups'           => $library_cap,
			'custom-code'      => 'manage_options',
		);

		foreach ( $defs as $slug => $module ) {
			$cap     = isset( $screen_caps[ $slug ] ) ? $screen_caps[ $slug ] : 'manage_options'; // Modules screen.
			$url     = isset( $screen_urls[ $slug ] ) ? $screen_urls[ $slug ] : $this->url( 'openbuilder-modules' );
			$cards[] = array(
				'id'          => $slug,
				'title'       => $module['title'],
				'description' => $module['description'],
				'icon'        => isset( $module['icon'] ) ? $module['icon'] : 'widget',
				'tone'        => isset( $module['tone'] ) ? $module['tone'] : 'lavender',
				'active'      => $this->modules->is_active( $slug ),
				'planned'     => isset( $module['status'] ) && 'planned' === $module['status'],
				'url'         => current_user_can( $cap ) ? $url : '',
				'toggle'      => true,
			);
		}

		// OpenImage, the free image plugin from the same author: a download link until it is
		// installed. Once active, OpenImage adds its own card through the filter below.
		if ( ! defined( 'OPENIMAGE_VERSION' ) && current_user_can( 'install_plugins' ) ) {
			$cards[] = array(
				'id'          => 'openimage',
				'title'       => 'OpenImage',
				'description' => __( 'Free companion plugin: makes AVIF and WebP copies of your images and serves the smallest one each browser accepts.', 'openbuilder' ),
				'icon'        => 'image',
				'tone'        => 'sky',
				'active'      => false,
				'download'    => self::OPENIMAGE_URL,
			);
		}

		/**
		 * Filters the feature cards on the OpenBuilder dashboard.
		 *
		 * Companion plugins add a card here. Keys: id, title, description, icon, tone, active,
		 * url (a screen to open) or download (an external page), planned.
		 *
		 * @param array<int,array<string,mixed>> $cards Cards.
		 */
		$filtered = apply_filters( 'openbuilder_feature_cards', $cards );
		if ( ! is_array( $filtered ) ) {
			return $cards;
		}

		$defaults = array(
			'id'          => '',
			'title'       => '',
			'description' => '',
			'icon'        => 'widget',
			'tone'        => 'lavender',
			'active'      => false,
			'planned'     => false,
			'url'         => '',
			'download'    => '',
			'toggle'      => false,
		);
		$cards    = array();
		foreach ( $filtered as $card ) {
			if ( is_array( $card ) && ! empty( $card['title'] ) ) {
				$cards[] = array_merge( $defaults, array_intersect_key( $card, $defaults ) );
			}
		}
		return $cards;
	}

	/**
	 * Whether Elementor is ready.
	 *
	 * @return bool
	 */
	public function elementor_ready() {
		return Environment::is_elementor_loaded();
	}

	/**
	 * Working mode.
	 *
	 * @return string
	 */
	public function mode() {
		return $this->elementor_ready() ? Environment::mode() : '';
	}

	/**
	 * Mode badge data: label, tone, icon, description.
	 *
	 * @return array
	 */
	public function mode_info() {
		switch ( $this->mode() ) {
			case Environment::MODE_COEXIST:
				return array(
					'label' => __( 'Running next to the premium add-on', 'openbuilder' ),
					'tone'  => 'sky',
					'icon'  => 'info',
					'text'  => __( 'The premium add-on is active, so OpenBuilder keeps its compatibility layer off and does not touch your templates. Switch the add-on off whenever you are ready; OpenBuilder takes over from the same data.', 'openbuilder' ),
				);
			case Environment::MODE_MIGRATION:
				return array(
					'label' => __( 'Taking over saved templates', 'openbuilder' ),
					'tone'  => 'mint',
					'icon'  => 'check',
					'text'  => __( 'Your site has templates saved with the premium add-on. OpenBuilder renders them as they are. Nothing was converted, so you can switch the add-on back on at any time.', 'openbuilder' ),
				);
			case Environment::MODE_CLEAN:
				return array(
					'label' => __( 'Fresh start', 'openbuilder' ),
					'tone'  => 'lavender',
					'icon'  => 'sparkle',
					'text'  => __( 'No premium templates found. Create headers, footers and other templates in the Theme Builder. They use the standard format, so nothing is locked in.', 'openbuilder' ),
				);
		}

		return array(
			'label' => __( 'Elementor is not active', 'openbuilder' ),
			'tone'  => 'peach',
			'icon'  => 'warning',
			'text'  => __( 'OpenBuilder works on top of the free Elementor plugin. Install and activate Elementor to get started.', 'openbuilder' ),
		);
	}

	/**
	 * Whether the theme builder runs in this request.
	 *
	 * @return bool
	 */
	public function theme_builder_active() {
		$compat = Plugin::instance()->compat();
		return $compat && $compat->has_theme_builder();
	}

	/**
	 * Templates grouped by type.
	 *
	 * @return array<string, \WP_Post[]>
	 */
	public function templates_by_type() {
		$types  = array_keys( $this->document_types() );
		$lang   = $this->current_language();
		$posts  = get_posts(
			array(
				'post_type'      => 'elementor_library',
				'post_status'    => array( 'publish', 'draft', 'private' ),
				'posts_per_page' => 200,
				'orderby'        => 'date',
				'order'          => 'DESC',
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_query_meta_query
					array(
						'key'     => '_elementor_template_type',
						'value'   => $types,
						'compare' => 'IN',
					),
				),
			)
		);
		$groups = array();
		foreach ( $posts as $post ) {
			// Drafts and private templates are listed only to users who may edit them: titles are content too.
			if ( 'publish' !== $post->post_status && ! current_user_can( 'edit_post', $post->ID ) ) {
				continue;
			}
			if ( ! $this->in_language( $post->ID, $lang ) ) {
				continue;
			}
			$type              = get_post_meta( $post->ID, '_elementor_template_type', true );
			$groups[ $type ][] = $post;
		}
		return $groups;
	}

	/**
	 * Templates in the trash, newest first, that the user may restore or delete.
	 *
	 * @return \WP_Post[]
	 */
	public function trashed_templates() {
		$posts = get_posts(
			array(
				'post_type'      => 'elementor_library',
				'post_status'    => 'trash',
				'posts_per_page' => 200,
				'orderby'        => 'modified',
				'order'          => 'DESC',
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_query_meta_query
					array(
						'key'     => '_elementor_template_type',
						'value'   => array_keys( $this->document_types() ),
						'compare' => 'IN',
					),
				),
			)
		);
		$lang  = $this->current_language();
		return array_values(
			array_filter(
				$posts,
				function ( $post ) use ( $lang ) {
					return current_user_can( 'delete_post', $post->ID ) && $this->in_language( $post->ID, $lang );
				}
			)
		);
	}

	/**
	 * Languages of WPML or Polylang: code => label (short), name, flag image URL. Empty on a one-language site.
	 *
	 * @return array<string, array{label:string,name:string,flag:string}>
	 */
	public function languages() {
		if ( null !== $this->languages ) {
			return $this->languages;
		}
		$out  = array();
		$wpml = apply_filters( 'wpml_active_languages', null, array( 'skip_missing' => 0 ) );
		if ( is_array( $wpml ) && $wpml ) {
			foreach ( $wpml as $code => $lang ) {
				$out[ (string) $code ] = array(
					'label' => strtoupper( strtok( (string) $code, '-_' ) ),
					'name'  => isset( $lang['translated_name'] ) && '' !== $lang['translated_name'] ? (string) $lang['translated_name'] : (string) $code,
					'flag'  => isset( $lang['country_flag_url'] ) ? (string) $lang['country_flag_url'] : '',
				);
			}
		} elseif ( function_exists( 'pll_languages_list' ) ) {
			foreach ( (array) pll_languages_list( array( 'fields' => '' ) ) as $lang ) {
				if ( is_object( $lang ) && isset( $lang->slug ) ) {
					$out[ (string) $lang->slug ] = array(
						'label' => strtoupper( strtok( (string) $lang->slug, '-_' ) ),
						'name'  => isset( $lang->name ) ? (string) $lang->name : (string) $lang->slug,
						'flag'  => isset( $lang->flag_url ) ? (string) $lang->flag_url : '',
					);
				}
			}
		}
		$this->languages = count( $out ) > 1 ? $out : array();
		return $this->languages;
	}

	/**
	 * Language the admin works in, as WPML's or Polylang's admin bar switcher sets it:
	 * a code, 'all', or '' on a one-language site.
	 *
	 * @return string
	 */
	public function current_language() {
		$languages = $this->languages();
		if ( ! $languages ) {
			return '';
		}
		$code = apply_filters( 'wpml_current_language', null );
		if ( null === $code && function_exists( 'pll_current_language' ) ) {
			$code = pll_current_language();
		}
		return ( is_string( $code ) && isset( $languages[ $code ] ) ) ? $code : 'all';
	}

	/**
	 * Language code of a template, or '' when it has none.
	 *
	 * @param int $post_id Template ID.
	 * @return string
	 */
	public function post_language( $post_id ) {
		if ( ! $this->languages() ) {
			return '';
		}
		$details = apply_filters( 'wpml_post_language_details', null, $post_id );
		if ( is_array( $details ) && ! empty( $details['language_code'] ) ) {
			return (string) $details['language_code'];
		}
		if ( function_exists( 'pll_get_post_language' ) ) {
			return (string) pll_get_post_language( $post_id );
		}
		return '';
	}

	/**
	 * Whether a template belongs in the list of a language. Templates without a language show everywhere.
	 *
	 * @param int    $post_id Template ID.
	 * @param string $lang    Language code, 'all' or ''.
	 * @return bool
	 */
	private function in_language( $post_id, $lang ) {
		if ( '' === $lang || 'all' === $lang ) {
			return true;
		}
		$own = $this->post_language( $post_id );
		return '' === $own || $own === $lang;
	}

	/**
	 * The other language versions of a template: code => template ID.
	 *
	 * @param int $post_id Template ID.
	 * @return array<string,int>
	 */
	public function translations( $post_id ) {
		if ( ! $this->languages() ) {
			return array();
		}
		$out  = array();
		$trid = apply_filters( 'wpml_element_trid', null, $post_id, 'post_elementor_library' );
		if ( $trid ) {
			foreach ( (array) apply_filters( 'wpml_get_element_translations', null, $trid, 'post_elementor_library' ) as $code => $row ) {
				if ( is_object( $row ) && ! empty( $row->element_id ) ) {
					$out[ (string) $code ] = (int) $row->element_id;
				}
			}
		} elseif ( function_exists( 'pll_get_post_translations' ) ) {
			$out = array_map( 'intval', (array) pll_get_post_translations( $post_id ) );
		}
		unset( $out[ $this->post_language( $post_id ) ] );
		return $out;
	}

	/**
	 * Templates per language for the language filter: code => count, plus 'all'.
	 *
	 * @return array<string,int>
	 */
	public function language_counts() {
		$languages = $this->languages();
		if ( ! $languages ) {
			return array();
		}
		$counts        = array_fill_keys( array_keys( $languages ), 0 );
		$posts         = get_posts(
			array(
				'post_type'      => 'elementor_library',
				'post_status'    => array( 'publish', 'draft', 'private' ),
				'posts_per_page' => 200,
				'fields'         => 'ids',
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_query_meta_query
					array(
						'key'     => '_elementor_template_type',
						'value'   => array_keys( $this->document_types() ),
						'compare' => 'IN',
					),
				),
			)
		);
		$counts['all'] = count( $posts );
		foreach ( $posts as $id ) {
			$code = $this->post_language( $id );
			if ( isset( $counts[ $code ] ) ) {
				++$counts[ $code ];
			}
		}
		return $counts;
	}

	/**
	 * Theme Builder link that switches the admin language (WPML and Polylang both read ?lang=).
	 *
	 * @param string $code Language code or 'all'.
	 * @return string
	 */
	public function language_url( $code ) {
		return $this->url( 'openbuilder-theme-builder', array( 'lang' => $code ) );
	}

	/**
	 * WordPress's own nonce-checked link that moves a template to the trash, or '' when the user may not.
	 *
	 * @param int $post_id Template ID.
	 * @return string
	 */
	public function trash_url( $post_id ) {
		return current_user_can( 'delete_post', $post_id ) ? (string) get_delete_post_link( $post_id ) : '';
	}

	/**
	 * Link that takes a template out of the trash.
	 *
	 * @param int $post_id Template ID.
	 * @return string
	 */
	public function restore_url( $post_id ) {
		return wp_nonce_url( admin_url( 'post.php?post=' . (int) $post_id . '&action=untrash' ), 'untrash-post_' . (int) $post_id );
	}

	/**
	 * Link that deletes a template for good.
	 *
	 * @param int $post_id Template ID.
	 * @return string
	 */
	public function delete_url( $post_id ) {
		return current_user_can( 'delete_post', $post_id ) ? (string) get_delete_post_link( $post_id, '', true ) : '';
	}

	/**
	 * The message for the page WordPress sends back to after a trash, restore or delete.
	 *
	 * @return array{text:string,undo:string}|null
	 */
	public function trash_notice() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- display only; WordPress checked the nonce before redirecting here.
		if ( isset( $_GET['trashed'] ) ) {
			$ids  = isset( $_GET['ids'] ) ? array_filter( array_map( 'absint', explode( ',', sanitize_text_field( wp_unslash( $_GET['ids'] ) ) ) ) ) : array();
			$id   = $ids ? (int) reset( $ids ) : 0;
			$undo = ( $id && 'trash' === get_post_status( $id ) && current_user_can( 'delete_post', $id ) ) ? $this->restore_url( $id ) : '';
			return array(
				'text' => __( 'The template was moved to the trash. It is no longer shown on the site.', 'openbuilder' ),
				'undo' => $undo,
			);
		}
		if ( isset( $_GET['untrashed'] ) ) {
			return array(
				'text' => __( 'The template was restored from the trash.', 'openbuilder' ),
				'undo' => '',
			);
		}
		if ( isset( $_GET['deleted'] ) ) {
			return array(
				'text' => __( 'The template was deleted permanently.', 'openbuilder' ),
				'undo' => '',
			);
		}
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
		return null;
	}

	/**
	 * Template type tabs: type => label, icon, tone.
	 *
	 * @return array
	 */
	public function template_tabs() {
		return array(
			'header'          => array( __( 'Header', 'openbuilder' ), 'header', 'lavender' ),
			'footer'          => array( __( 'Footer', 'openbuilder' ), 'footer', 'sky' ),
			'single-post'     => array( __( 'Single Post', 'openbuilder' ), 'single', 'mint' ),
			'single-page'     => array( __( 'Single Page', 'openbuilder' ), 'single', 'mint' ),
			'single'          => array( __( 'Single', 'openbuilder' ), 'single', 'mint' ),
			'product'         => array( __( 'Single Product', 'openbuilder' ), 'product', 'mint' ),
			'archive'         => array( __( 'Archive', 'openbuilder' ), 'archive', 'peach' ),
			'product-archive' => array( __( 'Products Archive', 'openbuilder' ), 'product-archive', 'peach' ),
			'search-results'  => array( __( 'Search Results', 'openbuilder' ), 'search', 'lemon' ),
			'error-404'       => array( __( 'Error 404', 'openbuilder' ), 'error-404', 'rose' ),
			'section'         => array( __( 'Section', 'openbuilder' ), 'section', 'lavender' ),
			'loop-item'       => array( __( 'Loop Items', 'openbuilder' ), 'loop', 'sky' ),
			'popup'           => array( __( 'Popups', 'openbuilder' ), 'popup', 'peach' ),
		);
	}

	/**
	 * Human labels for a template's conditions.
	 *
	 * @param int $post_id Template ID.
	 * @return array[] Each: type, label.
	 */
	public function condition_chips( $post_id ) {
		$module   = \OpenBuilder\ThemeBuilder\Module::instance();
		$manager  = $module->get_conditions_manager();
		$document = $module->get_document( $post_id );
		$chips    = array();
		if ( ! $document ) {
			return $chips;
		}
		foreach ( $manager->get_document_conditions( $document ) as $parsed ) {
			$chips[] = self::chip( $manager, $parsed );
		}
		return $chips;
	}

	/**
	 * Human labels for condition strings such as "include/singular/page/42", the same
	 * labels the Theme Builder shows.
	 *
	 * @param string[] $conditions Condition strings.
	 * @return array[] Each: type (include or exclude), label.
	 */
	public static function chips_from_strings( array $conditions ) {
		$compat  = Plugin::instance()->compat();
		$manager = $compat && $compat->has_theme_builder() ? \OpenBuilder\ThemeBuilder\Module::instance()->get_conditions_manager() : null;
		$chips   = array();
		foreach ( $conditions as $condition ) {
			if ( ! is_string( $condition ) || '' === $condition ) {
				continue;
			}
			if ( $manager ) {
				$chips[] = self::chip( $manager, $manager->parse_condition( $condition ) );
			} else {
				$chips[] = array(
					'type'  => 0 === strpos( $condition, 'exclude' ) ? 'exclude' : 'include',
					'label' => $condition,
				);
			}
		}
		return $chips;
	}

	/**
	 * One condition as a chip.
	 *
	 * @param \OpenBuilder\ThemeBuilder\Conditions\ConditionsManager $manager Manager.
	 * @param array                                                  $parsed  type, name, sub_name, sub_id.
	 * @return array
	 */
	private static function chip( $manager, array $parsed ) {
		$name      = $parsed['sub_name'] ? $parsed['sub_name'] : $parsed['name'];
		$condition = $manager->get_condition( $name );
		$label     = $condition ? ( $parsed['sub_id'] ? $condition->get_label() . ' #' . $parsed['sub_id'] : $condition->get_all_label() ) : $name;
		if ( $parsed['sub_id'] ) {
			$label = self::describe_object( $condition, (int) $parsed['sub_id'], $label );
		}
		return array(
			'type'  => 'exclude' === $parsed['type'] ? 'exclude' : 'include',
			'label' => $label,
		);
	}

	/**
	 * Replaces "#42" with the object's name when possible.
	 *
	 * @param \OpenBuilder\ThemeBuilder\Conditions\Condition|false $condition Condition.
	 * @param int                                                  $id        Object ID.
	 * @param string                                               $fallback  Fallback label.
	 * @return string
	 */
	private static function describe_object( $condition, $id, $fallback ) {
		if ( ! $condition ) {
			return $fallback;
		}
		$name = '';
		switch ( $condition->get_id_object() ) {
			case 'post':
				// A title is shown only to those who may read the post (private and draft pages stay hidden).
				$name = current_user_can( 'read_post', $id ) ? get_the_title( $id ) : '';
				break;
			case 'term':
				$term = get_term( $id );
				$name = $term && ! is_wp_error( $term ) ? $term->name : '';
				break;
			case 'author':
				$user = get_userdata( $id );
				$name = $user ? $user->display_name : '';
				break;
		}
		return $name ? $condition->get_label() . ': ' . $name : $fallback;
	}

	/**
	 * Elementor edit URL of a template.
	 *
	 * @param int $post_id Template ID.
	 * @return string
	 */
	public function edit_url( $post_id ) {
		$document = \Elementor\Plugin::$instance->documents->get( $post_id );
		return $document ? $document->get_edit_url() : get_edit_post_link( $post_id, 'raw' );
	}

	/**
	 * Create URL for a template type.
	 *
	 * @param string $type Template type.
	 * @return string
	 */
	public function create_url( $type ) {
		$types = $this->document_types();
		if ( ! isset( $types[ $type ] ) ) {
			return '';
		}
		$class = $types[ $type ];
		return $class::get_create_url();
	}

	/**
	 * What the "Add new template" dialog knows about each Elementor content type:
	 * type => group, icon, tone, description. Types not listed here still show,
	 * under "Other".
	 *
	 * @return array<string, array{0:string,1:string,2:string,3:string}>
	 */
	private function new_template_types() {
		$block = __( 'A reusable block built with the editor\'s new elements.', 'openbuilder' );
		return array(
			'header'           => array( 'site', 'header', 'lavender', __( 'The top of every page: logo, menu and search.', 'openbuilder' ) ),
			'footer'           => array( 'site', 'footer', 'sky', __( 'The bottom of every page: links, contact details and copyright.', 'openbuilder' ) ),
			'single-post'      => array( 'site', 'single', 'mint', __( 'The layout of a blog post.', 'openbuilder' ) ),
			'single-page'      => array( 'site', 'single', 'mint', __( 'The layout of a page.', 'openbuilder' ) ),
			'single'           => array( 'site', 'single', 'mint', __( 'The layout of any post type, custom post types included.', 'openbuilder' ) ),
			'product'          => array( 'site', 'product', 'mint', __( 'The layout of a WooCommerce product page.', 'openbuilder' ) ),
			'archive'          => array( 'site', 'archive', 'peach', __( 'Lists of posts: categories, tags, dates and authors.', 'openbuilder' ) ),
			'product-archive'  => array( 'site', 'product-archive', 'peach', __( 'The shop page and product categories.', 'openbuilder' ) ),
			'search-results'   => array( 'site', 'search', 'lemon', __( 'The page that lists search results.', 'openbuilder' ) ),
			'error-404'        => array( 'site', 'error-404', 'rose', __( 'The page shown when an address does not exist.', 'openbuilder' ) ),
			'loop-item'        => array( 'dynamic', 'loop', 'sky', __( 'One card of a Loop Grid or Loop Carousel.', 'openbuilder' ) ),
			'popup'            => array( 'dynamic', 'popup', 'peach', __( 'A window that opens on a click, a timer or a scroll.', 'openbuilder' ) ),
			'floating-buttons' => array( 'dynamic', 'floating', 'rose', __( 'A contact button that floats over your pages.', 'openbuilder' ) ),
			'page'             => array( 'blocks', 'page', 'lavender', __( 'A full page layout you can reuse.', 'openbuilder' ) ),
			'section'          => array( 'blocks', 'section', 'lavender', __( 'A part of a page you can reuse anywhere.', 'openbuilder' ) ),
			'container'        => array( 'blocks', 'container', 'sky', __( 'A container layout you can reuse anywhere.', 'openbuilder' ) ),
			'e-div-block'      => array( 'blocks', 'block', 'mint', $block ),
			'e-flexbox'        => array( 'blocks', 'flexbox', 'mint', $block ),
			'e-grid'           => array( 'blocks', 'grid', 'mint', $block ),
			'e-form'           => array( 'blocks', 'form', 'mint', $block ),
		);
	}

	/**
	 * Every content type Elementor can create from the template library, grouped for
	 * the "Add new template" dialog. Each choice: type, title, icon, tone, description, url.
	 *
	 * @return array[] Each group: label, items.
	 */
	public function new_template_choices() {
		$groups = array(
			'site'    => array(
				'label' => __( 'Site parts', 'openbuilder' ),
				'items' => array(),
			),
			'dynamic' => array(
				'label' => __( 'Dynamic content', 'openbuilder' ),
				'items' => array(),
			),
			'blocks'  => array(
				'label' => __( 'Pages and blocks', 'openbuilder' ),
				'items' => array(),
			),
			'other'   => array(
				'label' => __( 'Other', 'openbuilder' ),
				'items' => array(),
			),
		);
		if ( ! class_exists( '\Elementor\Plugin' ) || empty( \Elementor\Plugin::$instance->documents ) ) {
			return array();
		}

		$known   = $this->new_template_types();
		$classes = \Elementor\Plugin::$instance->documents->get_document_types();
		$order   = array_merge( array_keys( $known ), array_diff( array_keys( $classes ), array_keys( $known ) ) );
		foreach ( $order as $type ) {
			if ( ! isset( $classes[ $type ] ) || 'not-supported' === $type ) {
				continue;
			}
			$class = $classes[ $type ];
			$props = $class::get_properties();
			if ( empty( $props['show_in_library'] ) && 'floating-buttons' !== $type ) {
				continue;
			}
			$info = isset( $known[ $type ] ) ? $known[ $type ] : array( 'other', 'widget', 'lavender', '' );
			// Elementor's own types get names from OpenBuilder's translations, so they
			// read right even when Elementor's language pack is not installed.
			$titles = array(
				'floating-buttons' => __( 'Floating Element', 'openbuilder' ),
				'page'             => __( 'Page', 'openbuilder' ),
				'container'        => __( 'Container', 'openbuilder' ),
				'e-div-block'      => __( 'Div Block', 'openbuilder' ),
				'e-flexbox'        => __( 'Flexbox', 'openbuilder' ),
				'e-grid'           => __( 'Grid', 'openbuilder' ),
				'e-form'           => __( 'Form', 'openbuilder' ),
			);
			$url    = $class::get_create_url();
			if ( ! $url ) {
				continue;
			}
			$groups[ $info[0] ]['items'][] = array(
				'type'        => $type,
				'title'       => isset( $titles[ $type ] ) ? $titles[ $type ] : $class::get_title(),
				'icon'        => $info[1],
				'tone'        => $info[2],
				'description' => $info[3],
				'url'         => $url,
			);
		}

		return array_filter(
			$groups,
			function ( $group ) {
				return ! empty( $group['items'] );
			}
		);
	}

	/**
	 * Template types shown on the Theme Builder screen, type => document class.
	 *
	 * @return array<string, string>
	 */
	public function document_types() {
		$types = \OpenBuilder\ThemeBuilder\Module::DOCUMENT_TYPES;
		if ( class_exists( \OpenBuilder\Widgets\Popups\Document::class ) && \Elementor\Plugin::$instance->documents->get_document_type( 'popup', false ) ) {
			$types['popup'] = \OpenBuilder\Widgets\Popups\Document::class;
		}

		// Loop items and the WooCommerce templates, when their modules registered them.
		$extra = array(
			'loop-item'       => \OpenBuilder\Widgets\Loop\Loop_Document::class,
			'product'         => \OpenBuilder\Widgets\Woo\Documents\Product::class,
			'product-archive' => \OpenBuilder\Widgets\Woo\Documents\Product_Archive::class,
		);
		foreach ( $extra as $type => $class ) {
			if ( class_exists( $class ) && \Elementor\Plugin::$instance->documents->get_document_type( $type, false ) ) {
				$types[ $type ] = $class;
			}
		}

		/**
		 * Filters the template types listed on the Theme Builder screen.
		 *
		 * @param array $types Type => document class.
		 */
		return apply_filters( 'openbuilder/theme_builder/document_types', $types );
	}
}
