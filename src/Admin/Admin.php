<?php
/**
 * Admin screens.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Admin;

use OpenBuilder\Environment;
use OpenBuilder\Modules;
use OpenBuilder\Support\Icons;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the OpenBuilder menu, assets and REST routes.
 */
class Admin {

	const SLUG = 'openbuilder';

	/**
	 * Post types whose list and edit screens are shown inside the OpenBuilder frame.
	 */
	const SHELL_POST_TYPES = array( 'elementor_snippet', 'elementor_font', 'elementor_icons' );

	/**
	 * Module registry.
	 *
	 * @var Modules
	 */
	private $modules;

	/**
	 * Screen hooks of our pages.
	 *
	 * @var string[]
	 */
	private $hooks = array();

	/**
	 * Constructor.
	 *
	 * @param Modules $modules Module registry.
	 */
	public function __construct( Modules $modules ) {
		$this->modules = $modules;
	}

	/**
	 * Hooks into WordPress.
	 */
	public function register() {
		Support_Card::register();
		Template_Translation::register();
		add_action( 'admin_menu', array( $this, 'register_menu' ), 30 );
		add_action( 'admin_menu', array( $this, 'finalize_menu' ), 999 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( OPENBUILDER_FILE ), array( $this, 'action_links' ) );
		add_filter( 'plugin_row_meta', array( $this, 'row_meta' ), 10, 2 );
		add_filter( 'admin_body_class', array( $this, 'body_class' ) );
		add_action( 'in_admin_header', array( $this, 'render_header' ) );
		add_action( 'current_screen', array( $this, 'empty_list_state' ) );
		add_action( 'current_screen', array( $this, 'library_tab_counts' ) );
		add_filter( 'openbuilder/admin/is_screen', array( $this, 'filter_is_screen' ) );
		// Late, so it replaces the rating request that Elementor prints at the default priority.
		add_filter( 'admin_footer_text', array( $this, 'footer_text' ), 99 );
		// Run after Elementor's library source adds elementor_library at priority 10.
		add_filter( 'elementor/editor-one/menu/elementor_post_types', array( $this, 'release_post_types' ), 100 );
		add_filter( 'parent_file', array( $this, 'parent_file' ), 100 );
		add_filter( 'submenu_file', array( $this, 'submenu_file' ), 100 );
	}

	/**
	 * Pages rendered by render_page(): slug => [title, capability, view].
	 *
	 * @return array
	 */
	private function pages() {
		$pages = array(
			self::SLUG => array( __( 'Dashboard', 'openbuilder' ), 'edit_posts', 'dashboard' ),
		);

		if ( $this->modules->is_active( 'theme-builder' ) ) {
			$pages[ self::SLUG . '-theme-builder' ] = array( __( 'Theme Builder', 'openbuilder' ), 'publish_posts', 'theme-builder' );
		}

		$pages[ self::SLUG . '-modules' ]   = array( __( 'Modules', 'openbuilder' ), 'manage_options', 'modules' );
		$pages[ self::SLUG . '-migration' ] = array( __( 'Migration', 'openbuilder' ), 'manage_options', 'migration' );

		return $pages;
	}

	/**
	 * Adds the top-level menu and core submenus.
	 */
	public function register_menu() {
		$this->hooks[] = add_menu_page(
			__( 'OpenBuilder', 'openbuilder' ),
			__( 'OpenBuilder', 'openbuilder' ),
			'edit_posts',
			self::SLUG,
			array( $this, 'render_page' ),
			$this->menu_icon(),
			58.6
		);

		foreach ( $this->pages() as $slug => $page ) {
			$this->hooks[] = add_submenu_page( self::SLUG, $page[0], $page[0], $page[1], $slug, array( $this, 'render_page' ) );
		}
	}

	/**
	 * Without the add-on, OpenBuilder owns the fonts, icons and custom code
	 * screens. Elementor's admin shell would otherwise claim them (its top bar,
	 * its menu highlighted, the list cut off), so they are left out of its list.
	 *
	 * @param array $post_types Post type => menu slugs.
	 * @return array
	 */
	public function release_post_types( $post_types ) {
		if ( defined( 'ELEMENTOR_PRO_VERSION' ) || ! is_array( $post_types ) ) {
			return $post_types;
		}
		unset( $post_types['elementor_font'], $post_types['elementor_icons'], $post_types['elementor_snippet'] );
		global $pagenow;
		// Release only the popup list, never Elementor's own Templates or editor.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only screen detection.
		$post_type = isset( $_GET['post_type'] ) ? sanitize_key( wp_unslash( $_GET['post_type'] ) ) : '';
		if ( 'edit.php' === $pagenow && 'elementor_library' === $post_type && $this->is_popups_list_screen() && $this->modules->is_active( 'popups' ) ) {
			unset( $post_types['elementor_library'] );
		}
		return $post_types;
	}

	/**
	 * Keep WordPress's menu selection with the owner of the OB layout.
	 *
	 * @param string $parent Parent menu slug.
	 * @return string
	 */
	public function parent_file( $parent ) {
		$screen = get_current_screen();
		return $screen && ( in_array( $screen->id, $this->hooks, true ) || $this->is_shell_screen( $screen ) ) ? self::SLUG : $parent;
	}

	/**
	 * Select the matching WordPress submenu on native post type lists too.
	 *
	 * @param string|null $submenu Submenu slug.
	 * @return string|null
	 */
	public function submenu_file( $submenu ) {
		$screen = get_current_screen();
		if ( ! $screen || ! $this->is_shell_screen( $screen ) ) {
			return $submenu;
		}
		if ( $this->is_submissions_screen( $screen ) || $this->is_asset_settings_screen( $screen ) ) {
			return $this->detect_nav_id( $screen );
		}
		if ( 'edit-elementor_library' === $screen->id ) {
			return \OpenBuilder\Widgets\Popups\Module::admin_url( true );
		}
		return 'edit.php?post_type=' . $screen->post_type;
	}

	/**
	 * Places OpenBuilder under Elementor and normalises the submenu order.
	 */
	public function finalize_menu() {
		$this->reposition_top_level();
		$this->register_extra_submenus();
		$this->reorder_submenus();
	}

	/**
	 * Moves the OpenBuilder top-level item to a free float key right after Elementor.
	 */
	private function reposition_top_level() {
		global $menu;

		if ( ! is_array( $menu ) ) {
			return;
		}

		$elementor_pos     = null;
		$elementor_home    = null;
		$elementor_classic = null;
		$openbuilder_pos   = null;
		$openbuilder_item  = null;

		foreach ( $menu as $position => $item ) {
			if ( ! is_array( $item ) || empty( $item[2] ) ) {
				continue;
			}
			if ( 'elementor-home' === $item[2] ) {
				$elementor_home = $position;
			} elseif ( 'elementor' === $item[2] ) {
				$elementor_classic = $position;
			} elseif ( self::SLUG === $item[2] ) {
				$openbuilder_pos  = $position;
				$openbuilder_item = $item;
			}
		}

		if ( null === $openbuilder_pos || null === $openbuilder_item ) {
			return;
		}

		// Prefer the visible Elementor 4.4 home menu, then the classic slug.
		$elementor_pos = null !== $elementor_home ? $elementor_home : $elementor_classic;
		if ( null === $elementor_pos ) {
			return;
		}

		$new_pos = (string) ( (float) $elementor_pos + 0.0001 );
		while ( isset( $menu[ $new_pos ] ) ) {
			$new_pos = (string) ( (float) $new_pos + 0.0001 );
		}

		unset( $menu[ $openbuilder_pos ] );
		$menu[ $new_pos ] = $openbuilder_item; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Reorders the admin menu through the documented $menu global.
	}

	/**
	 * Registers nav-only entries that have no dedicated registrar yet.
	 */
	private function register_extra_submenus() {
		if ( post_type_exists( 'elementor_font' ) && current_user_can( 'manage_options' ) ) {
			add_submenu_page(
				self::SLUG,
				__( 'Custom Fonts', 'openbuilder' ),
				__( 'Custom Fonts', 'openbuilder' ),
				'manage_options',
				'edit.php?post_type=elementor_font'
			);
		}

		if ( post_type_exists( 'elementor_icons' ) && current_user_can( 'manage_options' ) ) {
			add_submenu_page(
				self::SLUG,
				__( 'Custom Icons', 'openbuilder' ),
				__( 'Custom Icons', 'openbuilder' ),
				'manage_options',
				'edit.php?post_type=elementor_icons'
			);
		}
	}

	/**
	 * Reorders OpenBuilder submenus to the product feature order.
	 */
	private function reorder_submenus() {
		global $submenu;

		if ( empty( $submenu[ self::SLUG ] ) || ! is_array( $submenu[ self::SLUG ] ) ) {
			return;
		}

		$desired = $this->submenu_slug_order();
		$by_slug = array();

		foreach ( $submenu[ self::SLUG ] as $item ) {
			if ( empty( $item[2] ) ) {
				continue;
			}
			$by_slug[ $this->normalize_menu_slug( $item[2] ) ] = $item;
		}

		// Prefer the friendlier label for form submissions.
		$submissions_key = $this->normalize_menu_slug( 'openbuilder-submissions' );
		if ( isset( $by_slug[ $submissions_key ] ) ) {
			$by_slug[ $submissions_key ][0] = __( 'Form Submissions', 'openbuilder' );
		}

		$ordered = array();
		$used    = array();
		foreach ( $desired as $slug ) {
			$key = $this->normalize_menu_slug( $slug );
			if ( isset( $by_slug[ $key ] ) ) {
				$ordered[]    = $by_slug[ $key ];
				$used[ $key ] = true;
			}
		}

		// Keep Settings / Tools (or any unknown item) after the known list.
		foreach ( $by_slug as $key => $item ) {
			if ( isset( $used[ $key ] ) ) {
				continue;
			}
			$title = isset( $item[0] ) ? wp_strip_all_tags( $item[0] ) : '';
			$slug  = isset( $item[2] ) ? (string) $item[2] : '';
			if ( preg_match( '/settings|tools/i', $title . ' ' . $slug ) ) {
				$ordered[]    = $item;
				$used[ $key ] = true;
			}
		}
		foreach ( $by_slug as $key => $item ) {
			if ( ! isset( $used[ $key ] ) ) {
				$ordered[] = $item;
			}
		}

		$submenu[ self::SLUG ] = $ordered; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Reorders the admin submenu through the documented $submenu global.
	}

	/**
	 * Preferred submenu slug order.
	 *
	 * @return string[]
	 */
	private function submenu_slug_order() {
		$order = array( self::SLUG );

		if ( $this->modules->is_active( 'theme-builder' ) ) {
			$order[] = self::SLUG . '-theme-builder';
		}
		if ( $this->modules->is_active( 'popups' ) && $this->modules->is_active( 'theme-builder' ) && class_exists( '\OpenBuilder\Widgets\Popups\Module' ) ) {
			$order[] = \OpenBuilder\Widgets\Popups\Module::admin_url( true );
		}
		if ( $this->modules->is_active( 'custom-code' ) ) {
			$order[] = 'edit.php?post_type=elementor_snippet';
		}
		if ( $this->modules->is_active( 'forms' ) ) {
			$order[] = 'openbuilder-submissions';
		}
		if ( post_type_exists( 'elementor_font' ) ) {
			$order[] = 'edit.php?post_type=elementor_font';
		}
		if ( post_type_exists( 'elementor_icons' ) ) {
			$order[] = 'edit.php?post_type=elementor_icons';
		}
		$order[] = self::SLUG . '-asset-settings';

		$order[] = self::SLUG . '-modules';
		$order[] = self::SLUG . '-migration';

		return $order;
	}

	/**
	 * Normalises a menu slug for comparison (strip domain, decode, lower).
	 *
	 * @param string $slug Menu slug or URL.
	 * @return string
	 */
	private function normalize_menu_slug( $slug ) {
		$slug = rawurldecode( (string) $slug );
		$slug = preg_replace( '#^https?://[^/]+/wp-admin/#', '', $slug );
		$slug = preg_replace( '#^admin\.php\?page=#', '', $slug );
		return $slug;
	}

	/**
	 * Menu icon as a data URI, built from the bundled logo icon.
	 *
	 * @return string
	 */
	private function menu_icon() {
		$svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="#a7aaad"><path d="M16.75 2.5 18 5l2.5 1.25L18 7.5 16.75 10 15.5 7.5 13 6.25 15.5 5z"/><path opacity=".55" d="M8.5 6 10.4 10l4 1.9-4 1.9L8.5 18l-1.9-4.2L2.5 11.9l4.1-1.9z"/><path d="M17.5 14l1 2 2 1-2 1-1 2-1-2-2-1 2-1z"/></svg>';
		return 'data:image/svg+xml;base64,' . base64_encode( $svg ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Menu icon data URI.
	}

	/**
	 * Settings link on the plugins screen.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public function action_links( $links ) {
		array_unshift(
			$links,
			sprintf( '<a href="%s">%s</a>', esc_url( admin_url( 'admin.php?page=' . self::SLUG ) ), esc_html__( 'Dashboard', 'openbuilder' ) )
		);
		return $links;
	}

	/**
	 * Marks our screens so the stylesheet can scope itself.
	 *
	 * @param string $classes Body classes.
	 * @return string
	 */
	public function body_class( $classes ) {
		$screen = get_current_screen();
		if ( ! $screen ) {
			return $classes;
		}
		if ( in_array( $screen->id, $this->hooks, true ) ) {
			$classes .= ' openbuilder-admin';
		} elseif ( $this->is_shell_screen( $screen ) ) {
			$classes .= ' openbuilder-admin openbuilder-admin--shell';
			if ( 'edit' === $screen->base ) {
				$classes .= ' openbuilder-admin--list';
			} elseif ( 'post' === $screen->base ) {
				$classes .= ' openbuilder-admin--edit';
			}
		}
		return $classes;
	}

	/**
	 * Loads CSS and JS on our pages and CPT shells.
	 *
	 * @param string $hook Screen hook.
	 */
	public function enqueue( $hook ) {
		$screen   = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		$our_page = in_array( $hook, $this->hooks, true );
		$shell    = $screen && $this->is_shell_screen( $screen );

		if ( ! $our_page && ! $shell ) {
			return;
		}

		wp_enqueue_style( 'openbuilder-admin', \OpenBuilder\Support\Assets::src( 'assets/css/admin.css' ), array(), OPENBUILDER_VERSION );

		if ( $our_page || $shell ) {
			wp_register_script( 'openbuilder-conditions-picker', \OpenBuilder\Support\Assets::src( 'assets/js/conditions-picker.js' ), array( 'wp-i18n' ), OPENBUILDER_VERSION, true );
			wp_enqueue_script( 'openbuilder-admin', \OpenBuilder\Support\Assets::src( 'assets/js/admin.js' ), array( 'wp-api-fetch', 'wp-i18n', 'openbuilder-conditions-picker' ), OPENBUILDER_VERSION, true );
			wp_set_script_translations( 'openbuilder-admin', 'openbuilder', OPENBUILDER_PATH . 'languages' );

			$config = array(
				'restNamespace' => 'openbuilder/v1',
				'adminUrl'      => admin_url(),
				'mode'          => Environment::is_elementor_loaded() ? Environment::mode() : '',
			);

			$compat = \OpenBuilder\Plugin::instance()->compat();
			if ( $compat && $compat->has_theme_builder() && class_exists( '\OpenBuilder\ThemeBuilder\Module' ) ) {
				$config['conditions'] = \OpenBuilder\ThemeBuilder\Module::instance()->get_conditions_manager()->get_conditions_config();
			}

			wp_add_inline_script( 'openbuilder-admin', 'window.openBuilderConfig = ' . wp_json_encode( $config ) . ';', 'before' );
		}
	}

	/**
	 * Whether this is one of our screens: our own pages or a shell screen.
	 *
	 * @param \WP_Screen|null $screen Screen.
	 * @return bool
	 */
	public function is_openbuilder_screen( $screen ) {
		return $screen && ( in_array( $screen->id, $this->hooks, true ) || $this->is_shell_screen( $screen ) );
	}

	/**
	 * Empty state of the list screens: replaces WordPress's bare "No posts found."
	 * text, which the list table prints from the post type labels.
	 *
	 * @param \WP_Screen $screen Current screen.
	 */
	public function empty_list_state( $screen ) {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only screen detection.
		if ( ! $screen || 'edit' !== $screen->base || ! $this->is_shell_screen( $screen ) || isset( $_GET['s'] ) || isset( $_GET['post_status'] ) || isset( $_GET['m'] ) ) {
			return;
		}
		// phpcs:enable
		$nav_id = $this->detect_nav_id( $screen );
		$texts  = $this->list_texts();
		$type   = get_post_type_object( $screen->post_type );
		if ( ! isset( $texts[ $nav_id ] ) || ! $type ) {
			return;
		}
		$url = 'popups' === $nav_id ? '' : admin_url( 'post-new.php?post_type=' . $screen->post_type );
		if ( 'popups' === $nav_id ) {
			$context = new ViewContext( $this->modules, $nav_id, $this->pages() );
			$url     = $context->theme_builder_active() ? $context->create_url( 'popup' ) : '';
		}
		$can                     = current_user_can( $type->cap->create_posts );
		$html                    = Empty_State::get(
			array(
				'icon'  => $texts[ $nav_id ][0],
				'title' => $texts[ $nav_id ][1],
				'text'  => $texts[ $nav_id ][2],
				'label' => $url && $can ? $texts[ $nav_id ][3] : '',
				'url'   => $url,
			)
		);
		$type->labels->not_found = $html;
		// Elementor renames the template library labels per tab on all_admin_notices, after
		// this runs, which replaced the empty state with a bare "No Popups found" line.
		add_action(
			'all_admin_notices',
			function () use ( $type, $html ) {
				$type->labels->not_found = $html;
			},
			20
		);
	}

	/**
	 * On a template library tab (popups and the like), the status links and the WPML
	 * language links count only that tab's templates, not the whole library.
	 *
	 * @param \WP_Screen $screen Current screen.
	 */
	public function library_tab_counts( $screen ) {
		$type = self::library_tab_type( $screen );
		if ( '' === $type ) {
			return;
		}
		add_filter( 'views_edit-elementor_library', array( $this, 'filter_library_views' ), 20 );
		add_filter( 'wpml_language_filter_extra_conditions_snippet', array( $this, 'filter_wpml_count_snippet' ) );
	}

	/**
	 * Template type of the library tab on screen, or ''.
	 *
	 * @param \WP_Screen|null $screen Screen.
	 * @return string
	 */
	public static function library_tab_type( $screen ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only screen detection.
		$type = isset( $_GET['elementor_library_type'] ) ? sanitize_key( wp_unslash( $_GET['elementor_library_type'] ) ) : '';
		if ( ! $screen || 'edit' !== $screen->base || 'elementor_library' !== $screen->post_type || ! taxonomy_exists( 'elementor_library_type' ) ) {
			return '';
		}
		return $type;
	}

	/**
	 * Status counts of one template type: status => count, plus 'all' and 'mine'.
	 *
	 * @param string $type Template type.
	 * @return array<string,int>
	 */
	public static function library_type_counts( $type ) {
		$posts  = get_posts(
			array(
				'post_type'        => 'elementor_library',
				'post_status'      => array_values( get_post_stati( array( 'show_in_admin_status_list' => true ) ) ),
				'posts_per_page'   => -1,
				'suppress_filters' => false, // The list itself follows the WPML or Polylang admin language.
				'no_found_rows'    => true,
				'tax_query'        => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
					array(
						'taxonomy' => 'elementor_library_type',
						'field'    => 'slug',
						'terms'    => $type,
					),
				),
			)
		);
		$all    = get_post_stati( array( 'show_in_admin_all_list' => true ) );
		$counts = array(
			'all'  => 0,
			'mine' => 0,
		);
		foreach ( $posts as $post ) {
			$counts[ $post->post_status ] = ( isset( $counts[ $post->post_status ] ) ? $counts[ $post->post_status ] : 0 ) + 1;
			if ( in_array( $post->post_status, $all, true ) ) {
				++$counts['all'];
				if ( get_current_user_id() === (int) $post->post_author ) {
					++$counts['mine'];
				}
			}
		}
		return $counts;
	}

	/**
	 * Rewrites the numbers in the status links for the library tab on screen.
	 *
	 * @param array $views Status links.
	 * @return array
	 */
	public function filter_library_views( $views ) {
		$type = self::library_tab_type( get_current_screen() );
		if ( '' === $type ) {
			return $views;
		}
		$counts = self::library_type_counts( $type );
		foreach ( $views as $key => $html ) {
			$count = isset( $counts[ $key ] ) ? $counts[ $key ] : 0;
			if ( 0 === $count && 'all' !== $key ) {
				unset( $views[ $key ] );
				continue;
			}
			$views[ $key ] = preg_replace( '/\(\s*[\d.,\s]+\)/u', '(' . number_format_i18n( $count ) . ')', $html, 1 );
		}
		return $views;
	}

	/**
	 * WPML counts posts per language with its own SQL; on a library tab only that tab's templates count.
	 *
	 * @param string $snippet SQL that WPML appends to the count query.
	 * @return string
	 */
	public function filter_wpml_count_snippet( $snippet ) {
		global $wpdb;
		$type = self::library_tab_type( function_exists( 'get_current_screen' ) ? get_current_screen() : null );
		if ( '' === $type ) {
			return $snippet;
		}
		$only = $wpdb->prepare(
			" AND p.ID IN ( SELECT tr.object_id FROM {$wpdb->term_relationships} tr JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id JOIN {$wpdb->terms} te ON te.term_id = tt.term_id WHERE tt.taxonomy = 'elementor_library_type' AND te.slug = %s ) ",
			$type
		);
		return $only . $snippet;
	}

	/**
	 * Empty state texts and button labels of the list screens: nav id => icon, title, text, button.
	 *
	 * @return array
	 */
	private function list_texts() {
		return array(
			'custom-code'  => array( 'code', __( 'No snippets yet', 'openbuilder' ), __( 'Custom code adds scripts and styles to the head or body of your pages, on the pages you choose.', 'openbuilder' ), __( 'Add snippet', 'openbuilder' ) ),
			'custom-fonts' => array( 'edit', __( 'No custom fonts yet', 'openbuilder' ), __( 'Upload your own font files and pick them in the editor next to the built-in fonts.', 'openbuilder' ), __( 'Add a font', 'openbuilder' ) ),
			'custom-icons' => array( 'star', __( 'No icon sets yet', 'openbuilder' ), __( 'Upload an icon set to use it in icon widgets, buttons and lists.', 'openbuilder' ), __( 'Add an icon set', 'openbuilder' ) ),
			'popups'       => array( 'popup', __( 'No popups yet', 'openbuilder' ), __( 'Popups show a message, a form or an offer when a visitor does something on your pages.', 'openbuilder' ), __( 'Add popup', 'openbuilder' ) ),
		);
	}

	/**
	 * Footer line of our screens, instead of Elementor's rating request.
	 *
	 * @param string $text Footer text.
	 * @return string
	 */
	public function footer_text( $text ) {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $this->is_openbuilder_screen( $screen ) ) {
			return $text;
		}
		$thanks = esc_html__( 'Thank you for building with OpenBuilder.', 'openbuilder' );
		$url    = self::donate_url();
		if ( '' === $url ) {
			return $thanks;
		}
		return sprintf(
			'%1$s · <a href="%2$s" target="_blank" rel="noopener noreferrer">%3$s</a>',
			$thanks,
			esc_url( $url ),
			esc_html__( 'Support the project', 'openbuilder' ) . ' ♥'
		);
	}

	/**
	 * Address of the donation page, empty when donation links are switched off.
	 *
	 * @return string
	 */
	public static function donate_url() {
		$url = defined( 'OPENBUILDER_DONATE_URL' ) ? (string) OPENBUILDER_DONATE_URL : '';
		/**
		 * Filters the donation page address. Return an empty string to hide every donation link.
		 *
		 * @param string $url Address.
		 */
		$url = (string) apply_filters( 'openbuilder/donate_url', $url );

		return 0 === strpos( $url, 'https://' ) ? esc_url_raw( $url ) : '';
	}

	/**
	 * Address the author's name links to, empty when switched off.
	 *
	 * @return string
	 */
	public static function author_url() {
		$url = defined( 'OPENBUILDER_AUTHOR_URL' ) ? (string) OPENBUILDER_AUTHOR_URL : '';
		/**
		 * Filters the address the author's name links to. Return an empty string for plain text.
		 *
		 * @param string $url Address.
		 */
		$url = (string) apply_filters( 'openbuilder/author_url', $url );

		return 0 === strpos( $url, 'https://' ) ? esc_url_raw( $url ) : '';
	}

	/**
	 * Adds "Support the project" under OpenBuilder's description on the Plugins screen.
	 *
	 * @param string[] $meta Links under the description.
	 * @param string   $file Plugin file.
	 * @return string[]
	 */
	public function row_meta( $meta, $file ) {
		if ( plugin_basename( OPENBUILDER_FILE ) !== $file ) {
			return $meta;
		}
		// WordPress takes the author link from the plugin header; follow OPENBUILDER_AUTHOR_URL instead.
		$author = self::author_url();
		if ( '' !== $author ) {
			foreach ( $meta as $index => $item ) {
				$meta[ $index ] = preg_replace( '/<a ([^>]*)href="[^"]*"([^>]*)>Mehmet Aksoy<\/a>/', '<a $1href="' . esc_url( $author ) . '"$2>Mehmet Aksoy</a>', (string) $item );
			}
		}
		// WordPress prints the author link without a target: open outside links in a new tab.
		foreach ( $meta as $index => $item ) {
			$meta[ $index ] = preg_replace( '/<a (?![^>]*\btarget=)(?![^>]*\bclass="[^"]*thickbox)([^>]*\bhref="https?:\/\/[^"]*")/', '<a target="_blank" rel="noopener noreferrer" $1', (string) $item );
		}
		$url = self::donate_url();
		if ( '' !== $url ) {
			$meta[] = sprintf(
				'<a href="%1$s" target="_blank" rel="noopener noreferrer">%2$s</a>',
				esc_url( $url ),
				esc_html__( 'Support the project', 'openbuilder' ) . ' ♥'
			);
		}
		return $meta;
	}

	/**
	 * Lets list columns of other modules know they are drawn on an OpenBuilder screen.
	 *
	 * @param bool $is_screen Default.
	 * @return bool
	 */
	public function filter_is_screen( $is_screen ) {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		return $this->is_openbuilder_screen( $screen ) ? true : $is_screen;
	}

	/**
	 * Prints the page header on every OpenBuilder screen, our own and the WordPress list and edit screens.
	 */
	public function render_header() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $this->is_openbuilder_screen( $screen ) ) {
			return;
		}

		Icons::print_sprite();
		Page_Header::render( $this->header_args( $screen ) );
	}

	/**
	 * Title, description and actions of the header of a screen.
	 *
	 * @param \WP_Screen $screen Screen.
	 * @return array
	 */
	private function header_args( $screen ) {
		$nav_id = in_array( $screen->id, $this->hooks, true ) ? $this->current_page_slug() : $this->detect_nav_id( $screen );
		$pages  = $this->pages();
		$ctx    = new ViewContext( $this->modules, $nav_id, $pages );
		$args   = array(
			'title'       => 'OpenBuilder',
			'description' => '',
			'actions'     => array(),
		);
		foreach ( $ctx->nav_items() as $item ) {
			if ( $item['id'] === $nav_id ) {
				$args['title']       = $item['label'];
				$args['description'] = isset( $item['description'] ) ? $item['description'] : '';
				break;
			}
		}

		switch ( $nav_id ) {
			case 'openbuilder':
				$tb_cap = isset( $pages[ self::SLUG . '-theme-builder' ] ) ? $pages[ self::SLUG . '-theme-builder' ][1] : 'publish_posts';
				if ( current_user_can( $tb_cap ) && $ctx->theme_builder_active() && $this->modules->is_active( 'theme-builder' ) ) {
					$args['actions'][] = array(
						'label'   => __( 'Open the Theme Builder', 'openbuilder' ),
						'url'     => $ctx->url( 'openbuilder-theme-builder' ),
						'primary' => true,
					);
				}
				break;
			case 'openbuilder-theme-builder':
				if ( $ctx->theme_builder_active() ) {
					if ( $ctx->new_template_choices() ) {
						$args['actions'][] = array(
							'label'   => __( 'Add new template', 'openbuilder' ),
							'icon'    => 'add',
							'primary' => true,
							'attrs'   => array( 'data-ob-new-template' => '' ),
						);
					}
				}
				break;
			case 'openbuilder-migration':
				$args['actions'][] = array(
					'label'   => \OpenBuilder\Migration\Scanner::last_report() ? __( 'Scan again', 'openbuilder' ) : __( 'Scan my site', 'openbuilder' ),
					'primary' => true,
					'icon'    => 'refresh',
					'attrs'   => array( 'data-run-scan' => '' ),
				);
				break;
			case 'openbuilder-asset-settings':
				$args['description'] = __( 'Connect your font projects and icon kits.', 'openbuilder' );
				$args['actions'][]   = array(
					'label'   => __( 'Save changes', 'openbuilder' ),
					'primary' => true,
					'attrs'   => array(
						'type' => 'submit',
						'form' => 'ob-asset-settings-form',
					),
				);
				break;
			case 'popups':
				$url = $ctx->theme_builder_active() ? $ctx->create_url( 'popup' ) : '';
				if ( $url ) {
					$args['actions'][] = array(
						'label'   => __( 'Add popup', 'openbuilder' ),
						'url'     => $url,
						'primary' => true,
					);
				}
				break;
			case 'custom-code':
			case 'custom-fonts':
			case 'custom-icons':
				$args['actions'] = $this->post_type_actions( $screen );
				break;
		}

		/**
		 * Filters the header of an OpenBuilder admin screen.
		 *
		 * @param array  $args   title, description and actions.
		 * @param string $nav_id Screen id of the OpenBuilder navigation.
		 */
		$args = apply_filters( 'openbuilder/admin/page_header', $args, $nav_id );

		if ( 'post' === $screen->base && ! empty( $screen->post_type ) ) {
			// Add and edit screens: the form has its own publish button, so the header leads back to the list.
			$args['actions'] = array(
				array(
					'label' => __( 'Back to the list', 'openbuilder' ),
					'url'   => admin_url( 'edit.php?post_type=' . $screen->post_type ),
				),
			);
		}
		return $args;
	}

	/**
	 * The "add new" button of a post type list.
	 *
	 * @param \WP_Screen $screen Screen.
	 * @return array
	 */
	private function post_type_actions( $screen ) {
		$type = $screen->post_type ? get_post_type_object( $screen->post_type ) : null;
		if ( ! $type || 'edit' !== $screen->base || ! current_user_can( $type->cap->create_posts ) ) {
			return array();
		}
		$texts = $this->list_texts();
		$label = isset( $texts[ $this->detect_nav_id( $screen ) ] ) ? $texts[ $this->detect_nav_id( $screen ) ][3] : __( 'Add new', 'openbuilder' );
		return array(
			array(
				'label'   => $label,
				'url'     => admin_url( 'post-new.php?post_type=' . $screen->post_type ),
				'primary' => true,
			),
		);
	}

	/**
	 * Slug of the OpenBuilder page that is being shown.
	 *
	 * @return string
	 */
	private function current_page_slug() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only page routing.
		$slug = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : self::SLUG;
		return isset( $this->pages()[ $slug ] ) ? $slug : self::SLUG;
	}

	/**
	 * Whether the current screen gets the injected left nav shell.
	 *
	 * @param \WP_Screen $screen Screen.
	 * @return bool
	 */
	private function is_shell_screen( $screen ) {
		if ( ! $screen || in_array( $screen->id, $this->hooks, true ) ) {
			return false;
		}

		if ( $this->is_submissions_screen( $screen ) || $this->is_asset_settings_screen( $screen ) ) {
			return true;
		}

		if ( 'edit-elementor_snippet' === $screen->id ) {
			return $this->modules->is_active( 'custom-code' );
		}
		if ( 'edit-elementor_font' === $screen->id || 'edit-elementor_icons' === $screen->id ) {
			return true;
		}
		if ( 'edit-elementor_library' === $screen->id ) {
			return $this->is_popups_list_screen() && $this->modules->is_active( 'popups' );
		}

		// The add and edit screens of the same post types, so the frame does not change between list and form.
		if ( 'post' === $screen->base && in_array( $screen->post_type, self::SHELL_POST_TYPES, true ) ) {
			return 'elementor_snippet' !== $screen->post_type || $this->modules->is_active( 'custom-code' );
		}

		return false;
	}

	/**
	 * Form submissions admin screen.
	 *
	 * @param \WP_Screen|null $screen Screen.
	 * @return bool
	 */
	private function is_submissions_screen( $screen ) {
		return $screen && false !== strpos( $screen->id, 'openbuilder-submissions' );
	}

	/**
	 * Font and icon integration settings, registered by the assets module.
	 *
	 * @param \WP_Screen|null $screen Screen.
	 * @return bool
	 */
	private function is_asset_settings_screen( $screen ) {
		return $screen && 'openbuilder_page_openbuilder-asset-settings' === $screen->id;
	}

	/**
	 * Popup template list (Elementor library filtered to popups).
	 *
	 * @return bool
	 */
	private function is_popups_list_screen() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only screen detection.
		$type = isset( $_GET['elementor_library_type'] ) ? sanitize_key( wp_unslash( $_GET['elementor_library_type'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only screen detection.
		$tabs = isset( $_GET['tabs_group'] ) ? sanitize_key( wp_unslash( $_GET['tabs_group'] ) ) : '';
		return 'popup' === $type || 'popup' === $tabs;
	}

	/**
	 * Nav item id for the current shell screen.
	 *
	 * @param \WP_Screen $screen Screen.
	 * @return string
	 */
	private function detect_nav_id( $screen ) {
		if ( $this->is_asset_settings_screen( $screen ) ) {
			return 'openbuilder-asset-settings';
		}
		if ( $this->is_submissions_screen( $screen ) ) {
			return 'openbuilder-submissions';
		}
		if ( 'elementor_snippet' === $screen->post_type ) {
			return 'custom-code';
		}
		if ( 'elementor_font' === $screen->post_type ) {
			return 'custom-fonts';
		}
		if ( 'elementor_icons' === $screen->post_type ) {
			return 'custom-icons';
		}
		if ( 'edit-elementor_library' === $screen->id && $this->is_popups_list_screen() ) {
			return 'popups';
		}
		return self::SLUG;
	}

	/**
	 * Renders the current page.
	 */
	public function render_page() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only page routing.
		$slug  = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : self::SLUG;
		$pages = $this->pages();
		if ( ! isset( $pages[ $slug ] ) ) {
			$slug = self::SLUG;
		}

		if ( ! current_user_can( $pages[ $slug ][1] ) ) {
			wp_die( esc_html__( 'You do not have permission to view this page.', 'openbuilder' ) );
		}

		$view    = $pages[ $slug ][2];
		$context = new ViewContext( $this->modules, $slug, $pages );

		Icons::print_sprite();
		echo '<div class="ob-app">';
		$context->render( $view );
		echo '</div>';
	}
}
