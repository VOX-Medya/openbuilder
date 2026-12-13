<?php
/**
 * Purchase summary widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Woo;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The store's "order received" page for the order in the URL, with texts
 * from the widget. The editor previews the latest (or a chosen) order.
 */
class Purchase_Summary extends Base {

	/**
	 * Order shown in the editor.
	 *
	 * @var int|null
	 */
	private $order_id = null;

	/**
	 * Key of the order shown in the editor.
	 *
	 * @var string|null
	 */
	private $order_key = null;

	/**
	 * Saved widget name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'woocommerce-purchase-summary';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Purchase Summary', 'openbuilder' );
	}

	/**
	 * Icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-purchase-summary';
	}

	/**
	 * Search keywords.
	 *
	 * @return string[]
	 */
	public function get_keywords() {
		return array( 'woocommerce', 'summary', 'thank you', 'confirmation', 'purchase' );
	}

	/**
	 * Style handles.
	 *
	 * @return string[]
	 */
	public function get_style_depends(): array {
		return array( 'widget-woocommerce-purchase-summary' );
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
	 * Store texts replaced by the widget's texts.
	 *
	 * @return array
	 */
	protected function get_gettext_modifications() {
		$s    = $this->get_settings_for_display();
		$text = function ( $key ) use ( $s ) {
			return isset( $s[ $key ] ) ? $s[ $key ] : '';
		};
		return array(
			'Order number:'    => $text( 'payment_details_number' ),
			'Date:'            => $text( 'payment_details_date' ),
			'Email:'           => $text( 'payment_details_email' ),
			'Total:'           => $text( 'payment_details_total' ),
			'Payment method:'  => $text( 'payment_details_payment' ),
			'Our bank details' => $text( 'bank_details_text' ),
			'Order details'    => $text( 'order_summary_text' ),
			'Billing address'  => $text( 'billing_details_text' ),
			'Shipping address' => $text( 'shipping_details_text' ),
			'Downloads'        => $text( 'downloads_text' ),
		);
	}

	/**
	 * Confirmation message from the widget.
	 *
	 * @param string $text Store text.
	 * @return string
	 */
	public function order_received_text( $text ) {
		$message = $this->get_settings_for_display( 'confirmation_message_text' );
		return null === $message ? $text : $message;
	}

	/**
	 * Order id for the store's thank you template in the editor.
	 *
	 * @return int|null
	 */
	public function get_preview_order_id() {
		return $this->order_id;
	}

	/**
	 * Order key for the store's thank you template in the editor.
	 *
	 * @return string|null
	 */
	public function get_preview_order_key() {
		return $this->order_key;
	}

	/**
	 * Prints the order summary.
	 */
	protected function render() {
		$elementor = \Elementor\Plugin::$instance;
		$preview   = $this->is_order_preview( $elementor );

		if ( $preview ) {
			$this->set_preview_order();
			add_filter( 'woocommerce_thankyou_order_id', array( $this, 'get_preview_order_id' ) );
			add_filter( 'woocommerce_thankyou_order_key', array( $this, 'get_preview_order_key' ) );
			// The store loads these on template_redirect, which a widget refresh skips.
			WC()->payment_gateways();
			WC()->shipping();
		}

		add_filter( 'gettext', array( $this, 'filter_gettext' ), 20, 3 );
		add_filter( 'woocommerce_thankyou_order_received_text', array( $this, 'order_received_text' ) );

		global $wp;
		if ( isset( $wp->query_vars['order-received'] ) && wc_get_order( intval( $wp->query_vars['order-received'] ) ) ) {
			echo do_shortcode( '[woocommerce_checkout]' );
		} elseif ( $preview ) {
			?>
		<div class="woocommerce-error" role="alert">
			<?php echo esc_html__( 'You need at least one WooCommerce order to preview the order here.', 'openbuilder' ); ?>
		</div>
			<?php
		}

		remove_filter( 'gettext', array( $this, 'filter_gettext' ), 20 );
		remove_filter( 'woocommerce_thankyou_order_received_text', array( $this, 'order_received_text' ) );

		if ( $preview ) {
			remove_filter( 'woocommerce_thankyou_order_id', array( $this, 'get_preview_order_id' ) );
			remove_filter( 'woocommerce_thankyou_order_key', array( $this, 'get_preview_order_key' ) );
		}
	}

	/**
	 * Whether the widget should show a preview order instead of the visitor's own.
	 *
	 * The editor and the Elementor preview already check edit rights. The plain
	 * WordPress `?preview=true` flag does not: anyone can add it to a public page,
	 * so there the visitor must also be allowed to manage orders.
	 *
	 * @param \Elementor\Plugin $elementor Elementor instance.
	 * @return bool
	 */
	protected function is_order_preview( $elementor ) {
		if ( $elementor->editor->is_edit_mode() || $elementor->preview->is_preview_mode() ) {
			return true;
		}
		return is_preview() && current_user_can( 'edit_shop_orders' );
	}

	/**
	 * Picks the order to preview: the chosen one, or the latest.
	 */
	private function set_preview_order() {
		$order = false;
		if ( 'custom-order' === $this->get_settings_for_display( 'preview_order_type' ) ) {
			$order = wc_get_order( $this->get_settings_for_display( 'preview_order_custom' ) );
		}
		if ( ! $order ) {
			$latest = wc_get_orders(
				array(
					'limit'   => 1,
					'orderby' => 'date',
					'order'   => 'DESC',
					'return'  => 'ids',
				)
			);
			if ( isset( $latest[0] ) ) {
				$order = wc_get_order( $latest[0] );
			}
		}
		if ( $order ) {
			global $wp;
			$wp->set_query_var( 'order-received', $order->get_id() );
			$this->order_id  = $order->get_id();
			$this->order_key = $order->get_order_key();
		}
	}
}
