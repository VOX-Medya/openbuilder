<?php
// Floating contact button variants (placed in a page; the same widgets live in floating element documents).
$ids   = get_option( 'ob_parity_ids', array() );
$image = array( 'id' => $ids['att'], 'url' => wp_get_attachment_url( $ids['att'] ) );
$row   = function ( $id, $settings ) {
	return array_merge( array( '_id' => $id ), $settings );
};
$rows  = array(
	$row( 'r1a2b3c', array( 'contact_icon_platform' => 'Email', 'contact_icon_mail' => 'a@example.com', 'contact_icon_mail_subject' => 'Hi', 'contact_tooltip' => 'Mail us', 'contact_title' => 'Mail', 'contact_description' => 'Write to us' ) ),
	$row( 'r2b3c4d', array( 'contact_icon_platform' => 'Telephone', 'contact_icon_number' => '+123456', 'contact_title' => 'Call' ) ),
	$row( 'r3c4d5e', array( 'contact_icon_platform' => 'Url', 'contact_icon_url' => array( 'url' => 'https://example.com/u', 'is_external' => 'on' ), 'contact_tooltip' => 'Site' ) ),
	$row( 'r4d5e6f', array( 'contact_icon_platform' => 'Waze', 'contact_icon_waze' => array( 'url' => '' ) ) ),
	$row( 'r5e6f7a', array( 'contact_icon_platform' => 'WhatsApp', 'contact_icon_number' => '555' ) ),
	$row( 'r6f7a8b', array( 'contact_icon_platform' => 'VIBER', 'contact_icon_number' => '777', 'contact_icon_viber_action' => 'contact' ) ),
	$row( 'r7a8b9c', array( 'contact_icon_platform' => 'Messenger', 'contact_icon_username' => 'someone' ) ),
);
$cases = array();
foreach ( array( 1, 3, 4, 5, 6, 7, 8, 9, 10 ) as $n ) {
	$cases[ 'floating-contact-' . $n ] = array( 'elements' => array( ob_c( array( ob_w( 'contact-buttons-var-' . $n ) ) ) ) );
}
$common = array( 'advanced_horizontal_position' => 'start', 'advanced_vertical_position' => 'top', 'advanced_custom_css_classes' => 'my-extra', 'advanced_custom_css_id' => 'fb-id', 'style_chat_button_animation' => 'zoomIn', 'style_chat_button_animation_delay' => 2, 'style_chat_button_animation_duration' => 'slow', 'style_chat_box_entrance_animation' => 'fadeIn', 'style_chat_box_exit_animation' => 'fadeOut', 'style_chat_box_corners' => 'round', 'style_chat_box_animation_duration' => 'fast', 'chat_aria_label' => 'Support' );
$cases['floating-contact-options-a'] = array(
	'elements' => array(
		ob_c(
			array(
				ob_w( 'contact-buttons-var-1', $common + array( 'chat_button_icon' => array( 'value' => 'fas fa-comment', 'library' => 'fa-solid' ), 'top_bar_title' => 'Rob', 'top_bar_subtitle' => 'Online', 'top_bar_image' => $image, 'message_bubble_name' => 'Rob', 'message_bubble_body' => 'Hello!', 'chat_button_time_format' => '24h', 'contact_repeater' => $rows, 'contact_cta_text' => 'Reach us', 'style_chat_button_size' => 'large', 'style_button_color_hover_animation' => 'grow' ) ),
				ob_w( 'contact-buttons-var-3', $common + array( 'top_bar_title' => '', 'contact_repeater' => $rows, 'style_info_links_icon_position' => 'end', 'style_info_links_dividers' => 'yes', 'style_info_links_hover_animation' => 'float', 'send_button_text' => 'Buy', 'send_button_url' => array( 'url' => 'https://example.com/buy' ), 'style_send_hover_animation' => 'pop' ) ),
				ob_w( 'contact-buttons-var-4', $common + array( 'contact_repeater' => $rows, 'style_chat_button_size' => 'medium' ) ),
				ob_w( 'contact-buttons-var-8', $common + array( 'contact_repeater' => $rows, 'top_bar_subtitle' => '', 'style_resource_links_button_size' => 'large', 'style_resource_links_hover_animation' => 'shrink', 'style_resource_links_color_select' => 'custom' ) ),
				ob_w( 'contact-buttons-var-10', $common + array( 'contact_repeater' => $rows, 'style_contact_button_size' => 'large', 'style_contact_corners' => 'sharp' ) ),
			)
		),
	),
);
$cases['floating-contact-options-b'] = array(
	'elements' => array(
		ob_c(
			array(
				ob_w( 'contact-buttons-var-5', $common + array( 'chat_button_platform' => 'SMS', 'chat_button_number' => '999', 'chat_button_show_dot' => 'yes', 'style_chat_button_size' => 'small' ) ),
				ob_w( 'contact-buttons-var-5', array( 'chat_button_platform' => 'Waze', 'chat_button_waze' => array( 'url' => 'https://waze.com/x', 'is_external' => 'on' ) ) ),
				ob_w( 'contact-buttons-var-6', $common + array( 'contact_repeater' => array_slice( $rows, 0, 4 ), 'style_contact_button_size' => 'medium', 'style_contact_button_hover_animation' => 'grow', 'style_contact_button_bar_corners' => 'round', 'contact_aria_label' => 'Quick' ) ),
				ob_w( 'contact-buttons-var-7', $common + array( 'chat_button_platform' => 'Email', 'chat_button_mail' => 'b@example.com', 'advanced_mobile_full_width' => 'yes' ) ),
				ob_w( 'contact-buttons-var-7', array( 'chat_button_display_text_select' => 'cta', 'chat_button_display_text' => 'Talk to us', 'chat_button_platform' => 'Url', 'chat_button_url' => array( 'url' => 'https://example.com/t' ) ) ),
				ob_w( 'contact-buttons-var-9', $common + array( 'chat_button_platform' => 'Skype', 'chat_button_username' => 'sk', 'chat_button_display_text' => 'Ping', 'style_chat_button_size' => 'large' ) ),
			)
		),
	),
);
return $cases;
