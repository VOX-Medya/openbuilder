<?php
// Effects family: sticky, motion effects, display conditions, scroll snap, custom code.
// Page transitions live in effects-pt*.php because they are site wide (kit) settings.

// Keep the kit free of page transition settings for this batch.
$ob_fx_kit = \Elementor\Plugin::$instance->kits_manager->get_active_kit();
if ( $ob_fx_kit ) {
	$ob_fx_kit_settings = (array) $ob_fx_kit->get_meta( '_elementor_page_settings' );
	foreach ( array_keys( $ob_fx_kit_settings ) as $ob_fx_key ) {
		if ( 0 === strpos( $ob_fx_key, 'settings_page_transitions_' ) ) {
			unset( $ob_fx_kit_settings[ $ob_fx_key ] );
		}
	}
	$ob_fx_kit->update_meta( '_elementor_page_settings', $ob_fx_kit_settings );
	\Elementor\Plugin::$instance->files_manager->clear_cache();
}

if ( ! function_exists( 'ob_fx_section' ) ) {
	function ob_fx_section( $columns, $settings = array(), $inner = false ) {
		return array( 'id' => ob_id(), 'elType' => 'section', 'settings' => (object) $settings, 'elements' => $columns, 'isInner' => $inner );
	}
	function ob_fx_column( $elements, $settings = array() ) {
		return array( 'id' => ob_id(), 'elType' => 'column', 'settings' => (object) array_merge( array( '_column_size' => 100 ), $settings ), 'elements' => $elements, 'isInner' => false );
	}
	function ob_fx_inner( $elements, $settings = array() ) {
		$c            = ob_c( $elements, $settings );
		$c['isInner'] = true;
		return $c;
	}
	function ob_fx_size( $size, $unit = 'px' ) {
		return array( 'unit' => $unit, 'size' => $size, 'sizes' => array() );
	}
	function ob_fx_range( $start, $end ) {
		return array( 'unit' => '%', 'size' => '', 'sizes' => array( 'start' => $start, 'end' => $end ) );
	}
	function ob_fx_dc( $groups ) {
		return array( wp_json_encode( $groups ) );
	}
	function ob_fx_snippet( $title, $location, $priority, $code, $conditions = null, $status = 'publish', $extra = array() ) {
		$id = wp_insert_post(
			array(
				'post_type'   => 'elementor_snippet',
				'post_title'  => $title,
				'post_status' => $status,
				'post_author' => 1,
			)
		);
		update_post_meta( $id, '_elementor_location', $location );
		update_post_meta( $id, '_elementor_priority', $priority );
		update_post_meta( $id, '_elementor_code', wp_slash( $code ) );
		update_post_meta( $id, '_elementor_extra_options', $extra );
		update_post_meta( $id, '_elementor_template_type', 'code_snippet' );
		if ( null !== $conditions ) {
			update_post_meta( $id, '_elementor_conditions', $conditions );
		}
		return $id;
	}
}

$ob_fx_ids  = get_option( 'ob_parity_ids', array() );
$ob_fx_post = isset( $ob_fx_ids['post1'] ) ? (int) $ob_fx_ids['post1'] : 0;
$ob_fx_page = isset( $ob_fx_ids['page1'] ) ? (int) $ob_fx_ids['page1'] : 0;

$heading = function ( $text, $extra = array() ) {
	return ob_w( 'heading', array_merge( array( 'title' => $text ), $extra ) );
};

$motion_scroll = array(
	'motion_fx_motion_fx_scrolling'  => 'yes',
	'motion_fx_translateY_effect'    => 'yes',
	'motion_fx_translateY_direction' => 'negative',
	'motion_fx_translateY_speed'     => ob_fx_size( 6.5 ),
	'motion_fx_translateY_affectedRange' => ob_fx_range( 10, 90 ),
	'motion_fx_translateX_effect'    => 'yes',
	'motion_fx_opacity_effect'       => 'yes',
	'motion_fx_opacity_direction'    => 'in-out-in',
	'motion_fx_opacity_level'        => ob_fx_size( 5 ),
	'motion_fx_opacity_range'        => ob_fx_range( 30, 70 ),
	'motion_fx_blur_effect'          => 'yes',
	'motion_fx_rotateZ_effect'       => 'yes',
	'motion_fx_rotateZ_speed'        => ob_fx_size( 2 ),
	'motion_fx_scale_effect'         => 'yes',
	'motion_fx_scale_direction'      => 'out-in-out',
	'motion_fx_transform_origin_x'   => 'left',
	'motion_fx_transform_origin_y'   => 'bottom',
	'motion_fx_devices'              => array( 'desktop', 'tablet' ),
	'motion_fx_range'                => 'page',
);

$motion_mouse = array(
	'motion_fx_motion_fx_mouse'      => 'yes',
	'motion_fx_mouseTrack_effect'    => 'yes',
	'motion_fx_mouseTrack_direction' => 'negative',
	'motion_fx_mouseTrack_speed'     => ob_fx_size( 3 ),
	'motion_fx_tilt_effect'          => 'yes',
	'motion_fx_tilt_speed'           => ob_fx_size( 7 ),
);

$bg_image = array(
	'background_background' => 'classic',
	'background_image'      => array( 'url' => wp_get_attachment_url( isset( $ob_fx_ids['att'] ) ? $ob_fx_ids['att'] : 0 ), 'id' => isset( $ob_fx_ids['att'] ) ? $ob_fx_ids['att'] : 0, 'size' => '' ),
);

$bg_motion = array(
	'background_motion_fx_motion_fx_scrolling' => 'yes',
	'background_motion_fx_translateY_effect'   => 'yes',
	'background_motion_fx_translateY_speed'    => ob_fx_size( 3 ),
	'background_motion_fx_scale_effect'        => 'yes',
	'background_motion_fx_motion_fx_mouse'     => 'yes',
	'background_motion_fx_mouseTrack_effect'   => 'yes',
	'background_motion_fx_devices'             => array( 'desktop' ),
);

// Snippets for the custom code case are created once the page exists (see `after`).
// A published snippet must exist before the request starts, otherwise the premium
// add-on does not register its snippet document type (run cases twice on a fresh DB).
$ob_fx_keeper = null;
foreach ( get_posts( array( 'post_type' => 'elementor_snippet', 'post_status' => 'any', 'numberposts' => -1 ) ) as $old ) {
	if ( 'OB FX keeper' === $old->post_title && ! $ob_fx_keeper ) {
		$ob_fx_keeper = $old->ID;
		continue;
	}
	wp_delete_post( $old->ID, true );
}
if ( ! $ob_fx_keeper ) {
	ob_fx_snippet( 'OB FX keeper', 'elementor_body_end', 10, '<!-- ob-fx keeper -->' );
	fwrite( STDERR, "Created the keeper snippet: run cases.php once more.\n" );
}

return array(
	'effects-sticky-default'  => array(
		'elements' => array(
			ob_c( array( $heading( 'Sticky header' ) ), array( 'sticky' => 'top' ) ),
			ob_c( array( $heading( 'Not sticky' ) ) ),
		),
	),
	'effects-sticky-options'  => array(
		'elements' => array(
			ob_c(
				array(
					ob_fx_inner(
						array( $heading( 'Inner sticky' ) ),
						array(
							'sticky'                     => 'top',
							'sticky_parent'              => 'yes',
							'sticky_offset'              => 20,
							'sticky_offset_tablet'       => 10,
							'sticky_offset_mobile'       => 0,
							'sticky_effects_offset'      => 100,
							'sticky_anchor_link_offset'  => 50,
							'sticky_anchor_link_offset_mobile' => 30,
						)
					),
					ob_w( 'wp-widget-search', array( 'sticky' => 'bottom', 'sticky_on' => array( 'desktop' ), 'sticky_parent' => 'yes' ) ),
					$heading( 'Optimized widget keeps its data', array( 'sticky' => 'top', 'sticky_offset' => 5 ) ),
				),
				array(
					'sticky'    => 'bottom',
					'sticky_on' => array( 'desktop', 'tablet' ),
					'sticky_effects_offset_tablet' => 40,
					'z_index'   => 5,
				)
			),
		),
	),
	'effects-sticky-section'  => array(
		'elements' => array(
			ob_fx_section(
				array(
					ob_fx_column(
						array(
							$heading( 'Section sticky' ),
							ob_fx_section( array( ob_fx_column( array( ob_w( 'wp-widget-search', array( 'sticky' => 'top' ) ) ) ) ), array( 'sticky' => 'top', 'sticky_parent' => 'yes' ), true ),
						),
						array( 'sticky' => 'top' )
					),
				),
				array( 'sticky' => 'top', 'sticky_offset' => 30 )
			),
		),
	),
	'effects-motion-scroll'   => array(
		'elements' => array(
			ob_c( array( $heading( 'Scroll effects' ) ), $motion_scroll ),
			ob_c( array( ob_w( 'wp-widget-search', array( 'motion_fx_motion_fx_scrolling' => 'yes' ) ) ), array( 'motion_fx_motion_fx_scrolling' => 'yes', 'motion_fx_rotateZ_effect' => 'yes', 'motion_fx_transform_origin_x' => 'right' ) ),
			ob_c( array( $heading( 'Scroll off' ) ), array( 'motion_fx_translateY_effect' => 'yes', 'motion_fx_translateY_speed' => ob_fx_size( 2 ) ) ),
		),
	),
	'effects-motion-mouse'    => array(
		'elements' => array(
			ob_c( array( ob_w( 'wp-widget-search', array_merge( $motion_mouse, array( '_position' => 'fixed' ) ) ), $heading( 'Optimized', $motion_mouse ) ), $motion_mouse ),
			ob_c( array( $heading( 'Both' ) ), array_merge( $motion_mouse, $motion_scroll ) ),
		),
	),
	'effects-motion-section'  => array(
		'elements' => array(
			ob_fx_section(
				array(
					ob_fx_column( array( $heading( 'In column' ) ), array_merge( $motion_mouse, $bg_image, $bg_motion ) ),
					ob_fx_column( array( ob_w( 'wp-widget-search', $motion_scroll ) ), array_merge( $motion_scroll, array( '_column_size' => 50 ) ) ),
				),
				array_merge( $motion_mouse, $motion_scroll, $bg_image, $bg_motion )
			),
		),
	),
	'effects-motion-background' => array(
		'elements' => array(
			ob_c( array( $heading( 'Classic background' ) ), array_merge( $bg_image, $bg_motion ) ),
			ob_c( array( $heading( 'Gradient background' ) ), array_merge( $bg_motion, array( 'background_background' => 'gradient', 'background_color' => '#112233', 'background_color_b' => '#445566' ) ) ),
			ob_c( array( $heading( 'No background' ) ), $bg_motion ),
		),
	),
	'effects-display-conditions' => array(
		'elements' => array(
			ob_c(
				array(
					$heading( 'Visible: logged out', array( 'e_display_conditions' => ob_fx_dc( array( array( array( 'condition' => 'login_status', 'comparator' => 'is', 'status' => 'logged_out' ) ) ) ) ) ),
					$heading( 'Hidden: logged in', array( 'e_display_conditions' => ob_fx_dc( array( array( array( 'condition' => 'login_status', 'comparator' => 'is', 'status' => 'logged_in' ) ) ) ) ) ),
					$heading( 'Visible: legacy flat list', array( 'e_display_conditions' => ob_fx_dc( array( array( 'condition' => 'login_status', 'comparator' => 'is', 'status' => 'logged_out' ) ) ) ) ),
					$heading( 'Visible: or group', array( 'e_display_conditions' => ob_fx_dc( array( array( array( 'condition' => 'login_status', 'comparator' => 'is', 'status' => 'logged_in' ) ), array( array( 'condition' => 'day_of_the_week', 'comparator' => 'is_one_of', 'days' => array( 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday' ) ) ) ) ) ) ),
					$heading( 'Hidden: and group', array( 'e_display_conditions' => ob_fx_dc( array( array( array( 'condition' => 'login_status', 'comparator' => 'is', 'status' => 'logged_out' ), array( 'condition' => 'day_of_the_week', 'comparator' => 'is_none_of', 'days' => array( 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday' ) ) ) ) ) ) ),
					$heading( 'Visible: unknown condition', array( 'e_display_conditions' => ob_fx_dc( array( array( array( 'condition' => 'nope', 'comparator' => 'is' ) ) ) ) ) ),
					$heading( 'Visible: empty', array( 'e_display_conditions' => array( '[]' ) ) ),
					$heading( 'Visible: role none of', array( 'e_display_conditions' => ob_fx_dc( array( array( array( 'condition' => 'user_role', 'comparator' => 'is_none_of', 'roles' => array( 'administrator' ) ) ) ) ) ) ),
					$heading( 'Hidden: role one of', array( 'e_display_conditions' => ob_fx_dc( array( array( array( 'condition' => 'user_role', 'comparator' => 'is_one_of', 'roles' => array( 'administrator' ) ) ) ) ) ) ),
					$heading( 'Visible: time after midnight', array( 'e_display_conditions' => ob_fx_dc( array( array( array( 'condition' => 'time_of_the_day', 'comparator' => 'is_after_inclusive', 'time' => '01-01-2020 00:00', 'time_type' => 'server' ) ) ) ) ) ),
					$heading( 'Hidden: time before midnight', array( 'e_display_conditions' => ob_fx_dc( array( array( array( 'condition' => 'time_of_the_day', 'comparator' => 'is_before', 'time' => '01-01-2020 00:00' ) ) ) ) ) ),
					$heading( 'Hidden: time invalid', array( 'e_display_conditions' => ob_fx_dc( array( array( array( 'condition' => 'time_of_the_day', 'comparator' => 'is', 'time' => 'soon' ) ) ) ) ) ),
					$heading( 'Visible: date after 2020', array( 'e_display_conditions' => ob_fx_dc( array( array( array( 'condition' => 'current_date', 'comparator' => 'is_after', 'date' => '01-01-2020', 'date_type' => 'server' ) ) ) ) ) ),
					$heading( 'Hidden: date before 2020', array( 'e_display_conditions' => ob_fx_dc( array( array( array( 'condition' => 'current_date', 'comparator' => 'is_before', 'date' => '01-01-2020' ) ) ) ) ) ),
					$heading( 'Hidden: date bad format', array( 'e_display_conditions' => ob_fx_dc( array( array( array( 'condition' => 'current_date', 'comparator' => 'is_after', 'date' => '2020-01-01' ) ) ) ) ) ),
					$heading( 'Visible: published after 2020', array( 'e_display_conditions' => ob_fx_dc( array( array( array( 'condition' => 'date_of_publish', 'comparator' => 'is_after_inclusive', 'date' => '01-01-2020' ) ) ) ) ) ),
					$heading( 'Visible: modified is not 2020', array( 'e_display_conditions' => ob_fx_dc( array( array( array( 'condition' => 'date_of_modification', 'comparator' => 'is_not', 'date' => '01-01-2020' ) ) ) ) ) ),
					$heading( 'Visible: registered after (guest)', array( 'e_display_conditions' => ob_fx_dc( array( array( array( 'condition' => 'user_registration_date', 'comparator' => 'is_after', 'date' => '01-01-2020' ) ) ) ) ) ),
					$heading( 'Visible: no comments', array( 'e_display_conditions' => ob_fx_dc( array( array( array( 'condition' => 'number_of_comments', 'comparator' => 'is', 'number_of_comments' => '0' ) ) ) ) ) ),
					$heading( 'Hidden: at least 3 comments', array( 'e_display_conditions' => ob_fx_dc( array( array( array( 'condition' => 'number_of_comments', 'comparator' => 'is_greater_than_inclusive', 'number_of_comments' => '3' ) ) ) ) ) ),
					$heading( 'Hidden: featured image set', array( 'e_display_conditions' => ob_fx_dc( array( array( array( 'condition' => 'featured_image', 'comparator' => 'is', 'status' => 'set' ) ) ) ) ) ),
					$heading( 'Visible: featured image not set', array( 'e_display_conditions' => ob_fx_dc( array( array( array( 'condition' => 'featured_image', 'comparator' => 'is', 'status' => 'not_set' ) ) ) ) ) ),
					$heading( 'Visible: from url not google', array( 'e_display_conditions' => ob_fx_dc( array( array( array( 'condition' => 'from_url', 'comparator' => 'not_contain', 'from_url' => 'google' ) ) ) ) ) ),
					$heading( 'Hidden: from url google', array( 'e_display_conditions' => ob_fx_dc( array( array( array( 'condition' => 'from_url', 'comparator' => 'contains', 'from_url' => 'google' ) ) ) ) ) ),
					$heading( 'Hidden: in category', array( 'e_display_conditions' => ob_fx_dc( array( array( array( 'condition' => 'in_categories', 'comparator' => 'is', 'categories' => array( array( 'id' => isset( $ob_fx_ids['cat'] ) ? $ob_fx_ids['cat'] : 1 ) ) ) ) ) ) ) ),
					$heading( 'Visible: not in category', array( 'e_display_conditions' => ob_fx_dc( array( array( array( 'condition' => 'in_categories', 'comparator' => 'is_not', 'categories' => array( array( 'id' => 1 ) ) ) ) ) ) ) ),
					$heading( 'Visible: category list empty', array( 'e_display_conditions' => ob_fx_dc( array( array( array( 'condition' => 'in_categories', 'comparator' => 'is', 'categories' => array() ) ) ) ) ) ),
					$heading( 'Hidden: in tag', array( 'e_display_conditions' => ob_fx_dc( array( array( array( 'condition' => 'in_tags', 'comparator' => 'is', 'tags' => array( array( 'id' => 999 ) ) ) ) ) ) ) ),
					$heading( 'Visible: author is admin', array( 'e_display_conditions' => ob_fx_dc( array( array( array( 'condition' => 'page_author', 'comparator' => 'is', 'authors' => array( array( 'id' => 1 ) ) ) ) ) ) ) ),
					$heading( 'Hidden: post author is not admin', array( 'e_display_conditions' => ob_fx_dc( array( array( array( 'condition' => 'post_author', 'comparator' => 'is_not', 'authors' => array( array( 'id' => 1 ) ) ) ) ) ) ) ),
					$heading( 'Hidden: parent page', array( 'e_display_conditions' => ob_fx_dc( array( array( array( 'condition' => 'page_parent', 'comparator' => 'is_one_of', 'pages' => array( array( 'id' => $ob_fx_page ) ) ) ) ) ) ) ),
					$heading( 'Visible: not that parent', array( 'e_display_conditions' => ob_fx_dc( array( array( array( 'condition' => 'page_parent', 'comparator' => 'is_none_of', 'pages' => array( array( 'id' => $ob_fx_page ) ) ) ) ) ) ) ),
					$heading( 'Hidden: page title other', array( 'e_display_conditions' => ob_fx_dc( array( array( array( 'condition' => 'page_title', 'comparator' => 'is', 'titles' => array( array( 'id' => $ob_fx_page ) ) ) ) ) ) ) ),
					$heading( 'Visible: post title not other', array( 'e_display_conditions' => ob_fx_dc( array( array( array( 'condition' => 'post_title', 'comparator' => 'is_not', 'titles' => array( array( 'id' => $ob_fx_post ) ) ) ) ) ) ) ),
					$heading( 'Hidden: archive of category', array( 'e_display_conditions' => ob_fx_dc( array( array( array( 'condition' => 'archive_of_categories', 'comparator' => 'is', 'categories' => array( array( 'id' => 1 ) ) ) ) ) ) ) ),
					$heading( 'Visible: not archive of tag', array( 'e_display_conditions' => ob_fx_dc( array( array( array( 'condition' => 'archive_of_tags', 'comparator' => 'is_not', 'tags' => array( array( 'id' => 1 ) ) ) ) ) ) ) ),
					$heading( 'Visible: archive of authors empty', array( 'e_display_conditions' => ob_fx_dc( array( array( array( 'condition' => 'archive_of_authors', 'comparator' => 'is', 'authors' => array() ) ) ) ) ) ),
					$heading( 'Hidden: archive of author', array( 'e_display_conditions' => ob_fx_dc( array( array( array( 'condition' => 'archive_of_authors', 'comparator' => 'is', 'authors' => array( array( 'id' => 1 ) ) ) ) ) ) ) ),
					$heading( 'Visible: dynamic title contains', array( 'e_display_conditions' => ob_fx_dc( array( array( array( 'condition' => 'dynamic_tags', 'dynamic_tag' => 'archive_title', 'comparator' => 'contains', 'dynamic_tag_value' => 'effects-display' ) ) ) ) ) ),
					$heading( 'Hidden: dynamic bio not empty', array( 'e_display_conditions' => ob_fx_dc( array( array( array( 'condition' => 'dynamic_tags', 'dynamic_tag' => 'author_info_bio', 'comparator' => 'is_not_empty', 'dynamic_tag_value' => '' ) ) ) ) ) ),
					$heading( 'Visible: custom field is', array( 'e_display_conditions' => ob_fx_dc( array( array( array( 'condition' => 'dynamic_tags', 'dynamic_tag' => 'ob_fx_field', 'comparator' => 'is', 'dynamic_tag_value' => 'Blue' ) ) ) ) ) ),
					$heading( 'Hidden: missing custom field', array( 'e_display_conditions' => ob_fx_dc( array( array( array( 'condition' => 'dynamic_tags', 'dynamic_tag' => 'ob_fx_missing', 'comparator' => 'is_empty', 'dynamic_tag_value' => '' ) ) ) ) ) ),
					$heading( 'Hidden: featured image alt', array( 'e_display_conditions' => ob_fx_dc( array( array( array( 'condition' => 'dynamic_tags', 'dynamic_tag' => 'featured_image_data_alt', 'comparator' => 'is_empty', 'dynamic_tag_value' => '' ) ) ) ) ) ),
				)
			),
			ob_c(
				array( $heading( 'Child of hidden container' ), ob_c( array( $heading( 'Grandchild' ) ) ) ),
				array( 'e_display_conditions' => ob_fx_dc( array( array( array( 'condition' => 'login_status', 'comparator' => 'is', 'status' => 'logged_in' ) ) ) ) )
			),
			ob_c( array( $heading( 'After the hidden container' ) ) ),
			ob_fx_section(
				array(
					ob_fx_column( array( $heading( 'Hidden column' ) ), array( '_column_size' => 50, 'e_display_conditions' => ob_fx_dc( array( array( array( 'condition' => 'login_status', 'comparator' => 'is', 'status' => 'logged_in' ) ) ) ) ) ),
					ob_fx_column( array( $heading( 'Visible column' ) ), array( '_column_size' => 50 ) ),
				)
			),
			ob_fx_section(
				array( ob_fx_column( array( $heading( 'Hidden section' ) ) ) ),
				array( 'e_display_conditions' => ob_fx_dc( array( array( array( 'condition' => 'login_status', 'comparator' => 'is', 'status' => 'logged_in' ) ) ) ) )
			),
		),
		'after'    => function ( $id ) {
			update_post_meta( $id, 'ob_fx_field', 'blue' );
		},
	),
	'effects-scroll-snap'     => array(
		'elements' => array(
			ob_c( array( $heading( 'Snap one' ) ) ),
			ob_c( array( $heading( 'Snap two' ) ) ),
		),
		'settings' => array(
			'scroll_snap'                => 'yes',
			'scroll_snap_position'       => 'center',
			'scroll_snap_position_mobile' => 'end',
			'scroll_snap_padding'        => ob_fx_size( 40 ),
			'scroll_snap_padding_tablet' => ob_fx_size( 2, 'em' ),
			'force_stop'                 => 'always',
		),
	),
	'effects-scroll-snap-default' => array(
		'elements' => array( ob_c( array( $heading( 'Snap defaults' ) ) ) ),
		'settings' => array( 'scroll_snap' => 'yes' ),
	),
	'effects-scroll-snap-post' => array(
		'type'     => 'wp-post',
		'elements' => array( ob_c( array( $heading( 'Snap on a post' ) ) ) ),
		'settings' => array( 'scroll_snap' => 'yes', 'force_stop_tablet' => 'always', 'scroll_snap_padding_mobile' => ob_fx_size( 1, 'rem' ) ),
	),
	'effects-combined'        => array(
		'elements' => array(
			ob_c(
				array(
					ob_w(
						'wp-widget-search',
						array_merge(
							$motion_mouse,
							array(
								'_animation'                   => 'fadeInUp',
								'_transform_rotateZ_effect'    => 'yes',
								'_transform_rotateZ_effect_hover' => '',
								'sticky'                       => 'top',
								'e_display_conditions'         => ob_fx_dc( array( array( array( 'condition' => 'login_status', 'comparator' => 'is', 'status' => 'logged_out' ) ) ) ),
							)
						)
					),
				),
				array_merge(
					$motion_scroll,
					$bg_image,
					$bg_motion,
					array(
						'animation'        => 'zoomIn',
						'animation_delay'  => 200,
						'sticky'           => 'top',
						'sticky_on'        => array( 'mobile' ),
						'_element_id'      => 'combo',
					)
				)
			),
		),
	),
	'effects-scroll-snap-off' => array(
		'elements' => array( ob_c( array( $heading( 'Snap off' ) ) ) ),
		'settings' => array( 'scroll_snap' => '', 'scroll_snap_position' => 'center', 'force_stop' => 'always' ),
	),
	'effects-custom-code'     => array(
		'elements' => array( ob_c( array( $heading( 'Custom code' ) ) ) ),
		'after'    => function ( $id ) {
			ob_fx_snippet( 'Head low', 'elementor_head', 5, "<style>.ob-fx-head-low{color:red}</style>\n<meta name=\"ob-fx\" content=\"low\">", array( 'include/singular/page/' . $id ) );
			ob_fx_snippet( 'Head high', 'elementor_head', 1, '<style>.ob-fx-head-high{color:blue}</style>', array( 'include/general' ) );
			ob_fx_snippet( 'Head excluded', 'elementor_head', 2, '<style>.ob-fx-excluded{color:green}</style>', array( 'include/general', 'exclude/singular/page/' . $id ) );
			ob_fx_snippet( 'Head other page', 'elementor_head', 3, '<style>.ob-fx-other{color:green}</style>', array( 'include/singular/page/1' ) );
			ob_fx_snippet( 'Head draft', 'elementor_head', 1, '<style>.ob-fx-draft{color:green}</style>', array( 'include/general' ), 'draft' );
			ob_fx_snippet( 'Head everywhere', 'elementor_head', 10, '<style>.ob-fx-everywhere{color:pink}</style>' );
			ob_fx_snippet( 'Body start', 'elementor_body_start', 1, '<div class="ob-fx-body-start">Body start <!-- comment --></div>', array( 'include/singular' ) );
			ob_fx_snippet( 'Body end jq', 'elementor_body_end', 2, "<div class=\"ob-fx-body-end\">End two</div>\n<style>.ob-fx-end{margin:0}</style>", array( 'include/general' ), 'publish', array( 'ensure_jquery' ) );
			ob_fx_snippet( 'Body end first', 'elementor_body_end', 1, '<div class="ob-fx-body-end-first">End one</div>', array( 'include/singular/page' ) );
			ob_fx_snippet( 'Body end same priority', 'elementor_body_end', 1, '<p class="ob-fx-body-end-tie">Tie</p>', array( 'include/general' ) );
			$tb = class_exists( '\\ElementorPro\\Modules\\ThemeBuilder\\Module' ) ? \ElementorPro\Modules\ThemeBuilder\Module::instance() : \OpenBuilder\ThemeBuilder\Module::instance();
			$tb->get_conditions_manager()->get_cache()->regenerate();
		},
	),
);
