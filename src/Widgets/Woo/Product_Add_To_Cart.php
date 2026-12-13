<?php
/**
 * Product add to cart widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Woo;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The store's add to cart form of the current product.
 */
class Product_Add_To_Cart extends Base {

	/**
	 * Saved widget name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'woocommerce-product-add-to-cart';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Add To Cart', 'openbuilder' );
	}

	/**
	 * Style handles.
	 *
	 * @return string[]
	 */
	public function get_style_depends(): array {
		return array( 'widget-woocommerce-product-add-to-cart' );
	}

	/**
	 * Script handles: keeps a loop item's quantity box and its AJAX button in step.
	 *
	 * @return string[]
	 */
	public function get_script_depends(): array {
		return array( 'ob-woo-pages' );
	}

	/**
	 * Prints the form.
	 */
	protected function render() {
		global $product;
		$product = $this->get_product(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited,WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- WooCommerce template global, set on purpose.
		if ( ! $product ) {
			return;
		}

		add_action( 'woocommerce_before_add_to_cart_quantity', array( $this, 'open_holder' ), 95 );
		add_action( 'woocommerce_before_add_to_cart_button', array( $this, 'open_holder' ), 5 );
		add_action( 'woocommerce_after_add_to_cart_button', array( $this, 'close_holder' ), 5 );
		?>

		<div class="elementor-add-to-cart elementor-product-<?php echo esc_attr( $product->get_type() ); ?>">
			<?php
			if ( $this->in_loop_item() ) {
				$this->render_loop_form();
			} else {
				woocommerce_template_single_add_to_cart();
			}
			?>
		</div>

		<?php
		remove_action( 'woocommerce_before_add_to_cart_quantity', array( $this, 'open_holder' ), 95 );
		remove_action( 'woocommerce_before_add_to_cart_button', array( $this, 'open_holder' ), 5 );
		remove_action( 'woocommerce_after_add_to_cart_button', array( $this, 'close_holder' ), 5 );
	}

	/**
	 * Inside a loop item template, or a collection loop iteration.
	 *
	 * @return bool
	 */
	private function in_loop_item() {
		$document = \Elementor\Plugin::$instance->documents->get_current();
		return ( $document && 'loop-item' === $document->get_type() ) || \OpenBuilder\Widgets\Atomic\Loop_Context::is_active();
	}

	/**
	 * Quantity limits for the loop form.
	 *
	 * @return array
	 */
	private function loop_quantity_args() {
		global $product;

		$args = array(
			'min_value'   => apply_filters( 'woocommerce_quantity_input_min', $product->get_min_purchase_quantity(), $product ),
			'max_value'   => apply_filters( 'woocommerce_quantity_input_max', $product->get_max_purchase_quantity(), $product ),
			'input_value' => $product->get_min_purchase_quantity(),
			'classes'     => array( 'input-text', 'qty', 'text' ),
		);

		if ( 'no' === get_option( 'woocommerce_enable_ajax_add_to_cart' ) ) {
			$args['min_value']   = $product->get_min_purchase_quantity();
			$args['input_value'] = $product->get_min_purchase_quantity();
			$args['classes'][]   = 'disabled';
		}

		return $args;
	}

	/**
	 * Compact form used inside loop items.
	 */
	private function render_loop_form() {
		global $product;
		$args = $this->loop_quantity_args();
		?>
		<div class="e-loop-add-to-cart-form-container">
			<form class="cart e-loop-add-to-cart-form">
				<?php
				$this->open_holder();

				if ( 'simple' === $product->get_type() && 'yes' === $this->get_settings_for_display( 'show_quantity' ) ) {
					woocommerce_quantity_input( $args );
				}
				woocommerce_template_loop_add_to_cart( array( 'quantity' => $args['min_value'] ) );

				$this->close_holder();
				?>
			</form>
		</div>
		<?php
	}

	/**
	 * Whether the current hook should add the quantity and button box.
	 *
	 * @return bool
	 */
	private function wants_holder() {
		global $product;

		if ( ! in_array( $this->get_settings_for_display( 'layout' ), array( 'auto', 'stacked' ), true ) ) {
			return false;
		}

		switch ( current_action() ) {
			case 'woocommerce_before_add_to_cart_quantity':
				return in_array( $product->get_type(), array( 'simple', 'variable' ), true );
			case 'woocommerce_before_add_to_cart_button':
				return in_array( $product->get_type(), array( 'grouped', 'external' ), true );
			default:
				return true;
		}
	}

	/**
	 * Opens the box around quantity and button.
	 */
	public function open_holder() {
		if ( $this->wants_holder() ) {
			?>
		<div class="e-atc-qty-button-holder">
			<?php
		}
	}

	/**
	 * Closes the box.
	 */
	public function close_holder() {
		if ( $this->wants_holder() ) {
			?>
		</div>
			<?php
		}
	}
}
