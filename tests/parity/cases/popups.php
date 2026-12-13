<?php
// Popups: page settings, triggers, timing rules, conditions, the popup tag and form actions.
// Run with the premium add-on active (cases.php). Popup templates are made here; the
// ones a case page shows get their conditions in the case's `after` callback.

$pro = class_exists( '\\ElementorPro\\Modules\\Popup\\Document' );
$docs = \Elementor\Plugin::$instance->documents;

// The add-on only registers popups when it is licensed or popups exist already.
if ( $pro && ! $docs->get_document_type( 'popup', false ) ) {
	$docs->register_document_type( 'popup', '\\ElementorPro\\Modules\\Popup\\Document' );
}

// Fresh popups on every run.
foreach ( get_posts( array( 'post_type' => 'elementor_library', 'post_status' => 'any', 'numberposts' => -1, 'meta_key' => '_elementor_template_type', 'meta_value' => 'popup' ) ) as $old ) {
	if ( 0 === strpos( $old->post_title, 'OB popup' ) ) {
		wp_delete_post( $old->ID, true );
	}
}

$conditions = function ( $id, array $list ) {
	$parts = array();
	foreach ( $list as $c ) {
		$p       = explode( '/', $c );
		$parts[] = array_combine( array_slice( array( 'type', 'name', 'sub_name', 'sub_id' ), 0, count( $p ) ), $p );
	}
	$manager = class_exists( '\\ElementorPro\\Modules\\ThemeBuilder\\Module' )
		? \ElementorPro\Modules\ThemeBuilder\Module::instance()->get_conditions_manager()
		: \OpenBuilder\ThemeBuilder\Module::instance()->get_conditions_manager();
	$manager->save_conditions( $id, $parts );
};

// Creates a popup. $display = array( 'triggers' => ..., 'timing' => ... ) or null.
$popup = function ( $title, $elements, $settings = array(), $display = null, $status = 'publish' ) use ( $docs ) {
	$doc = $docs->create( 'popup', array( 'post_title' => 'OB popup ' . $title, 'post_status' => $status ) );
	if ( is_wp_error( $doc ) ) {
		fwrite( STDERR, 'popup: ' . $doc->get_error_message() . "\n" );
		exit( 1 );
	}
	$data = array( 'elements' => json_decode( wp_json_encode( $elements ), true ) );
	if ( $settings ) {
		$data['settings'] = $settings;
	}
	$doc->save( $data );
	if ( null !== $display ) {
		update_post_meta( $doc->get_main_id(), '_elementor_popup_display_settings', $display );
	}
	return $doc->get_main_id();
};

$body = function ( $text ) {
	return array( ob_c( array( ob_w( 'heading', array( 'title' => $text ) ), ob_w( 'text-editor', array( 'editor' => '<p>Popup body for ' . $text . '</p>' ) ) ) ) );
};

// A page that shows the given popups (bound to it in `after`).
$page = function ( $title, $popups, $extra = array() ) use ( $conditions ) {
	return array(
		'elements' => array_merge( array( ob_c( array( ob_w( 'heading', array( 'title' => $title ) ) ) ) ), $extra ),
		'after'    => function ( $id ) use ( $popups, $conditions ) {
			foreach ( $popups as $popup_id ) {
				$saved = get_post_meta( $popup_id, '_elementor_conditions', true );
				$conditions( $popup_id, array_merge( is_array( $saved ) ? $saved : array(), array( 'include/singular/page/' . $id ) ) );
			}
		},
	);
};

$ids  = get_option( 'ob_parity_ids' );
$link = function ( $settings ) {
	return array( 'link' => ob_tag( 'popup', $settings ) );
};

// Popups bound to case pages.
$p_default = $popup( 'default', $body( 'Default popup' ) );
$p_empty   = $popup( 'empty', array() );
$p_layout  = $popup(
	'layout',
	$body( 'Layout popup' ),
	array(
		'width'                          => array( 'unit' => 'px', 'size' => 500 ),
		'width_tablet'                   => array( 'unit' => 'vw', 'size' => 80 ),
		'width_mobile'                   => array( 'unit' => 'vw', 'size' => 100 ),
		'height_type'                    => 'custom',
		'height'                         => array( 'unit' => 'px', 'size' => 420 ),
		'height_mobile'                  => array( 'unit' => 'vh', 'size' => 60 ),
		'content_position'               => 'bottom',
		'horizontal_position'            => 'left',
		'horizontal_position_mobile'     => 'center',
		'vertical_position'              => 'bottom',
		'vertical_position_tablet'       => 'top',
		'entrance_animation'             => 'fadeInUp',
		'entrance_animation_mobile'      => 'zoomIn',
		'exit_animation'                 => 'fadeOut',
		'entrance_animation_duration'    => array( 'unit' => 'px', 'size' => 0.6 ),
		'background_background'          => 'classic',
		'background_color'               => '#fafafa',
		'border_border'                  => 'solid',
		'border_width'                   => array( 'unit' => 'px', 'top' => '2', 'right' => '2', 'bottom' => '2', 'left' => '2', 'isLinked' => true ),
		'border_color'                   => '#333333',
		'border_radius'                  => array( 'unit' => 'px', 'top' => '8', 'right' => '8', 'bottom' => '8', 'left' => '8', 'isLinked' => true ),
		'box_shadow_box_shadow_type'     => '',
		'overlay_background_background'  => 'gradient',
		'overlay_background_color'       => '#000000AA',
		'overlay_background_color_b'     => '#3300FFAA',
		'close_button_position'          => 'outside',
		'close_button_vertical'          => array( 'unit' => '%', 'size' => -5 ),
		'close_button_horizontal'        => array( 'unit' => 'px', 'size' => 10 ),
		'close_button_horizontal_mobile' => array( 'unit' => 'px', 'size' => 4 ),
		'close_button_color'             => '#ffffff',
		'close_button_background_color'  => '#111111',
		'close_button_hover_color'       => '#ff0000',
		'close_button_hover_background_color' => '#222222',
		'icon_size'                      => array( 'unit' => 'px', 'size' => 24 ),
		'close_button_delay'             => 2.5,
		'close_automatically'            => 10,
		'prevent_close_on_background_click' => 'yes',
		'prevent_close_on_esc_key'       => 'yes',
		'prevent_scroll'                 => 'yes',
		'avoid_multiple_popups'          => 'yes',
		'a11y_navigation'                => '',
		'open_selector'                  => '.open-layout, #open-layout',
		'margin'                         => array( 'unit' => 'px', 'top' => '10', 'right' => '0', 'bottom' => '10', 'left' => '0', 'isLinked' => false ),
		'padding'                        => array( 'unit' => 'px', 'top' => '30', 'right' => '30', 'bottom' => '30', 'left' => '30', 'isLinked' => true ),
		'padding_mobile'                 => array( 'unit' => 'px', 'top' => '10', 'right' => '10', 'bottom' => '10', 'left' => '10', 'isLinked' => true ),
		'classes'                        => 'my-popup  promo',
		'content_wrapper_html_tag'       => 'section',
	)
);
$p_screen = $popup(
	'screen',
	$body( 'Full screen popup' ),
	array(
		'height_type'      => 'fit_to_screen',
		'content_position' => 'center',
		'width'            => array( 'unit' => 'vw', 'size' => 100 ),
		'overlay'          => '',
		'close_button'     => '',
		'close_button_delay' => 3,
		'exit_animation'   => 'zoomOut',
	)
);
$p_triggers = $popup(
	'triggers',
	$body( 'Triggers popup' ),
	array(),
	array(
		'triggers' => array(
			'page_load'               => 'yes',
			'page_load_delay'         => 1.5,
			'scrolling'               => 'yes',
			'scrolling_direction'     => 'up',
			'scrolling_offset'        => 30,
			'scrolling_to'            => 'yes',
			'scrolling_to_selector'   => '#target',
			'click'                   => 'yes',
			'click_times'             => 3,
			'inactivity'              => 'yes',
			'inactivity_time'         => 12,
			'exit_intent'             => 'yes',
			'adblock_detection'       => 'yes',
			'adblock_detection_delay' => 1,
		),
		'timing'   => array(),
	)
);
$p_trigger_defaults = $popup(
	'trigger defaults',
	$body( 'Trigger defaults popup' ),
	array(),
	array(
		'triggers' => array(
			'page_load'         => 'yes',
			'scrolling'         => 'yes',
			'scrolling_to'      => 'yes',
			'click'             => 'yes',
			'inactivity'        => 'yes',
			'exit_intent'       => 'yes',
			'adblock_detection' => 'yes',
			'page_load_delay'   => '',
		),
		'timing'   => array(),
	)
);
$p_timing = $popup(
	'timing',
	$body( 'Timing popup' ),
	array(),
	array(
		'triggers' => array( 'page_load' => 'yes' ),
		'timing'   => array(
			'page_views'        => 'yes',
			'page_views_views'  => 5,
			'sessions'          => 'yes',
			'sessions_sessions' => 3,
			'times'             => 'yes',
			'times_times'       => 2,
			'times_period'      => 'week',
			'times_count'       => 'close',
			'url'               => 'yes',
			'url_action'        => 'regex',
			'url_url'           => 'example\\.(com|org)',
			'sources'           => 'yes',
			'sources_sources'   => array( 'search', 'internal' ),
			'logged_in'         => 'yes',
			'logged_in_users'   => 'custom',
			'logged_in_roles'   => array( 'administrator', 'editor' ),
			'devices'           => 'yes',
			'devices_devices'   => array( 'desktop', 'tablet' ),
			'browsers'          => 'yes',
			'browsers_browsers' => 'custom',
			'browsers_browsers_options' => array( 'chrome', 'firefox' ),
		),
	)
);
$p_timing_defaults = $popup(
	'timing defaults',
	$body( 'Timing defaults popup' ),
	array(),
	array(
		'triggers' => array( 'exit_intent' => 'yes' ),
		'timing'   => array(
			'page_views' => 'yes',
			'sessions'   => 'yes',
			'times'      => 'yes',
			'url'        => 'yes',
			'sources'    => 'yes',
			'logged_in'  => 'yes',
			'devices'    => 'yes',
			'browsers'   => 'yes',
			'url_url'    => 'news',
		),
	)
);
$p_off = $popup(
	'groups off',
	$body( 'Groups off popup' ),
	array(),
	array(
		// Options of switched-off groups are saved but must not reach the page.
		'triggers' => array( 'page_load' => '', 'page_load_delay' => 4, 'click' => 'yes', 'click_times' => 2 ),
		'timing'   => array( 'times' => '', 'times_times' => 9, 'devices' => 'yes', 'devices_devices' => array( 'mobile' ) ),
	)
);

// Popups only opened by links or forms (no conditions).
$p_linked = $popup( 'linked', $body( 'Linked popup' ), array( 'entrance_animation' => 'slideInRight' ), array( 'triggers' => array( 'page_load' => 'yes' ), 'timing' => array( 'times' => 'yes' ) ) );
$p_form   = $popup( 'form target', $body( 'Form target popup' ) );
$p_draft  = $popup( 'draft', $body( 'Draft popup' ), array(), null, 'draft' );
$p_closer = $popup(
	'closer',
	array(
		ob_c(
			array(
				ob_w( 'button', array( 'text' => 'Close', '__dynamic__' => $link( array( 'action' => 'close' ) ) ) ),
				ob_w( 'button', array( 'text' => 'Never again', '__dynamic__' => $link( array( 'action' => 'close', 'do_not_show_again' => 'yes' ) ) ) ),
				ob_w( 'form', array( 'submit_actions' => array( 'popup' ), 'popup_action' => 'close', 'popup_action_do_not_show_again' => 'yes' ) ),
			)
		),
	)
);

// Time rules: `schedule_server_datetime` is the site clock at render time (differs by seconds between renders).
$p_schedule = $popup(
	'schedule',
	$body( 'Schedule popup' ),
	array(),
	array(
		'triggers' => array( 'page_load' => 'yes' ),
		'timing'   => array( 'schedule' => 'yes', 'schedule_timezone' => 'visitor', 'schedule_start_date' => '2026-01-01 10:00', 'schedule_end_date' => '2030-12-31 18:30' ),
	)
);

// A popup whose content opens another popup, and one with custom CSS (private status: never printed).
$p_nested = $popup(
	'nested',
	array( ob_c( array( ob_w( 'button', array( 'text' => 'Next', '__dynamic__' => $link( array( 'popup' => (string) $p_form ) ) ) ) ) ) ),
	array( 'custom_css' => "selector .dialog-message { outline: 1px solid red; }\nselector { z-index: 10000; }" ),
	array( 'triggers' => array( 'click' => 'yes' ), 'timing' => array() )
);
$p_private = $popup( 'private', $body( 'Private popup' ), array(), null, 'private' );

// Shown everywhere but on pages: the post and archive cases.
$p_general = $popup( 'general', $body( 'General popup' ), array(), array( 'triggers' => array( 'page_load' => 'yes' ), 'timing' => array() ) );
$conditions( $p_general, array( 'include/general', 'exclude/singular/page' ) );
$p_archive = $popup( 'archive', $body( 'Archive popup' ), array( 'width' => array( 'unit' => 'px', 'size' => 300 ) ) );
$conditions( $p_archive, array( 'include/archive/category/' . $ids['cat'] ) );
$p_post = $popup( 'post', $body( 'Post popup' ) );
$conditions( $p_post, array( 'include/singular/post/' . $ids['post2'] ) );
$p_draft_cond = $popup( 'draft with conditions', $body( 'Draft popup' ), array(), null, 'draft' );
$conditions( $p_draft_cond, array( 'include/general' ) );

update_option( 'ob_popups_ids', compact( 'p_default', 'p_linked', 'p_form', 'p_closer', 'p_general' ) );

return array(
	'popups-none'             => $page( 'No popup here', array() ),
	'popups-default'          => $page( 'Default popup page', array( $p_default ) ),
	'popups-empty'            => $page( 'Empty popup page', array( $p_empty ) ),
	'popups-layout'           => $page( 'Layout popup page', array( $p_layout ) ),
	'popups-screen'           => $page( 'Screen popup page', array( $p_screen ) ),
	'popups-triggers'         => $page( 'Triggers page', array( $p_triggers ) ),
	'popups-trigger-defaults' => $page( 'Trigger defaults page', array( $p_trigger_defaults ) ),
	'popups-timing'           => $page( 'Timing page', array( $p_timing ) ),
	'popups-timing-defaults'  => $page( 'Timing defaults page', array( $p_timing_defaults ) ),
	'popups-groups-off'       => $page( 'Groups off page', array( $p_off ) ),
	'popups-multi'            => $page( 'Several popups', array( $p_default, $p_triggers, $p_screen ) ),
	'popups-tag'              => $page(
		'Popup links',
		array(),
		array(
			ob_c(
				array(
					ob_w( 'button', array( 'text' => 'Open', '__dynamic__' => $link( array( 'popup' => (string) $p_linked ) ) ) ),
					ob_w( 'button', array( 'text' => 'Toggle', '__dynamic__' => $link( array( 'action' => 'toggle', 'popup' => (string) $p_linked ) ) ) ),
					ob_w( 'heading', array( 'title' => 'Heading link', '__dynamic__' => $link( array( 'popup' => (string) $p_closer ) ) ) ),
					ob_w( 'button', array( 'text' => 'Close', '__dynamic__' => $link( array( 'action' => 'close' ) ) ) ),
					ob_w( 'button', array( 'text' => 'Draft', '__dynamic__' => $link( array( 'popup' => (string) $p_draft ) ) ) ),
					ob_w( 'button', array( 'text' => 'None', '__dynamic__' => $link( array( 'action' => 'open' ) ) ) ),
				)
			),
		)
	),
	'popups-tag-and-condition' => $page(
		'Popup link and condition',
		array( $p_default ),
		array( ob_c( array( ob_w( 'button', array( 'text' => 'Open', '__dynamic__' => $link( array( 'popup' => (string) $p_default ) ) ) ) ) ) )
	),
	'popups-form'             => $page(
		'Form opens popup',
		array(),
		array(
			ob_c(
				array(
					ob_w( 'form', array( 'submit_actions' => array( 'email', 'popup' ), 'popup_action' => 'open', 'popup_action_popup_id' => (string) $p_form ) ),
					ob_w( 'form', array( 'submit_actions' => array( 'popup' ), 'popup_action' => 'open' ) ),
					ob_w( 'form', array( 'submit_actions' => array( 'email' ), 'popup_action' => 'open', 'popup_action_popup_id' => (string) $p_linked ) ),
				)
			),
		)
	),
	'popups-schedule'         => $page( 'Schedule page', array( $p_schedule ) ),
	'popups-canvas'           => array( 'settings' => array( 'template' => 'elementor_canvas' ) ) + $page( 'Canvas page', array( $p_trigger_defaults ), array( ob_c( array( ob_w( 'button', array( 'text' => 'Open', '__dynamic__' => $link( array( 'action' => 'toggle', 'popup' => (string) $p_closer ) ) ) ) ) ) ) ),
	'popups-full-width'       => array( 'settings' => array( 'template' => 'elementor_header_footer' ) ) + $page( 'Full width page', array( $p_screen ) ),
	'popups-nested'           => $page( 'Nested popups', array( $p_nested, $p_private ) ),
	'popups-atomic-form'      => $page(
		'Atomic form opens popup',
		array(),
		array(
			array(
				'id'       => ob_id(),
				'elType'   => 'e-form',
				'isInner'  => false,
				'settings' => array(
					'actions-after-submit' => array( '$$type' => 'string-array', 'value' => array( array( '$$type' => 'string', 'value' => 'popup' ) ) ),
					'popup-action'         => array( '$$type' => 'string', 'value' => 'open' ),
					'popup-id'             => array( '$$type' => 'query', 'value' => array( 'id' => array( '$$type' => 'number', 'value' => $p_linked ), 'label' => array( '$$type' => 'string', 'value' => 'Linked' ) ) ),
				),
				'elements' => array(
					array( 'id' => ob_id(), 'elType' => 'widget', 'widgetType' => 'e-form-submit-button', 'settings' => (object) array(), 'elements' => array() ),
				),
			),
		)
	),
	'popups-post'             => array(
		'elements' => array( ob_c( array( ob_w( 'heading', array( 'title' => 'Post view' ) ) ) ) ),
		'path'     => wp_make_link_relative( get_permalink( $ids['post2'] ) ),
	),
	'popups-archive'          => array(
		'elements' => array( ob_c( array( ob_w( 'heading', array( 'title' => 'Archive view' ) ) ) ) ),
		'path'     => wp_make_link_relative( get_category_link( $ids['cat'] ) ),
	),
	'popups-home'             => array(
		'elements' => array( ob_c( array( ob_w( 'heading', array( 'title' => 'Front view' ) ) ) ) ),
		'path'     => '/?s=popup',
	),
);
