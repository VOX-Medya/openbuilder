<?php
// Page transitions batch "animation": site wide kit settings, so this file runs as its own batch
// (php boot.php cases.php effects-pt-animation) and is rendered before the next batch changes them.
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
	'settings_page_transitions_entrance_animation'        => 'fade-out-down',
	'settings_page_transitions_entrance_animation_mobile' => 'zoom-out',
	'settings_page_transitions_exit_animation'            => 'slide-in-left',
	'settings_page_transitions_animation_duration'        => array( 'unit' => 'ms', 'size' => 800, 'sizes' => array() ),
	'settings_page_transitions_background_background'     => 'classic',
	'settings_page_transitions_background_color'          => '#223344',
	'settings_page_transitions_preloader_type'            => 'animation',
	'settings_page_transitions_preloader_animation_type'  => 'two-way-progress-bar',
	'settings_page_transitions_preloader_color'           => '#ABCDEF',
	'settings_page_transitions_preloader_size'            => array( 'unit' => 'px', 'size' => 40, 'sizes' => array() ),
	'settings_page_transitions_preloader_size_tablet'     => array( 'unit' => 'em', 'size' => 2, 'sizes' => array() ),
	'settings_page_transitions_preloader_delay'           => array( 'unit' => 's', 'size' => 1, 'sizes' => array() ),
) );

return array(
	'effects-pt-animation'          => array(
		'elements' => array( ob_c( array( ob_w( 'heading', array( 'title' => 'Transition animation' ) ), ob_w( 'button', array( 'text' => 'Next', 'link' => array( 'url' => '/first-story/' ) ) ) ) ) ),
	),
	'effects-pt-animation-archive'  => array(
		'elements' => array(),
		'path'     => wp_make_link_relative( get_category_link( isset( $ob_fx_ids['cat'] ) ? $ob_fx_ids['cat'] : 1 ) ),
	),
	'effects-pt-animation-post'     => array(
		'elements' => array(),
		'path'     => wp_make_link_relative( get_permalink( isset( $ob_fx_ids['post1'] ) ? $ob_fx_ids['post1'] : 1 ) ),
	),
	'effects-pt-animation-404'      => array(
		'elements' => array(),
		'path'     => '/no-such-page-ob-fx/',
	),
);
