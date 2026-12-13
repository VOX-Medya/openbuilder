<?php
/**
 * My account widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Woo;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The store's account area with tab names, layout and an optional dashboard
 * template from the widget. In the editor every tab is printed and switched
 * by script.
 */
class My_Account extends Base {

	/**
	 * Saved widget name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'woocommerce-my-account';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'My Account', 'openbuilder' );
	}

	/**
	 * Icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-my-account';
	}

	/**
	 * Style handles.
	 *
	 * @return string[]
	 */
	public function get_style_depends(): array {
		return array( 'widget-woocommerce-my-account' );
	}

	/**
	 * Script handles.
	 *
	 * @return string[]
	 */
	public function get_script_depends(): array {
		return array( 'ob-woo-pages' );
	}

	/**
	 * Tab names from the widget's tabs repeater.
	 *
	 * @param array $items Menu items.
	 * @return array
	 */
	public function modify_menu_items( $items ) {
		$tabs = $this->get_settings_for_display( 'tabs' );
		if ( ! empty( $tabs ) ) {
			foreach ( $tabs as $tab ) {
				if ( isset( $tab['tab_name'] ) && isset( $tab['field_key'] ) && isset( $items[ $tab['field_key'] ] ) ) {
					$items[ $tab['field_key'] ] = $tab['tab_name'];
				}
			}
		}
		return $items;
	}

	/**
	 * Account links point at the page holding the widget.
	 *
	 * @return string
	 */
	public function account_page_permalink() {
		return get_permalink();
	}

	/**
	 * After logging out, come back to the page holding the widget.
	 *
	 * @param string $redirect Store redirect URL.
	 * @return string
	 */
	public function logout_redirect_url( $redirect ) {
		return $redirect . '?elementor_wc_logout=true&elementor_my_account_redirect=' . esc_url( get_permalink() );
	}

	/**
	 * Prints the account area.
	 */
	protected function render() {
		$custom_dashboard = $this->has_custom_template() && 'dashboard' === $this->get_current_endpoint();

		add_action( 'woocommerce_account_navigation', array( $this, 'account_navigation' ), 1 );
		add_filter( 'woocommerce_account_menu_items', array( $this, 'modify_menu_items' ), 10, 2 );
		add_action( 'woocommerce_account_content', array( $this, 'before_account_content' ), 2 );
		add_action( 'woocommerce_account_content', array( $this, 'after_account_content' ), 95 );
		add_filter( 'woocommerce_get_myaccount_page_permalink', array( $this, 'account_page_permalink' ), 10, 1 );
		add_filter( 'woocommerce_logout_default_redirect_url', array( $this, 'logout_redirect_url' ), 10, 1 );
		add_filter( 'woocommerce_is_account_page', '__return_true' );

		if ( $custom_dashboard ) {
			remove_action( 'woocommerce_account_content', 'woocommerce_account_content', 10 );
			add_action( 'woocommerce_account_content', array( $this, 'display_custom_template' ), 10 );
		}

		if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
			$this->render_editor();
		} else {
			$this->render_site();
		}

		// The navigation and content wrapper hooks stay attached for the rest of
		// the request, as saved pages were built with that behaviour.
		remove_filter( 'woocommerce_account_menu_items', array( $this, 'modify_menu_items' ), 10 );
		remove_filter( 'woocommerce_get_myaccount_page_permalink', array( $this, 'account_page_permalink' ), 10 );
		remove_filter( 'woocommerce_logout_default_redirect_url', array( $this, 'logout_redirect_url' ), 10 );
		remove_filter( 'woocommerce_is_account_page', '__return_true' );

		if ( $custom_dashboard ) {
			remove_action( 'woocommerce_account_content', array( $this, 'display_custom_template' ), 10 );
			add_action( 'woocommerce_account_content', 'woocommerce_account_content', 10 );
		}
	}

	/**
	 * Account pages, keyed by endpoint, with the value passed to each endpoint.
	 *
	 * @return array
	 */
	private function get_account_pages() {
		$pages = array(
			'dashboard'    => '',
			'orders'       => '',
			'downloads'    => '',
			'edit-address' => '',
		);

		foreach ( WC()->payment_gateways->get_available_payment_gateways() as $gateway ) {
			if ( $gateway->supports( 'add_payment_method' ) || $gateway->supports( 'tokenization' ) ) {
				$pages['payment-methods']    = '';
				$pages['add-payment-method'] = '';
				break;
			}
		}

		$pages['edit-account'] = '';

		$recent = wc_get_orders(
			array(
				'limit'   => 1,
				'orderby' => 'date',
				'order'   => 'DESC',
			)
		);
		if ( ! empty( $recent ) ) {
			$pages['view-order'] = $recent[0]->get_id();
		}

		return $pages;
	}

	/**
	 * The account page being viewed ('' when none can be told).
	 *
	 * @return string
	 */
	private function get_current_endpoint() {
		global $wp_query;
		foreach ( array_keys( $this->get_account_pages() ) as $page ) {
			if ( isset( $wp_query->query[ $page ] ) ) {
				return $page;
			}
		}
		return isset( $wp_query->query_vars['page'] ) ? 'dashboard' : '';
	}

	/**
	 * Site output: the store's account shortcode in a tab wrapper.
	 */
	private function render_site() {
		$endpoint = $this->get_current_endpoint();
		$custom   = ( 'dashboard' === $endpoint && $this->has_custom_template() && is_user_logged_in() ) ? 'e-my-account-tab__dashboard--custom' : '';
		echo '<div class="e-my-account-tab e-my-account-tab__' . sanitize_html_class( $endpoint ) . ' ' . esc_attr( $custom ) . '">';
		?>
			<?php echo do_shortcode( '[woocommerce_my_account]' ); ?>
		</div>
		<?php
	}

	/**
	 * Editor output: one navigation and the content of every tab.
	 */
	private function render_editor() {
		$custom = ( $this->has_custom_template() && is_user_logged_in() ) ? 'e-my-account-tab__dashboard--custom' : '';
		echo '<div class="e-my-account-tab e-my-account-tab__dashboard ' . esc_attr( $custom ) . '">';
		?>
			<div class="woocommerce">
			<?php
			if ( 'horizontal' === $this->get_settings_for_display( 'tabs_layout' ) ) {
				?>
				<div class="e-wc-account-tabs-nav">
					<?php wc_get_template( 'myaccount/navigation.php' ); ?>
				</div>
				<?php
			} else {
				wc_get_template( 'myaccount/navigation.php' );
			}

			global $wp_query;
			$pages = $this->get_account_pages();
			foreach ( $pages as $page => $value ) {
				foreach ( array_keys( $pages ) as $other ) {
					unset( $wp_query->query_vars[ $other ] );
				}
				$wp_query->query_vars[ $page ] = $value;

				$wrapper = $this->get_content_wrapper_class( 'editor', $page );
				?>
				<div class="woocommerce-MyAccount-content" <?php echo $page ? 'e-my-account-page="' . esc_attr( $page ) . '"' : ''; ?>>
					<div class="<?php echo sanitize_html_class( $wrapper ); ?>">
						<?php
						if ( 'dashboard' !== $page ) {
							do_action( 'woocommerce_account_' . $page . '_endpoint', $value );
						} elseif ( $this->has_custom_template() ) {
							$this->display_custom_template();
						} else {
							wc_get_template( 'myaccount/dashboard.php', array( 'current_user' => get_user_by( 'id', get_current_user_id() ) ) );
						}
						?>
					</div>
				</div>
			<?php } ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Horizontal tabs print their own navigation (the vertical one is hidden by CSS).
	 */
	public function account_navigation() {
		if ( 'horizontal' === $this->get_settings_for_display( 'tabs_layout' ) ) {
			?>
			<div class="e-wc-account-tabs-nav">
				<?php wc_get_template( 'myaccount/navigation.php' ); ?>
			</div>
			<?php
		}
	}

	/**
	 * Whether a template replaces the dashboard text.
	 *
	 * @return bool
	 */
	public function has_custom_template() {
		return 0 < $this->get_dashboard_template_id();
	}

	/**
	 * Class of the box around the tab content; "-no-data" when there are no orders or downloads to list.
	 *
	 * @param string $context 'frontend' or 'editor'.
	 * @param string $page    Editor tab.
	 * @return string
	 */
	private function get_content_wrapper_class( $context, $page = '' ) {
		global $wp_query;
		$user_id   = get_current_user_id();
		$orders    = wc_get_customer_order_count( $user_id );
		$downloads = count( wc_get_customer_available_downloads( $user_id ) );
		$class     = 'woocommerce-MyAccount-content-wrapper';

		if ( 'frontend' === $context ) {
			$empty = ( 0 === $orders && isset( $wp_query->query_vars['orders'] ) ) || ( 0 === $downloads && isset( $wp_query->query_vars['downloads'] ) );
		} else {
			$empty = ( 0 === $orders && 'orders' === $page ) || ( 0 === $downloads && 'downloads' === $page );
		}

		return $empty ? $class . '-no-data' : $class;
	}

	/**
	 * Opens the content box.
	 */
	public function before_account_content() {
		echo '<div class="' . sanitize_html_class( $this->get_content_wrapper_class( 'frontend' ) ) . '">';
	}

	/**
	 * Closes the content box.
	 */
	public function after_account_content() {
		echo '</div>';
	}

	/**
	 * Template id chosen for the dashboard, 0 when none.
	 *
	 * @return int
	 */
	public function get_dashboard_template_id() {
		$s = $this->get_settings_for_display();
		if ( isset( $s['customize_dashboard_check'] ) && 'yes' === $s['customize_dashboard_check'] && isset( $s['customize_dashboard_select'] ) ) {
			return intval( $s['customize_dashboard_select'] );
		}
		return 0;
	}

	/**
	 * Prints the dashboard template and the dashboard hooks.
	 */
	public function display_custom_template() {
		$id = $this->get_dashboard_template_id();
		if ( 0 < $id ) {
			echo do_shortcode( '[elementor-template id="' . $id . '"]' );
			do_action( 'woocommerce_account_dashboard' );
			do_action( 'woocommerce_before_my_account' );
			do_action( 'woocommerce_after_my_account' );
		}
	}
}
