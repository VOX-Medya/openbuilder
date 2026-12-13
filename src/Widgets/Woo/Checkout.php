<?php
/**
 * Checkout widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Woo;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The store's checkout shortcode in a two column layout, with its own login
 * and coupon boxes and the field labels, texts and terms text from the widget.
 */
class Checkout extends Base {

	/**
	 * Field settings from the three field repeaters, by store field key.
	 *
	 * @var array|null
	 */
	private $form_fields;

	/**
	 * Saved widget name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'woocommerce-checkout-page';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Checkout', 'openbuilder' );
	}

	/**
	 * Icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-checkout';
	}

	/**
	 * Search keywords.
	 *
	 * @return string[]
	 */
	public function get_keywords() {
		return array( 'woocommerce', 'checkout' );
	}

	/**
	 * Keeps the inner wrapper.
	 *
	 * @return bool
	 */
	public function has_widget_inner_wrapper(): bool {
		return true;
	}

	/**
	 * Script handles.
	 *
	 * @return string[]
	 */
	public function get_script_depends() {
		return array( 'wc-checkout', 'wc-password-strength-meter', 'selectWoo', 'ob-woo-pages' );
	}

	/**
	 * Style handles.
	 *
	 * @return string[]
	 */
	public function get_style_depends(): array {
		return array( 'widget-woocommerce-checkout-page', 'select2' );
	}

	/**
	 * Controls from the spec; the "sections to customize" list follows the store features.
	 */
	protected function register_controls() {
		parent::register_controls();

		$control = $this->get_controls( 'section_checkout_show_customize_elements' );
		if ( ! $control || empty( $control['options'] ) ) {
			return;
		}
		$drop = array(
			'customize_returning_customer' => 'checkout_login_reminder',
			'customize_shipping_address'   => 'shipping',
			'customize_coupon'             => 'coupons',
		);
		$options = $control['options'];
		foreach ( $drop as $key => $feature ) {
			if ( ! $this->is_wc_feature_active( $feature ) ) {
				unset( $options[ $key ] );
			}
		}
		$this->update_control( 'section_checkout_show_customize_elements', array( 'options' => $options ) );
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
			'Billing details'                      => $text( 'billing_details_section_title' ),
			'Billing &amp; Shipping'               => $text( 'billing_details_section_title' ),
			'Ship to a different address?'         => $text( 'shipping_details_section_title' ),
			'Additional information'               => $text( 'additional_information_section_title' ),
			'Your order'                           => $text( 'order_summary_section_title' ),
			'Have a coupon?'                       => $text( 'coupon_section_title_text' ),
			'Click here to enter your coupon code' => $text( 'coupon_section_title_link_text' ),
			'Returning customer?'                  => $text( 'returning_customer_section_title' ),
			'Click here to login'                  => $text( 'returning_customer_link_text' ),
			'Create an account?'                   => $text( 'create_account_text' ),
		);
	}

	/**
	 * Terms checkbox text from the widget.
	 *
	 * @param string $text Store text.
	 * @return string
	 */
	public function terms_checkbox_text( $text ) {
		$s = $this->get_settings_for_display();
		if ( ! isset( $s['terms_conditions_message_text'] ) || ! isset( $s['terms_conditions_link_text'] ) ) {
			return $text;
		}
		$message = $s['terms_conditions_message_text'];
		$page_id = wc_terms_and_conditions_page_id();
		if ( $page_id ) {
			$message .= ' <a href="' . esc_url( get_permalink( $page_id ) ) . '" class="woocommerce-terms-and-conditions-link" target="_blank">' . $s['terms_conditions_link_text'] . '</a>';
		}
		return $message;
	}

	/**
	 * Label, placeholder and default of address fields from the repeaters.
	 *
	 * @param array  $args  Field arguments.
	 * @param string $key   Field key.
	 * @return array
	 */
	public function modify_form_field( $args, $key ) {
		$fields = $this->get_form_fields();
		if ( isset( $fields[ $key ] ) ) {
			foreach ( array( 'label', 'placeholder', 'default' ) as $part ) {
				if ( ! empty( $fields[ $key ][ $part ] ) ) {
					$args[ $part ] = $fields[ $key ][ $part ];
				}
			}
		}
		return $args;
	}

	/**
	 * Repeater items of the billing, shipping and additional fields keyed by field key.
	 *
	 * @return array
	 */
	private function get_form_fields() {
		if ( null === $this->form_fields ) {
			$s                 = $this->get_settings_for_display();
			$this->form_fields = array();
			foreach ( array( 'billing_details_form_fields', 'shipping_details_form_fields', 'additional_information_form_fields' ) as $repeater ) {
				if ( empty( $s[ $repeater ] ) || ! is_array( $s[ $repeater ] ) ) {
					continue;
				}
				foreach ( $s[ $repeater ] as $item ) {
					if ( isset( $item['field_key'] ) ) {
						$this->form_fields[ $item['field_key'] ] = $item;
					}
				}
			}
		}
		return $this->form_fields;
	}

	/**
	 * Classes of the forms' buttons, with the hover animation.
	 *
	 * @param array $classes Base classes.
	 * @return array
	 */
	private function button_classes( array $classes ) {
		$animation = $this->get_settings_for_display( 'forms_buttons_hover_animation' );
		if ( $animation ) {
			$classes[] = 'elementor-animation-' . $animation;
		}
		return $classes;
	}

	/**
	 * Login box shown inside the first column.
	 */
	private function render_login_form() {
		$this->add_render_attribute(
			'button_login',
			array(
				'class' => $this->button_classes( array( 'woocommerce-button', 'button', 'woocommerce-form-login__submit', 'e-woocommerce-form-login-submit' ) ),
				'name'  => 'login',
				'type'  => 'submit',
			)
		);
		?>
		<div class="e-woocommerce-login-section">
			<div class="elementor-woocommerce-login-messages"></div>
			<div class="woocommerce-form-login-toggle e-checkout-secondary-title">
				<?php echo esc_html__( 'Returning customer?', 'openbuilder' ) . ' <a href="#" class="e-show-login">' . esc_html__( 'Click here to login', 'openbuilder' ) . '</a>'; ?>
			</div>
			<div class="e-woocommerce-login-anchor" style="display:none;">
				<p class="e-woocommerce-login-nudge e-description"><?php echo esc_html__( 'If you have shopped with us before, please enter your details below. If you are a new customer, please proceed to the Billing section.', 'openbuilder' ); ?></p>

				<div class="e-login-wrap">
					<div class="e-login-wrap-start">
						<p class="form-row form-row-first">
							<label for="username"><?php echo esc_html__( 'Email', 'openbuilder' ); ?> <span class="required">*</span></label>
							<input type="text" class="input-text" name="username" id="username" autocomplete="username" />
						</p>
						<p class="form-row form-row-last">
							<label for="password"><?php echo esc_html__( 'Password', 'openbuilder' ); ?> <span class="required">*</span></label>
							<input class="input-text" type="password" name="password" id="password" autocomplete="current-password" />
						</p>
						<div class="clear"></div>
					</div>

					<div class="e-login-wrap-end">
						<p class="form-row">
							<label for="login" class="e-login-label">&nbsp;</label>
							<?php wp_nonce_field( 'woocommerce-login', 'woocommerce-login-nonce' ); ?>
							<input type="hidden" name="redirect" value="<?php echo esc_url( get_permalink() ); ?>" />
							<button <?php $this->print_render_attribute_string( 'button_login' ); ?> value="<?php echo esc_attr__( 'Login', 'openbuilder' ); ?>"><?php echo esc_html__( 'Login', 'openbuilder' ); ?></button>
						</p>
						<div class="clear"></div>
					</div>
				</div>

				<div class="e-login-actions-wrap">
					<div class="e-login-actions-wrap-start">
						<label class="woocommerce-form__label woocommerce-form__label-for-checkbox woocommerce-form-login__rememberme">
							<input class="woocommerce-form__input woocommerce-form__input-checkbox" name="rememberme" type="checkbox" id="rememberme" value="forever" /> <span class="elementor-woocomemrce-login-rememberme"><?php echo esc_html__( 'Remember me', 'openbuilder' ); ?></span>
						</label>
					</div>

					<div class="e-login-actions-wrap-end">
						<p class="lost_password">
							<a href="<?php echo esc_url( wp_lostpassword_url() ); ?>"><?php echo esc_html__( 'Lost your password?', 'openbuilder' ); ?></a>
						</p>
					</div>
				</div>

			</div>
		</div>
		<?php
	}

	/**
	 * Coupon box shown under the order summary.
	 */
	private function render_coupon_form() {
		$this->add_render_attribute(
			'button_coupon',
			array(
				'class' => $this->button_classes( array( 'woocommerce-button', 'button', 'e-apply-coupon' ) ),
				'name'  => 'apply_coupon',
				'type'  => 'submit',
			)
		);
		?>
		<div class="e-coupon-box">
			<p class="e-woocommerce-coupon-nudge e-checkout-secondary-title"><?php echo esc_html__( 'Have a coupon?', 'openbuilder' ); ?> <a href="#" class="e-show-coupon-form"><?php echo esc_html__( 'Click here to enter your coupon code', 'openbuilder' ); ?></a></p>
			<div class="e-coupon-anchor" style="display:none">
				<label class="e-coupon-anchor-description"><?php echo esc_html__( 'If you have a coupon code, please apply it below.', 'openbuilder' ); ?></label>
				<div class="form-row">
					<div class="coupon-container-grid">
						<div class="col coupon-col-1 ">
							<input type="text" name="coupon_code" class="input-text" placeholder="<?php echo esc_attr__( 'Coupon code', 'openbuilder' ); ?>" id="coupon_code" value="" />
						</div>
						<div class="col coupon-col-2">
							<button <?php $this->print_render_attribute_string( 'button_coupon' ); ?>><?php echo esc_html__( 'Apply', 'openbuilder' ); ?></button>
						</div>
					</div>
				</div>
				<div class="clear"></div>
			</div>
		</div>
		<?php
	}

	/**
	 * The login box shows when the store asks for it, to visitors (and in the editor).
	 *
	 * @return bool
	 */
	private function show_login() {
		return 'no' !== get_option( 'woocommerce_enable_checkout_login_reminder' ) && ( ! is_user_logged_in() || \Elementor\Plugin::$instance->editor->is_edit_mode() );
	}

	/**
	 * The coupon box shows when coupons are on, the widget shows it and payment is needed.
	 *
	 * @return bool
	 */
	private function show_coupon() {
		if ( ! wc_coupons_enabled() ) {
			return false;
		}
		$display = $this->get_settings_for_display( 'coupon_section_display' );
		if ( null !== $display && '' === $display ) {
			return false;
		}
		return WC()->cart->needs_payment() || \Elementor\Plugin::$instance->editor->is_edit_mode();
	}

	/**
	 * Opens the layout and the first column.
	 */
	public function before_customer_details() {
		?>
		<div class="e-checkout__container">
			<!--open container-->
			<div class="e-checkout__column e-checkout__column-start">
				<!--open column-1-->
		<?php
		if ( $this->show_login() ) {
			$this->render_login_form();
		}
	}

	/**
	 * Closes the first column.
	 */
	public function after_customer_details() {
		?>
					<!--close column-1-->
				</div>
		<?php
	}

	/**
	 * Opens the second column.
	 */
	public function before_review_heading_open_column() {
		?>
				<div class="e-checkout__column e-checkout__column-end">
					<!--open column-2-->
						<div class="e-checkout__column-inner e-sticky-right-column">
							<!--open column-inner-->
		<?php
	}

	/**
	 * Opens the order summary box.
	 */
	public function before_review_heading_open_box() {
		?>
							<div class="e-checkout__order_review">
								<!--open order_review-->
		<?php
	}

	/**
	 * Closes the summary box, adds the coupon box and reopens a box for the payment.
	 */
	public function order_review() {
		?>
									<!--close wc_order_review-->
								</div>
								<!--close order_review-->
							</div>
		<?php
		if ( $this->show_coupon() ) {
			$this->render_coupon_form();
		}
		?>
							<div class="e-checkout__order_review-2">
								<!--reopen wc_order_review-2-->
		<?php
	}

	/**
	 * Closes the layout.
	 */
	public function after_order_review() {
		?>
										<!--close wc_order_review-2-->
						<!--close column-inner-->
					</div>
					<!--close column-2-->
				</div>
				<!--close container-->
			</div>
		<?php
	}

	/**
	 * Hooks used while the widget renders (also before store AJAX refreshes).
	 */
	public function add_render_hooks() {
		add_filter( 'woocommerce_form_field_args', array( $this, 'modify_form_field' ), 70, 2 );
		add_filter( 'woocommerce_get_terms_and_conditions_checkbox_text', array( $this, 'terms_checkbox_text' ), 10, 1 );
		add_filter( 'gettext', array( $this, 'filter_gettext' ), 20, 3 );

		add_action( 'woocommerce_checkout_before_customer_details', array( $this, 'before_customer_details' ), 5 );
		add_action( 'woocommerce_checkout_after_customer_details', array( $this, 'after_customer_details' ), 95 );
		add_action( 'woocommerce_checkout_before_order_review_heading', array( $this, 'before_review_heading_open_column' ), 5 );
		add_action( 'woocommerce_checkout_before_order_review_heading', array( $this, 'before_review_heading_open_box' ), 95 );
		add_action( 'woocommerce_checkout_order_review', array( $this, 'order_review' ), 15 );
		add_action( 'woocommerce_checkout_after_order_review', array( $this, 'after_order_review' ), 95 );

		// Our own login and coupon boxes replace the store's.
		remove_action( 'woocommerce_before_checkout_form', 'woocommerce_checkout_coupon_form' );
		remove_action( 'woocommerce_before_checkout_form', 'woocommerce_checkout_login_form' );
	}

	/**
	 * Undoes add_render_hooks() (the store's own boxes stay removed for this request).
	 */
	public function remove_render_hooks() {
		remove_filter( 'woocommerce_form_field_args', array( $this, 'modify_form_field' ), 70 );
		remove_filter( 'woocommerce_get_terms_and_conditions_checkbox_text', array( $this, 'terms_checkbox_text' ), 10 );
		remove_filter( 'gettext', array( $this, 'filter_gettext' ), 20 );

		remove_action( 'woocommerce_checkout_before_customer_details', array( $this, 'before_customer_details' ), 5 );
		remove_action( 'woocommerce_checkout_after_customer_details', array( $this, 'after_customer_details' ), 95 );
		remove_action( 'woocommerce_checkout_before_order_review_heading', array( $this, 'before_review_heading_open_column' ), 5 );
		remove_action( 'woocommerce_checkout_before_order_review_heading', array( $this, 'before_review_heading_open_box' ), 95 );
		remove_action( 'woocommerce_checkout_order_review', array( $this, 'order_review' ), 15 );
		remove_action( 'woocommerce_checkout_after_order_review', array( $this, 'after_order_review' ), 95 );
	}

	/**
	 * Prints the checkout. In the editor it renders as for a visitor so every part shows.
	 */
	protected function render() {
		$editing = \Elementor\Plugin::$instance->editor->is_edit_mode();
		if ( $editing ) {
			$user_id = get_current_user_id();
			wp_set_current_user( 0 );
		}

		$this->add_render_hooks();
		echo do_shortcode( '[woocommerce_checkout]' );
		$this->remove_render_hooks();

		if ( $editing ) {
			wp_set_current_user( $user_id );
		}
	}
}
