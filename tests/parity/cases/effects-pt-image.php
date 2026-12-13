<?php
// Page transitions batch "image": site wide kit settings, so this file runs as its own batch
// (php boot.php cases.php effects-pt-image) and is rendered before the next batch changes them.
if ( ! function_exists( 'ob_fx_pt_kit' ) ) {
	function ob_fx_pt_kit( $settings ) {
		$kit = \Elementor\Plugin::$instance->kits_manager->get_active_kit();
		$all = (array) $kit->get_meta( '_elementor_page_settings' );
		foreach ( array_keys( $all ) as $key ) {
			if ( 0 === strpos( $key, 'settings_page_transitions_' ) ) {
				unset( $all[ $key ] );
			}
		}
		$kit->update_meta( '_elementor_page_settings', array_merge( $all, $settings ) );
		\Elementor\Plugin::$instance->files_manager->clear_cache();
	}
}
$ob_fx_ids = get_option( 'ob_parity_ids', array() );
ob_fx_pt_kit( array(
	'settings_page_transitions_entrance_animation'  => 'fade-out',
	'settings_page_transitions_preloader_type'      => 'image',
	'settings_page_transitions_preloader_image'     => array( 'url' => wp_get_attachment_url( isset( $ob_fx_ids['att'] ) ? $ob_fx_ids['att'] : 0 ), 'id' => isset( $ob_fx_ids['att'] ) ? $ob_fx_ids['att'] : 0 ),
	'settings_page_transitions_preloader_animation' => 'eicon-spin',
	'settings_page_transitions_preloader_width'     => array( 'unit' => '%', 'size' => 30, 'sizes' => array() ),
	'settings_page_transitions_preloader_max_width_mobile' => array( 'unit' => 'px', 'size' => 200, 'sizes' => array() ),
	'settings_page_transitions_preloader_opacity'   => array( 'unit' => 'px', 'size' => 0.5, 'sizes' => array() ),
) );

return array(
	'effects-pt-image'          => array(
		'elements' => array( ob_c( array( ob_w( 'heading', array( 'title' => 'Transition image' ) ), ob_w( 'button', array( 'text' => 'Next', 'link' => array( 'url' => '/first-story/' ) ) ) ) ) ),
	),
	'effects-pt-image-archive'  => array(
		'elements' => array(),
		'path'     => wp_make_link_relative( get_category_link( isset( $ob_fx_ids['cat'] ) ? $ob_fx_ids['cat'] : 1 ) ),
	),
	'effects-pt-image-post'     => array(
		'elements' => array(),
		'path'     => wp_make_link_relative( get_permalink( isset( $ob_fx_ids['post1'] ) ? $ob_fx_ids['post1'] : 1 ) ),
	),
	'effects-pt-image-404'      => array(
		'elements' => array(),
		'path'     => '/no-such-page-ob-fx/',
	),
);
