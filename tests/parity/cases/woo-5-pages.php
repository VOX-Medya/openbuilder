<?php
// Cart, checkout, my account, purchase summary and notices widgets.
// Stand-in switches: ?obcart=empty, ?obuser=1 (logged in as user 1), ?obnotice=1 (one notice of each type).
$ids  = get_option( 'obwc_ids', array() );
$page = function ( $elements, $extra = array() ) {
	return array( 'elements' => array( ob_c( $elements ) ) ) + $extra;
};
// A saved template for the empty cart and dashboard templates (created once).
$tpl = get_page_by_path( 'ob-woo-section-template', OBJECT, 'elementor_library' );
if ( ! $tpl ) {
	$doc = \Elementor\Plugin::$instance->documents->create( 'container', array( 'post_title' => 'OB woo template', 'post_name' => 'ob-woo-section-template', 'post_status' => 'publish' ) );
	$doc->save( array( 'elements' => json_decode( wp_json_encode( array( ob_c( array( ob_w( 'heading', array( 'title' => 'Template content' ) ) ) ) ) ), true ) ) );
	$tpl_id = $doc->get_main_id();
} else {
	$tpl_id = $tpl->ID;
}
$order = isset( $ids['order'] ) ? $ids['order'] : 0;

return array(
	'woo-cart'                => $page( array( ob_w( 'woocommerce-cart' ) ) ),
	'woo-cart-opts'           => $page(
		array(
			ob_w(
				'woocommerce-cart',
				array(
					'cart_layout'                   => 'one-column',
					'update_cart_button_text'       => 'Refresh',
					'apply_coupon_button_text'      => 'Use code',
					'totals_section_title'          => 'Sums',
					'checkout_button_text'          => 'Pay now',
					'update_cart_automatically'     => 'yes',
					'forms_buttons_hover_animation' => 'grow',
					'sections_background_color'     => '#f0f0f0',
					'sections_border_type'          => 'solid',
					'sections_title_color'          => '#112233',
					'links_normal_color'            => '#0000ee',
					'forms_fields_normal_color'     => '#333333',
					'checkout_button_normal_text_color' => '#ffffff',
					'totals_color'                  => '#445566',
					'apply_coupon_button_alignment' => 'end',
					'checkout_button_alignment'     => 'justify',
				)
			),
		)
	),
	'woo-cart-nocoupon'       => $page( array( ob_w( 'woocommerce-cart', array( 'section_coupon_display' => '', 'sticky_right_column' => 'yes', 'sticky_right_column_offset' => 20 ) ) ) ),
	'woo-cart-empty'          => $page( array( ob_w( 'woocommerce-cart' ) ), array( 'path' => '/case-woo-cart-empty/?obcart=empty' ) ),
	'woo-cart-empty-tpl'      => $page( array( ob_w( 'woocommerce-cart', array( 'additional_template_switch' => 'active', 'additional_template_select' => (string) $tpl_id ) ) ), array( 'path' => '/case-woo-cart-empty-tpl/?obcart=empty' ) ),
	'woo-cart-full-tpl'       => $page( array( ob_w( 'woocommerce-cart', array( 'additional_template_switch' => 'active', 'additional_template_select' => (string) $tpl_id ) ) ) ),
	'woo-checkout'            => $page( array( ob_w( 'woocommerce-checkout-page' ) ) ),
	'woo-checkout-opts'       => $page(
		array(
			ob_w(
				'woocommerce-checkout-page',
				array(
					'checkout_layout'                   => 'one-column',
					'returning_customer_section_title'  => 'Been here?',
					'returning_customer_link_text'      => 'Sign in',
					'billing_details_section_title'     => 'Your details',
					'additional_information_section_title' => 'Notes',
					'order_summary_section_title'       => 'Summary',
					'coupon_section_title_text'         => 'Code?',
					'coupon_section_title_link_text'    => 'Enter it',
					'create_account_text'               => 'Make an account',
					'terms_conditions_message_text'     => 'I accept the',
					'terms_conditions_link_text'        => 'rules',
					'forms_buttons_hover_animation'     => 'shrink',
					'purchase_button_hover_animation'   => 'pulse',
					'billing_details_form_fields'       => array(
						array( '_id' => 'a1', 'field_key' => 'billing_first_name', 'field_label' => 'Given name', 'label' => 'Given name', 'placeholder' => 'e.g. Ada', 'default' => 'Ada' ),
						array( '_id' => 'a2', 'field_key' => 'billing_email', 'field_label' => 'Email address', 'label' => 'E-mail', 'placeholder' => '', 'default' => '' ),
					),
					'sections_background_color'         => '#fafafa',
					'forms_label_color'                 => '#222222',
					'order_summary_items_color'         => '#555555',
					'purchase_button_normal_text_color' => '#ffffff',
				)
			),
		)
	),
	'woo-checkout-nocoupon'   => $page( array( ob_w( 'woocommerce-checkout-page', array( 'coupon_section_display' => '', 'additional_information_active' => '', 'sticky_right_column' => 'yes' ) ) ) ),
	'woo-checkout-loggedin'   => $page( array( ob_w( 'woocommerce-checkout-page' ) ), array( 'path' => '/case-woo-checkout-loggedin/?obuser=1' ) ),
	'woo-checkout-empty'      => $page( array( ob_w( 'woocommerce-checkout-page' ) ), array( 'path' => '/case-woo-checkout-empty/?obcart=empty' ) ),
	'woo-account'             => $page( array( ob_w( 'woocommerce-my-account' ) ) ),
	'woo-account-user'        => $page( array( ob_w( 'woocommerce-my-account' ) ), array( 'path' => '/case-woo-account-user/?obuser=1' ) ),
	'woo-account-horizontal'  => $page(
		array(
			ob_w(
				'woocommerce-my-account',
				array(
					'tabs_layout'          => 'horizontal',
					'tabs_position'        => 'center',
					'tabs'                 => array(
						array( '_id' => 't1', 'field_key' => 'dashboard', 'field_label' => 'Dashboard', 'tab_name' => 'Home' ),
						array( '_id' => 't2', 'field_key' => 'orders', 'field_label' => 'Orders', 'tab_name' => 'My orders' ),
						array( '_id' => 't3', 'field_key' => 'downloads', 'field_label' => 'Downloads', 'tab_name' => 'Files' ),
						array( '_id' => 't4', 'field_key' => 'edit-address', 'field_label' => 'Addresses', 'tab_name' => 'Addresses' ),
						array( '_id' => 't5', 'field_key' => 'edit-account', 'field_label' => 'Account details', 'tab_name' => 'Profile' ),
						array( '_id' => 't6', 'field_key' => 'customer-logout', 'field_label' => 'Logout', 'tab_name' => 'Sign out' ),
					),
					'tabs_normal_color'    => '#123456',
					'tabs_active_color'    => '#654321',
					'tabs_border_type'     => 'solid',
					'sections_border_type' => 'dashed',
					'forms_buttons_hover_animation' => 'grow',
				)
			),
		),
		array( 'path' => '/case-woo-account-horizontal/?obuser=1' )
	),
	'woo-account-orders'      => $page( array( ob_w( 'woocommerce-my-account', array( 'tabs_layout' => 'horizontal' ) ) ), array( 'path' => '/case-woo-account-orders/orders/?obuser=1' ) ),
	'woo-account-address'     => $page( array( ob_w( 'woocommerce-my-account' ) ), array( 'path' => '/case-woo-account-address/edit-address/?obuser=1' ) ),
	'woo-account-dashboard'   => $page( array( ob_w( 'woocommerce-my-account', array( 'customize_dashboard_check' => 'yes', 'customize_dashboard_select' => (string) $tpl_id ) ) ), array( 'path' => '/case-woo-account-dashboard/?obuser=1' ) ),
	'woo-summary'             => $page( array( ob_w( 'woocommerce-purchase-summary' ) ), array( 'path' => '/case-woo-summary/order-received/' . $order . '/' ) ),
	'woo-summary-opts'        => $page(
		array(
			ob_w(
				'woocommerce-purchase-summary',
				array(
					'confirmation_message_text' => 'Thanks a lot!',
					'payment_details_number'    => 'No.',
					'payment_details_date'      => 'When:',
					'payment_details_total'     => 'Sum:',
					'order_summary_text'        => 'What you bought',
					'sections_background_color' => '#eeeeee',
					'titles_color'              => '#111111',
					'order_details_button_hover_animation' => 'grow',
					'confirmation_message_alignment' => 'center',
				)
			),
		),
		array( 'path' => '/case-woo-summary-opts/order-received/' . $order . '/' )
	),
	'woo-summary-noorder'     => $page( array( ob_w( 'woocommerce-purchase-summary' ) ) ),
	'woo-notices'             => $page( array( ob_w( 'woocommerce-notices' ), ob_w( 'woocommerce-cart' ) ), array( 'path' => '/case-woo-notices/?obnotice=1' ) ),
	'woo-notices-none'        => $page( array( ob_w( 'woocommerce-notices' ) ) ),
);
