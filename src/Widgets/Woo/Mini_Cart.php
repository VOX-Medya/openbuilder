<?php
/**
 * Mini cart contents and the menu cart's cart fragments.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Woo;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Hooks of the menu cart widget: our mini cart template, the subtotal and
 * counter fragments the store sends after a cart change, and an AJAX action
 * that re-renders every menu cart toggle of the page's documents.
 */
class Mini_Cart {

	/**
	 * AJAX action and nonce action of the fragments request.
	 */
	const ACTION = 'openbuilder_menu_cart_fragments';

	/**
	 * Option of saved sites, never written here: `yes` replaces the store's mini
	 * cart template everywhere, `no` leaves the store's template everywhere.
	 * Without it only the menu cart widget shows our template.
	 */
	const OPTION = 'elementor_use_mini_cart_template';

	/**
	 * Hooks in.
	 */
	public function register() {
		if ( 'yes' === get_option( self::OPTION, 'no' ) ) {
			add_filter( 'woocommerce_locate_template', array( $this, 'locate_template' ), 10, 3 );
		}
		add_filter( 'woocommerce_add_to_cart_fragments', array( $this, 'count_fragments' ) );
		add_action( 'wp_ajax_' . self::ACTION, array( $this, 'ajax_fragments' ) );
		add_action( 'wp_ajax_nopriv_' . self::ACTION, array( $this, 'ajax_fragments' ) );
		add_filter( 'openbuilder/frontend/settings', array( $this, 'frontend_settings' ) );
		add_action( 'woocommerce_add_to_cart', array( $this, 'flag_added_to_cart' ) );
	}

	/**
	 * Uses our mini cart markup.
	 *
	 * @param string $template      Located file.
	 * @param string $template_name Template name.
	 * @return string
	 */
	public function locate_template( $template, $template_name ) {
		if ( 'cart/mini-cart.php' === $template_name ) {
			return __DIR__ . '/templates/cart/mini-cart.php';
		}
		return $template;
	}

	/**
	 * Prints the contents of the menu cart widget.
	 */
	public static function render_contents() {
		if ( 'no' === get_option( self::OPTION, '' ) ) {
			woocommerce_mini_cart();
			return;
		}
		include __DIR__ . '/templates/cart/mini-cart.php';
	}

	/**
	 * One product row of the mini cart.
	 *
	 * @param string $key  Cart item key.
	 * @param array  $item Cart item.
	 */
	public static function render_item( $key, $item ) {
		$product = apply_filters( 'woocommerce_cart_item_product', $item['data'], $item, $key );
		if ( ! $product || ! $product->exists() || $item['quantity'] <= 0 || ! apply_filters( 'woocommerce_widget_cart_item_visible', true, $item, $key ) ) {
			return;
		}

		$product_id = apply_filters( 'woocommerce_cart_item_product_id', $item['product_id'], $item, $key );
		$price      = apply_filters( 'woocommerce_cart_item_price', WC()->cart->get_product_price( $product ), $item, $key );
		$link       = apply_filters( 'woocommerce_cart_item_permalink', $product->is_visible() ? $product->get_permalink( $item ) : '', $item, $key );
		$thumbnail  = apply_filters( 'woocommerce_cart_item_thumbnail', $product->get_image(), $item, $key );
		?>
		<div class="elementor-menu-cart__product woocommerce-cart-form__cart-item <?php echo esc_attr( apply_filters( 'woocommerce_cart_item_class', 'cart_item', $item, $key ) ); ?>">

			<div class="elementor-menu-cart__product-image product-thumbnail">
				<?php
				if ( $link ) {
					printf( '<a href="%s">%s</a>', esc_url( $link ), wp_kses_post( $thumbnail ) );
				} else {
					echo wp_kses_post( $thumbnail );
				}
				?>
			</div>

			<div class="elementor-menu-cart__product-name product-name" data-title="<?php echo esc_attr__( 'Product', 'openbuilder' ); ?>">
				<?php
				if ( $link ) {
					echo wp_kses_post( apply_filters( 'woocommerce_cart_item_name', sprintf( '<a href="%s">%s</a>', esc_url( $link ), $product->get_name() ), $item, $key ) );
				} else {
					echo wp_kses_post( apply_filters( 'woocommerce_cart_item_name', $product->get_name(), $item, $key ) . '&nbsp;' );
				}

				do_action( 'woocommerce_after_cart_item_name', $item, $key );

				echo wc_get_formatted_cart_item_data( $item ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- store markup.
				?>
			</div>

			<div class="elementor-menu-cart__product-price product-price" data-title="<?php echo esc_attr__( 'Price', 'openbuilder' ); ?>">
				<?php echo apply_filters( 'woocommerce_widget_cart_item_quantity', '<span class="quantity">' . sprintf( '<span class="product-quantity">%s &times;</span> %s', $item['quantity'], $price ) . '</span>', $item, $key ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- store markup. ?>
			</div>

			<div class="elementor-menu-cart__product-remove product-remove">
				<?php
				// One link for our own AJAX removal and one the store's script handles; CSS shows one of them.
				foreach ( array( 'elementor_remove_from_cart_button', 'remove_from_cart_button' ) as $class ) {
					echo apply_filters( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped parts.
						'woocommerce_cart_item_remove_link',
						sprintf(
							'<a href="%s" class="%s" aria-label="%s" data-product_id="%s" data-cart_item_key="%s" data-product_sku="%s"></a>',
							esc_url( wc_get_cart_remove_url( $key ) ),
							$class,
							esc_attr__( 'Remove this item', 'openbuilder' ),
							esc_attr( $product_id ),
							esc_attr( $key ),
							esc_attr( $product->get_sku() )
						),
						$key
					);
				}
				?>
			</div>
		</div>
		<?php
	}

	/**
	 * Subtotal, counter and contents of every menu cart, sent with the store's fragments.
	 *
	 * @param array $fragments Fragments.
	 * @return array
	 */
	public function count_fragments( $fragments ) {
		if ( ! WC()->cart ) {
			return $fragments;
		}
		$count = WC()->cart->get_cart_contents_count();

		$fragments['.elementor-menu-cart__toggle_button span.elementor-button-text']     = '<span class="elementor-button-text">' . WC()->cart->get_cart_subtotal() . '</span>';
		$fragments['.elementor-menu-cart__toggle_button span.elementor-button-icon-qty'] = '<span class="elementor-button-icon-qty" data-counter=' . (int) $count . '>' . (int) $count . '</span>';

		// The store fills every cart container with its own template first; fragments are applied in
		// order, so this one then replaces the contents inside the menu cart widget only.
		if ( ! in_array( get_option( self::OPTION, '' ), array( 'yes', 'no' ), true ) ) {
			ob_start();
			self::render_contents();
			$fragments['.elementor-menu-cart__main div.widget_shopping_cart_content'] = '<div class="widget_shopping_cart_content">' . ob_get_clean() . '</div>';
		}

		return $fragments;
	}

	/**
	 * Re-renders the toggle button of each menu cart in the given documents.
	 */
	public function ajax_fragments() {
		$nonce = isset( $_POST['_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, self::ACTION ) || ! WC()->cart ) {
			wp_send_json( array() );
		}

		$templates = isset( $_POST['templates'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['templates'] ) ) : array();
		$fragments = array();

		foreach ( array_unique( $templates ) as $id ) {
			if ( ! $id || ! $this->can_read( $id ) ) {
				continue;
			}
			$document = \Elementor\Plugin::$instance->documents->get( $id );
			if ( ! $document ) {
				continue;
			}
			\Elementor\Plugin::$instance->db->iterate_data(
				$document->get_elements_data(),
				function ( $element ) use ( &$fragments ) {
					if ( isset( $element['widgetType'] ) && 'woocommerce-menu-cart' === $element['widgetType'] ) {
						ob_start();
						Menu_Cart::render_toggle_button( isset( $element['settings'] ) ? $element['settings'] : array() );
						$fragments[ 'div.elementor-element-' . $element['id'] . ' div.elementor-menu-cart__toggle' ] = ob_get_clean();
					}
					return $element;
				}
			);
		}

		wp_send_json( array( 'fragments' => $fragments ) );
	}

	/**
	 * Only published documents, or ones the visitor may edit.
	 *
	 * @param int $id Post id.
	 * @return bool
	 */
	private function can_read( $id ) {
		$status = get_post_status( $id );
		return 'publish' === $status || current_user_can( 'edit_post', $id );
	}

	/**
	 * Store URLs and the fragments nonce for the menu cart script.
	 *
	 * @param array $settings Front end settings.
	 * @return array
	 */
	public function frontend_settings( $settings ) {
		if ( WC()->cart ) {
			$settings['woocommerce']['menu_cart'] = array(
				'cart_page_url'     => wc_get_cart_url(),
				'checkout_page_url' => wc_get_checkout_url(),
				'fragments_nonce'   => wp_create_nonce( self::ACTION ),
				'fragments_action'  => self::ACTION,
			);
		}
		return $settings;
	}

	/**
	 * After an add to cart on a product page the store reloads the page
	 * without its `added_to_cart` event; tell the script so it can open the cart.
	 */
	public function flag_added_to_cart() {
		add_filter(
			'openbuilder/frontend/settings',
			function ( $settings ) {
				$settings['woocommerce']['productAddedToCart'] = true;
				return $settings;
			}
		);
	}
}
