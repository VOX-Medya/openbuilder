<?php
/**
 * Presentation-only suppression of Elementor Pro sales prompts.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Promotions;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Removes upsell prompts from the Elementor editor and admin screens.
 */
class Module {
	/** Register through the widget family loader. */
	public function register() {
		if ( defined( 'ELEMENTOR_PRO_VERSION' ) ) {
			return;
		}

		add_filter( 'elementor/editor/localize_settings', array( $this, 'editor_settings' ), PHP_INT_MAX );
		add_filter( 'elementor/editor/panel/get_pro_details', array( $this, 'panel_details' ), PHP_INT_MAX );
		add_filter( 'elementor/pro_setup_promotion/setup_state', array( $this, 'setup_state' ), PHP_INT_MAX );
		add_filter( 'elementor/atomic-widgets/controls', array( $this, 'atomic_controls' ), PHP_INT_MAX );
		add_filter( 'elementor/document/config', array( $this, 'document_config' ), PHP_INT_MAX );
		add_filter( 'elementor/editor-one/sidebar/config', array( $this, 'sidebar_config' ), PHP_INT_MAX );
		add_filter( 'elementor_one/upgrade_available', array( $this, 'upgrade_available' ), PHP_INT_MAX );
		add_filter( 'elementor/core/admin/homescreen', array( $this, 'home_screen' ), PHP_INT_MAX );
		add_filter( 'plugin_action_links_elementor/elementor.php', array( $this, 'action_links' ), PHP_INT_MAX );
		add_filter( 'elementor/admin/dashboard_overview_widget/footer_actions', array( $this, 'dashboard_actions' ), PHP_INT_MAX );
		add_action( 'admin_menu', array( $this, 'admin_menu' ), PHP_INT_MAX );
		add_action( 'init', array( $this, 'remove_notice_callbacks' ), PHP_INT_MAX );
		add_action( 'current_screen', array( $this, 'remove_notice_callbacks' ), PHP_INT_MAX );
		add_action( 'elementor/editor/after_enqueue_styles', array( $this, 'editor_assets' ) );
		add_action( 'elementor/editor/after_enqueue_scripts', array( $this, 'editor_assets' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'admin_assets' ), 100 );
		add_action( 'elementor/app/init', array( $this, 'admin_assets' ) );
		add_action( 'elementor/element/after_section_end', array( $this, 'clean_common_base' ), 20 );
	}

	/**
	 * The shared "common-base" control stack keeps the upgrade teasers that the feature modules
	 * remove from "common" and "common-optimized". Removes the same ones there.
	 *
	 * @param \Elementor\Controls_Stack $element Control stack.
	 */
	public function clean_common_base( $element ) {
		if ( ! is_object( $element ) || ! method_exists( $element, 'get_name' ) || 'common-base' !== $element->get_name() ) {
			return;
		}
		$controls = $element->get_controls();
		foreach ( array( 'display_conditions_pro', 'motion_effects_promotion_divider', 'mouse_effects_pro', 'scrolling_effects_pro', 'sticky_pro' ) as $id ) {
			if ( isset( $controls[ $id ] ) ) {
				$element->remove_control( $id );
			}
		}
	}

	/**
	 * This filter, unlike the copy-only promotion filters, has a visibility flag.
	 *
	 * @param mixed $details Details.
	 * @return mixed
	 */
	public function panel_details( $details ) {
		if ( ! defined( 'ELEMENTOR_PRO_VERSION' ) && is_array( $details ) ) {
			$details['show_banner'] = false;
		}
		return $details;
	}

	/**
	 * Hide the Pro installer/license banner, including its later REST refresh.
	 *
	 * @param mixed $state State.
	 * @return mixed
	 */
	public function setup_state( $state ) {
		return defined( 'ELEMENTOR_PRO_VERSION' ) ? $state : 'hidden';
	}

	/**
	 * Remove only atomic promotion controls; retain real controls and schemas.
	 *
	 * @param mixed $controls Controls.
	 * @return mixed
	 */
	public function atomic_controls( $controls ) {
		if ( defined( 'ELEMENTOR_PRO_VERSION' ) || ! is_array( $controls ) ) {
			return $controls;
		}
		$remaining = array();
		foreach ( $controls as $control ) {
			if ( $control instanceof \Elementor\Modules\Promotions\Controls\Atomic_Promotion_Control && in_array( $control->get_type(), array( 'attributes', 'display-conditions' ), true ) ) {
				continue;
			}
			if ( $control instanceof \Elementor\Modules\AtomicWidgets\Controls\Section ) {
				$control->set_items( $this->atomic_controls( $control->get_items() ) );
			}
			$remaining[] = $control;
		}
		return $remaining;
	}

	/**
	 * Preserve unsupported widget offers; remove only registered family names.
	 *
	 * @param mixed $settings Settings.
	 * @return mixed
	 */
	public function editor_settings( $settings ) {
		if ( defined( 'ELEMENTOR_PRO_VERSION' ) || ! is_array( $settings ) ) {
			return $settings;
		}
		// Elementor adds its own widget list to this one after the filter, straight from the feed. On a cold
		// cache that fetch returns the fresh data without the cache read filter; fetching it here first stores
		// it, so the later read is the filtered, cached copy.
		// Limitation: this relies on the cache write succeeding. Elementor (3.20 to 4.4.3) merges the feed into
		// the editor config after the last filter that sees that config ('elementor/editor/localize_settings'),
		// and there is no later hook to filter the final list. If the transient cannot be stored (a failing
		// persistent object cache), the merge reads the feed again unfiltered and withheld names can reach the
		// editor's promotionWidgets list. The registration guard in Widgets\Registry still keeps them from
		// being registered as placeholders.
		// Only for administrators, the users Elementor merges the feed for: anyone else must not trigger a remote request through this filter.
		if ( current_user_can( 'manage_options' ) && class_exists( '\\Elementor\\Api' ) && is_callable( array( '\\Elementor\\Api', 'get_promotion_widgets' ) ) ) {
			\Elementor\Api::get_promotion_widgets();
		}
		$settings['editingPanelStickyPromotion'] = array();
		unset( $settings['proSetupPromotion'] );
		$names = array_merge( \OpenBuilder\Widgets\Registry::widget_names(), \OpenBuilder\Widgets\Registry::withheld_widget_names() );
		if ( isset( $settings['promotionWidgets'] ) && is_array( $settings['promotionWidgets'] ) ) {
			$settings['promotionWidgets'] = array_values(
				array_filter(
					$settings['promotionWidgets'],
					static function ( $widget ) use ( $names ) {
						return ! is_array( $widget ) || ! isset( $widget['name'] ) || ! in_array( $widget['name'], $names, true );
					}
				)
			);
		}
		if ( isset( $settings['atomicWidgetPromotions'] ) && is_array( $settings['atomicWidgetPromotions'] ) ) {
			$settings['atomicWidgetPromotions'] = array_values(
				array_filter(
					$settings['atomicWidgetPromotions'],
					static function ( $promotion ) {
						return ! in_array( $promotion['type'] ?? '', array( 'atomic-form', 'collection-loop', 'atomic-carousel' ), true );
					}
				)
			);
		}
		if ( isset( $settings['initial_document'] ) && is_array( $settings['initial_document'] ) ) {
			$settings['initial_document'] = $this->document_config( $settings['initial_document'] );
		}
		return $settings;
	}

	/**
	 * Remove category sales links without removing their free or real widgets.
	 *
	 * @param mixed $config Configuration.
	 * @return mixed
	 */
	public function document_config( $config ) {
		if ( defined( 'ELEMENTOR_PRO_VERSION' ) || ! is_array( $config ) ) {
			return $config;
		}
		// Elementor filters an *additional* config then merges it recursively.
		// Null overrides a promotion; unsetting it here cannot remove the original.
		$categories = $config['panel']['elements_categories'] ?? \Elementor\Plugin::$instance->elements_manager->get_categories();
		foreach ( array( 'pro-elements', 'theme-elements', 'woocommerce-elements', 'theme-elements-single', 'single-elements', 'atomic-form' ) as $category ) {
			if ( isset( $categories[ $category ] ) ) {
				$config['panel']['elements_categories'][ $category ]['promotion'] = null;
			}
		}
		return $config;
	}

	/**
	 * Elementor explicitly supports a menu-only sidebar without the upgrade CTA.
	 *
	 * @param mixed $config Configuration.
	 * @return mixed
	 */
	public function sidebar_config( $config ) {
		if ( ! defined( 'ELEMENTOR_PRO_VERSION' ) && is_array( $config ) ) {
			$config['isMinimal'] = true;
		}
		return $config;
	}

	/**
	 * Prevent the bundled Elementor One upgrade submenu from being added.
	 *
	 * @param mixed $available Available.
	 * @return mixed
	 */
	public function upgrade_available( $available ) {
		return defined( 'ELEMENTOR_PRO_VERSION' ) ? $available : false;
	}

	/**
	 * Filter only identifiable Pro builder campaigns in the remote home sidebar.
	 *
	 * @param mixed $data Data.
	 * @return mixed
	 */
	public function home_screen( $data ) {
		if ( defined( 'ELEMENTOR_PRO_VERSION' ) || ! is_array( $data ) || ! isset( $data['sidebar_promotion_variants'] ) || ! is_array( $data['sidebar_promotion_variants'] ) ) {
			return $data;
		}
		$data['sidebar_promotion_variants'] = array_values(
			array_filter(
				$data['sidebar_promotion_variants'],
				static function ( $variant ) {
					$url = $variant['data']['cta']['url'] ?? $variant['data']['link'] ?? '';
					if ( ! is_string( $url ) ) {
						return true;
					}
					$host = wp_parse_url( $url, PHP_URL_HOST );
					$path = wp_parse_url( $url, PHP_URL_PATH );
					return 'go.elementor.com' !== $host || ! is_string( $path ) || ! preg_match( '~^/(?:pro/?$|go-pro-(?:wp-dash|home-screen|elementor-home|theme-builder|popup-builder|custom-code)(?:[-/]|$))~', $path );
				}
			)
		);
		return $data;
	}

	/**
	 * Keep settings and all other plugin actions.
	 *
	 * @param mixed $links Links.
	 * @return mixed
	 */
	public function action_links( $links ) {
		if ( ! defined( 'ELEMENTOR_PRO_VERSION' ) ) {
			unset( $links['go_pro'] );
		}
		return $links;
	}

	/**
	 * Keep recently edited posts, help links, and the rest of the dashboard.
	 *
	 * @param mixed $actions Actions.
	 * @return mixed
	 */
	public function dashboard_actions( $actions ) {
		if ( ! defined( 'ELEMENTOR_PRO_VERSION' ) ) {
			unset( $actions['go-pro'] );
		}
		return $actions;
	}

	/** Remove only known sales destinations, never functional feature menus. */
	public function admin_menu() {
		if ( defined( 'ELEMENTOR_PRO_VERSION' ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		global $submenu;
		foreach ( array_keys( (array) $submenu ) as $parent ) {
			foreach ( array( 'go_elementor_pro', 'elementor-one-upgrade' ) as $slug ) {
				remove_submenu_page( $parent, $slug );
			}
		}
	}

	/** Unhook only known marketing renderers, including dynamically created ones. */
	public function remove_notice_callbacks() {
		if ( defined( 'ELEMENTOR_PRO_VERSION' ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		global $wp_filter;
		$classes = array(
			'Elementor\\Modules\\Promotions\\Conversion_Banner',
			'Elementor\\Modules\\Promotions\\Pointers\\Birthday',
			'Elementor\\Modules\\Promotions\\Pointers\\Promotional_Pointer',
		);
		foreach ( array( 'current_screen', 'in_admin_header', 'admin_print_footer_scripts-index.php' ) as $hook ) {
			if ( empty( $wp_filter[ $hook ] ) ) {
				continue;
			}
			foreach ( $wp_filter[ $hook ]->callbacks as $priority => $callbacks ) {
				foreach ( $callbacks as $callback ) {
					$function = $callback['function'];
					if ( is_array( $function ) && is_object( $function[0] ) && in_array( get_class( $function[0] ), $classes, true ) ) {
						remove_action( $hook, $function, $priority );
					}
				}
			}
		}
	}

	/** Load editor overrides only for an authorized editor. */
	public function editor_assets() {
		if ( defined( 'ELEMENTOR_PRO_VERSION' ) || ! $this->can_edit() ) {
			return;
		}
		$this->enqueue_assets( 'editor' );
	}

	/** Load admin overrides only in WordPress admin for an authorized user. */
	public function admin_assets() {
		if ( defined( 'ELEMENTOR_PRO_VERSION' ) || ! is_admin() || ! ( current_user_can( 'manage_options' ) || current_user_can( 'edit_posts' ) ) ) {
			return;
		}
		$this->enqueue_assets( 'admin' );
	}

	/**
	 * Whether the current user can edit the post open in the editor.
	 *
	 * @return mixed
	 */
	private function can_edit() {
		$editor  = \Elementor\Plugin::$instance->editor;
		$post_id = $editor ? $editor->get_post_id() : 0;
		return $post_id ? current_user_can( 'edit_post', $post_id ) : current_user_can( 'edit_posts' );
	}

	/**
	 * WordPress escapes asset URLs; no HTML, user data, or state-changing endpoints.
	 *
	 * @param mixed $context Context.
	 */
	private function enqueue_assets( $context ) {
		wp_enqueue_style( 'openbuilder-promotions-' . $context, esc_url( \OpenBuilder\Support\Assets::src( 'assets/css/promotions-' . $context . '.css' ) ), array(), OPENBUILDER_VERSION );
		wp_enqueue_script( 'openbuilder-promotions', esc_url( \OpenBuilder\Support\Assets::src( 'assets/js/promotions-ui.js' ) ), array(), OPENBUILDER_VERSION, true );
	}
}
