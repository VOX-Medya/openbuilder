<?php
/**
 * Store-wide hooks of the WooCommerce family.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Woo;

use Elementor\Plugin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Site settings tab, styled notices, the purchase summary page, the checkout
 * login, store AJAX refreshes of the cart and checkout widgets and the
 * account logout redirect.
 */
class Store_Hooks {

	/**
	 * AJAX action of the checkout widget's login box.
	 */
	const LOGIN_ACTION = 'openbuilder_woocommerce_checkout_login_user';

	/**
	 * Option holding the purchase summary page (same name saved sites use).
	 */
	const SUMMARY_OPTION = 'elementor_woocommerce_purchase_summary_page_id';

	/**
	 * Notice types styled in the site settings.
	 *
	 * @var array|null
	 */
	private $notice_elements;

	/**
	 * Hooks in.
	 */
	public function register() {
		add_action( 'elementor/kit/register_tabs', array( $this, 'register_kit_tab' ), 1 );
		foreach ( array( 'woocommerce_cart_page_id', 'woocommerce_checkout_page_id', 'woocommerce_myaccount_page_id', 'woocommerce_terms_page_id' ) as $option ) {
			add_action(
				'update_option_' . $option,
				function ( $old, $value ) use ( $option ) {
					Plugin::$instance->kits_manager->update_kit_settings_based_on_option( $option, $value );
				},
				10,
				2
			);
		}

		add_filter( 'body_class', array( $this, 'notice_body_classes' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'notice_styles' ) );

		add_action( 'wp_ajax_' . self::LOGIN_ACTION, array( $this, 'checkout_login' ) );
		add_action( 'wp_ajax_nopriv_' . self::LOGIN_ACTION, array( $this, 'checkout_login' ) );
		add_filter( 'openbuilder/frontend/settings', array( $this, 'frontend_settings' ) );

		add_action( 'woocommerce_checkout_update_order_review', array( $this, 'load_widget_before_store_ajax' ) );
		add_action( 'woocommerce_before_calculate_totals', array( $this, 'load_widget_before_store_ajax' ) );

		$action = isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- routing only.
		if ( 'elementor' === $action && is_admin() ) {
			add_action( 'init', array( $this, 'editor_store_includes' ), 5 );
		}
		if ( ( 'elementor' === $action && is_admin() ) || 'elementor_ajax' === $action || isset( $_REQUEST['elementor-preview'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- routing only.
			// The checkout widget shows in the editor even with an empty cart.
			add_filter( 'woocommerce_checkout_redirect_empty_cart', '__return_false', 5 );
		}
		add_action( 'elementor/editor/before_enqueue_scripts', array( $this, 'editor_cart' ) );

		$wc_ajax = isset( $_REQUEST['wc-ajax'] ) ? sanitize_key( wp_unslash( $_REQUEST['wc-ajax'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- routing only.
		if ( 'get_refreshed_fragments' === $wc_ajax ) {
			add_filter( 'woocommerce_add_to_cart_fragments', array( $this, 'products_fragments' ) );
			add_filter( 'woocommerce_add_to_cart_fragments', array( $this, 'empty_cart_fragments' ) );
		}

		add_filter( 'elementor/widgets/wordpress/widget_args', array( $this, 'wordpress_widget_class' ), 10, 2 );
		add_action( 'init', array( $this, 'account_logout' ), 5 );
		add_action( 'wp', array( $this, 'define_checkout_on_summary_page' ) );
		add_filter( 'woocommerce_get_endpoint_url', array( $this, 'order_received_url' ), 10, 3 );

		add_filter( 'woocommerce_rest_prepare_system_status', array( $this, 'system_status_pages' ), 10, 1 );

		$messages = array(
			'woocommerce_shipping_may_be_available_html'  => 'woocommerce-shipping-may-be-available-html e-checkout-message e-cart-content',
			'woocommerce_shipping_not_enabled_on_cart_html' => 'woocommerce-shipping-not_enabled-on-cart-html e-checkout-message e-cart-content',
			'woocommerce_shipping_estimate_html'          => 'woocommerce-shipping-estimate-html e-checkout-message e-cart-content',
			'woocommerce_cart_no_shipping_available_html' => 'woocommerce-cart-no-shipping-available-html e-checkout-message e-cart-content',
			'woocommerce_no_available_payment_methods_message' => 'woocommerce-no-available-payment-methods-message e-description',
			'woocommerce_no_shipping_available_html'      => 'woocommerce-no-shipping-available-html e-checkout-message',
		);
		foreach ( $messages as $filter => $classes ) {
			add_filter(
				$filter,
				function ( $html ) use ( $classes ) {
					return '<span class="' . $classes . '">' . $html . '</span>';
				}
			);
		}
	}

	/**
	 * Adds the store tab to the site settings.
	 *
	 * @param \Elementor\Core\Kits\Documents\Kit $kit Kit.
	 */
	public function register_kit_tab( $kit ) {
		$kit->register_tab( 'settings-woocommerce', Settings\Site_Settings::class );
	}

	/**
	 * Notice types chosen in the site settings.
	 *
	 * @return array
	 */
	private function notice_elements() {
		if ( null === $this->notice_elements ) {
			$kit                   = Plugin::$instance->kits_manager->get_active_kit_for_frontend();
			$elements              = $kit ? $kit->get_settings_for_display( 'woocommerce_notices_elements' ) : array();
			$this->notice_elements = ! empty( $elements ) ? (array) $elements : array();
		}
		return $this->notice_elements;
	}

	/**
	 * Whether the styled notices stylesheet and body classes apply.
	 *
	 * @return bool
	 */
	private function styled_notices() {
		$active  = in_array( 'woocommerce/woocommerce.php', (array) apply_filters( 'active_plugins', get_option( 'active_plugins' ) ), true );
		$preview = isset( $_GET['elementor-preview'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
		if ( ! $active ) {
			return false;
		}
		if ( $preview ) {
			return true;
		}
		return count( $this->notice_elements() ) > 0 && ! is_admin();
	}

	/**
	 * `e-wc-<type>-notice` body classes for the styled notice types.
	 *
	 * @param array $classes Body classes.
	 * @return array
	 */
	public function notice_body_classes( $classes ) {
		if ( $this->styled_notices() ) {
			foreach ( $this->notice_elements() as $element ) {
				$classes[] = 'e-' . str_replace( '_', '-', $element ) . '-notice';
			}
		}
		return $classes;
	}

	/**
	 * Stylesheet of the styled notices.
	 */
	public function notice_styles() {
		if ( $this->styled_notices() ) {
			wp_enqueue_style( 'e-woocommerce-notices', \OpenBuilder\Support\Assets::src( 'assets/css/widgets/woocommerce-notices.css' ), array(), OPENBUILDER_VERSION );
		}
	}

	/**
	 * Login action name for the checkout script.
	 *
	 * @param array $settings Front end settings.
	 * @return array
	 */
	public function frontend_settings( $settings ) {
		$settings['woocommerce']['checkout_login_action'] = self::LOGIN_ACTION;
		return $settings;
	}

	/**
	 * Logs a customer in from the checkout widget's login box.
	 */
	public function checkout_login() {
		$nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
		$valid = wp_verify_nonce( $nonce, 'woocommerce-login' );
		// Log out only after the nonce passed, so a forged request cannot end someone's session.
		if ( $valid && is_user_logged_in() ) {
			wp_logout();
		}

		if ( ! $valid ) {
			$error = sprintf(
				/* translators: 1: opening strong tag, 2: closing strong tag. */
				esc_html__( '%1$sError:%2$s The security check failed. Please reload the page and try again.', 'openbuilder' ),
				'<strong>',
				'</strong>'
			);
		} else {
			$user  = wp_signon(
				array(
					'user_login'    => isset( $_POST['username'] ) ? trim( sanitize_user( wp_unslash( $_POST['username'] ) ) ) : '',
					'user_password' => isset( $_POST['password'] ) ? wp_unslash( $_POST['password'] ) : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- passwords are not sanitized.
					'remember'      => ! empty( $_POST['remember'] ),
				),
				is_ssl()
			);
			$error = is_wp_error( $user ) ? $user->get_error_message() : '';
		}

		if ( $error ) {
			wc_add_notice( $error, 'error' );
			wp_send_json(
				array(
					'logged_in' => false,
					'message'   => wc_print_notices( true ),
				)
			);
		}
		wp_send_json( array( 'logged_in' => true ) );
	}

	/**
	 * Before the store refreshes the order review or the cart totals by AJAX,
	 * hook in the widget that printed them, so the refresh keeps its markup.
	 */
	public function load_widget_before_store_ajax() {
		$wc_ajax = isset( $_GET['wc-ajax'] ) ? sanitize_key( wp_unslash( $_GET['wc-ajax'] ) ) : '';
		if ( ! in_array( $wc_ajax, array( 'update_order_review', 'update_shipping_method' ), true ) ) {
			return;
		}
		check_ajax_referer( 'update_order_review' === $wc_ajax ? 'update-order-review' : 'update-shipping-method', 'security' );

		$page_id   = 0;
		$widget_id = '';
		if ( ! empty( $_POST['post_data'] ) ) {
			parse_str( html_entity_decode( wp_unslash( $_POST['post_data'] ) ), $post_data ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- parsed, values sanitized below.
			if ( isset( $post_data['_wp_http_referer'] ) ) {
				$query = is_string( $post_data['_wp_http_referer'] ) ? wp_parse_url( esc_url_raw( $post_data['_wp_http_referer'] ), PHP_URL_QUERY ) : '';
				if ( $query ) {
					parse_str( $query, $vars );
					$page_id   = isset( $vars['elementorPageId'] ) ? absint( $vars['elementorPageId'] ) : 0;
					$widget_id = isset( $vars['elementorWidgetId'] ) ? sanitize_key( $vars['elementorWidgetId'] ) : '';
				}
			}
		}
		if ( ! $page_id ) {
			$page_id = url_to_postid( wp_get_referer() );
		}
		if ( ! $page_id ) {
			return;
		}

		$document = Plugin::$instance->documents->get_doc_for_frontend( $page_id );
		if ( ! $document ) {
			return;
		}

		$GLOBALS['post'] = get_post( $page_id ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- widgets read the page.
		setup_postdata( $GLOBALS['post'] );

		$data = false;
		if ( $widget_id ) {
			$data = \Elementor\Utils::find_element_recursive( $document->get_elements_data(), $widget_id );
		} else {
			Plugin::$instance->db->iterate_data(
				$document->get_elements_data(),
				function ( $element ) use ( &$data ) {
					if ( ! $data && isset( $element['widgetType'] ) && in_array( $element['widgetType'], array( 'woocommerce-cart', 'woocommerce-checkout-page' ), true ) ) {
						$data = $element;
					}
					return $element;
				}
			);
		}

		if ( $data ) {
			$widget = Plugin::$instance->elements_manager->create_element_instance( $data );
			if ( $widget && method_exists( $widget, 'add_render_hooks' ) ) {
				$widget->add_render_hooks();
			}
		}
	}

	/**
	 * Store front end functions in the editor.
	 */
	public function editor_store_includes() {
		if ( method_exists( WC(), 'frontend_includes' ) ) {
			WC()->frontend_includes();
		}
	}

	/**
	 * A cart object in the editor, for the cart widgets.
	 */
	public function editor_cart() {
		if ( is_a( WC()->cart, 'WC_Cart' ) ) {
			return;
		}
		$session_class = apply_filters( 'woocommerce_session_handler', 'WC_Session_Handler' );
		WC()->session  = new $session_class();
		WC()->session->init();
		WC()->cart     = new \WC_Cart();
		WC()->customer = new \WC_Customer( get_current_user_id(), true );
	}

	/**
	 * Fragments refreshing the related / up-sell / cross-sell product grids after a cart change.
	 *
	 * @param array $fragments Fragments.
	 * @return array
	 */
	public function products_fragments( $fragments ) {
		if ( 0 === WC()->cart->get_cart_contents_count() ) {
			$fragments['div.elementor-widget-container .woocommerce .cross-sells']     = '<div class="cross-sells"></div>';
			$fragments['div.elementor-widget-container .woocommerce section.up-sells'] = '<section class="up-sells upsells products"></section>';
			return $fragments;
		}

		$document = Plugin::$instance->documents->get( url_to_postid( wp_get_referer() ) );
		if ( ! $document ) {
			return $fragments;
		}

		Plugin::$instance->db->iterate_data(
			$document->get_elements_data(),
			function ( $element ) use ( &$fragments ) {
				if ( isset( $element['widgetType'] ) && 'woocommerce-products' === $element['widgetType'] ) {
					$settings = isset( $element['settings'] ) ? $element['settings'] : array();
					$type     = isset( $settings['query_post_type'] ) ? $settings['query_post_type'] : '';
					switch ( $type ) {
						case 'related_products':
							$content = Classes\Linked_Products::related( $settings );
							break;
						case 'upsells':
							$content = Classes\Linked_Products::upsells( $settings );
							break;
						case 'cross_sells':
							$content = Classes\Linked_Products::cross_sells( $settings );
							break;
						default:
							$content = null;
					}
					if ( $content ) {
						$fragments[ 'div.elementor-element-' . $element['id'] . ' div.elementor-widget-container' ] = '<div class="elementor-widget-container">' . $content . '</div>';
					}
				}
				return $element;
			}
		);

		return $fragments;
	}

	/**
	 * When the cart is emptied, the cart widget's "empty cart" template replaces it.
	 *
	 * @param array $fragments Fragments.
	 * @return array
	 */
	public function empty_cart_fragments( $fragments ) {
		if ( 0 !== WC()->cart->get_cart_contents_count() ) {
			return $fragments;
		}
		$document = Plugin::$instance->documents->get( url_to_postid( wp_get_referer() ) );
		if ( ! $document ) {
			return $fragments;
		}
		Plugin::$instance->db->iterate_data(
			$document->get_elements_data(),
			function ( $element ) use ( &$fragments ) {
				$s = isset( $element['settings'] ) ? $element['settings'] : array();
				if ( isset( $element['widgetType'] ) && 'woocommerce-cart' === $element['widgetType'] && isset( $s['additional_template_switch'] ) && 'active' === $s['additional_template_switch'] && ! empty( $s['additional_template_select'] ) && 0 < (int) $s['additional_template_select'] ) {
					$fragments[ 'div.elementor-element-' . $element['id'] . ' .elementor-widget-container' ] = '<div class="elementor-widget-container">' . do_shortcode( '[elementor-template id="' . (int) $s['additional_template_select'] . '"]' ) . '</div>';
				}
				return $element;
			}
		);
		return $fragments;
	}

	/**
	 * Store sidebar widgets keep their own class around their output.
	 *
	 * @param array                       $args   Widget args.
	 * @param \Elementor\Widget_WordPress $widget Wrapper widget.
	 * @return array
	 */
	public function wordpress_widget_class( $args, $widget ) {
		$instance = $widget->get_widget_instance();
		if ( ! empty( $instance->widget_cssclass ) ) {
			$args['before_widget'] .= '<div class="' . $instance->widget_cssclass . '">';
			$args['after_widget']  .= '</div>';
		}
		return $args;
	}

	/**
	 * Logout link of the account widget: log out and return to the widget's page.
	 */
	public function account_logout() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- the nonce is checked here.
		$logout = isset( $_REQUEST['elementor_wc_logout'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['elementor_wc_logout'] ) ) : '';
		$nonce  = isset( $_REQUEST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['_wpnonce'] ) ) : '';
		if ( $logout && $nonce && wp_verify_nonce( $nonce, 'customer-logout' ) ) {
			$redirect = isset( $_REQUEST['elementor_my_account_redirect'] ) ? esc_url_raw( wp_unslash( $_REQUEST['elementor_my_account_redirect'] ) ) : home_url();
			wp_logout();
			wp_safe_redirect( $redirect );
			exit;
		}
		// phpcs:enable
	}

	/**
	 * The purchase summary page counts as a checkout page.
	 */
	public function define_checkout_on_summary_page() {
		$page_id = get_option( self::SUMMARY_OPTION );
		if ( $page_id && intval( $page_id ) === get_queried_object_id() && ! defined( 'WOOCOMMERCE_CHECKOUT' ) ) {
			define( 'WOOCOMMERCE_CHECKOUT', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- WooCommerce's own constant, defined so checkout code paths run as on a real checkout page.
		}
	}

	/**
	 * "Order received" links go to the purchase summary page when one is set.
	 *
	 * @param string $url      Endpoint URL.
	 * @param string $endpoint Endpoint.
	 * @param string $value    Endpoint value (order id).
	 * @return string
	 */
	public function order_received_url( $url, $endpoint, $value ) {
		$received = get_option( 'woocommerce_checkout_order_received_endpoint', 'order-received' );
		if ( $received === $endpoint ) {
			$page_id = get_option( self::SUMMARY_OPTION );
			$order   = $page_id ? wc_get_order( $value ) : false;
			if ( $order ) {
				$url = trailingslashit( trailingslashit( trailingslashit( get_permalink( $page_id ) ) . $received ) . $order->get_id() );
			}
		}
		return $url;
	}

	/**
	 * Store status report: a store page built with our widget counts as having its shortcode.
	 *
	 * @param \WP_REST_Response $response Status response.
	 * @return \WP_REST_Response
	 */
	public function system_status_pages( $response ) {
		$widgets = array(
			'Cart'       => 'woocommerce-cart',
			'Checkout'   => 'woocommerce-checkout-page',
			'My account' => 'woocommerce-my-account',
		);
		if ( empty( $response->data['pages'] ) || ! is_array( $response->data['pages'] ) ) {
			return $response;
		}
		foreach ( $response->data['pages'] as $index => $page ) {
			if ( empty( $page['page_name'] ) || empty( $page['page_id'] ) || ! isset( $widgets[ $page['page_name'] ] ) ) {
				continue;
			}
			if ( isset( $page['shortcode_present'] ) && false !== $page['shortcode_present'] ) {
				continue;
			}
			$document = Plugin::$instance->documents->get( $page['page_id'] );
			if ( ! $document || ! $document->is_built_with_elementor() ) {
				continue;
			}
			if ( false !== strpos( (string) get_post_meta( $page['page_id'], '_elementor_data', true ), $widgets[ $page['page_name'] ] ) ) {
				$response->data['pages'][ $index ]['shortcode_present'] = true;
			}
		}
		return $response;
	}
}
