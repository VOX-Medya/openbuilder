<?php
// Link in bio variants.
$ids   = get_option( 'ob_parity_ids', array() );
$image = array( 'id' => $ids['att'], 'url' => wp_get_attachment_url( $ids['att'] ) );
$cases = array();
foreach ( array( 2, 3, 4, 5, 6, 7 ) as $n ) {
	$cases[ 'link-in-bio-' . $n ] = array( 'elements' => array( ob_c( array( ob_w( 'link-in-bio-var-' . $n ) ) ) ) );
}
$cases['link-in-bio-options'] = array(
	'elements' => array(
		ob_c(
			array(
				ob_w( 'link-in-bio-var-2', array( 'bio_heading' => 'Jane', 'bio_title' => 'Cook', 'bio_description' => 'Recipes', 'identity_image' => $image, 'identity_image_cover' => $image, 'cta_link' => array( array( '_id' => 'c1a2b3c', 'cta_link_text' => 'Shop', 'cta_link_type' => 'Url', 'cta_link_url' => array( 'url' => 'https://example.com/s' ) ), array( '_id' => 'c2b3c4d', 'cta_link_text' => 'Mail', 'cta_link_type' => 'Email', 'cta_link_mail' => 'x@example.com' ) ), 'cta_links_corners' => 'round' ) ),
				ob_w( 'link-in-bio-var-3', array( 'cta_link' => array( array( '_id' => 'c3c4d5e', 'cta_link_text' => 'With image', 'cta_link_image' => $image, 'cta_link_type' => 'Url', 'cta_link_url' => array( 'url' => 'https://example.com/i' ) ) ), 'cta_links_show_border' => 'yes' ) ),
				ob_w( 'link-in-bio-var-4', array( 'bio_title' => 'Links title', 'cta_links_divider_color' => '#ff0000' ) ),
				ob_w( 'link-in-bio-var-5', array( 'identity_image_style' => 'profile', 'identity_image' => $image ) ),
				ob_w( 'link-in-bio-var-6', array( 'image_links' => array( array( '_id' => 'i1a2b3c', 'image_links_image' => $image, 'image_links_url' => array( 'url' => 'https://example.com/p' ) ) ) ) ),
				ob_w( 'link-in-bio-var-7', array( 'cta_section_button_text' => 'Book a call', 'cta_link_type' => 'Telephone', 'cta_link_number' => '+1555', 'bio_about_heading' => 'About me', 'icons_per_row' => 3, 'icons_color_background' => '#eeeeee', 'icons_border_show_border' => 'yes' ) ),
			)
		),
	),
);
return $cases;
