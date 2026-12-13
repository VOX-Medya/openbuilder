<?php
// Atomic family (v4): display conditions, size variables, dynamic tags in
// atomic props and template styles. These work with the add-on unlicensed.
$s = function ( $value, $type = 'string' ) {
	return array( '$$type' => $type, 'value' => $value );
};
$size = function ( $n, $unit = 'px' ) use ( $s ) {
	return $s( array( 'size' => $n, 'unit' => $unit ), 'size' );
};
// Element with optional local style props (desktop variant).
$el = function ( $type, $settings = array(), $props = null, $children = null ) use ( $s ) {
	$id = ob_id();
	$el = array( 'id' => $id, 'elType' => 'widget', 'widgetType' => $type, 'settings' => $settings, 'elements' => array() );
	if ( null !== $children ) {
		$el = array( 'id' => $id, 'elType' => $type, 'settings' => $settings, 'elements' => $children, 'isInner' => false );
	}
	if ( null !== $props ) {
		$class                      = 'e-' . $id . '-local';
		$el['settings']['classes'] = $s( array( $class ), 'classes' );
		$el['styles']               = array(
			$class => array(
				'id'       => $class,
				'label'    => 'local',
				'type'     => 'class',
				'variants' => array( array( 'meta' => array( 'breakpoint' => 'desktop', 'state' => null ), 'props' => $props, 'custom_css' => null ) ),
			),
		);
	}
	$el['settings'] = (object) $el['settings'];
	return $el;
};
$dc = function ( $groups ) use ( $s ) {
	$out = array();
	foreach ( $groups as $group ) {
		$items = array();
		foreach ( $group as $rule ) {
			$items[] = $s( wp_json_encode( $rule ) );
		}
		$out[] = $s( $items, 'condition-group' );
	}
	return array( 'display-conditions' => $s( $out, 'display-conditions' ) );
};
$title = function ( $text, $extra = array() ) use ( $s ) {
	return array( 'title' => $s( $text, 'escaped-html' ) ) + $extra;
};
$dyn = function ( $name, $settings = array() ) use ( $s ) {
	$out = array();
	foreach ( $settings as $k => $v ) {
		$out[ $k ] = is_bool( $v ) ? $s( $v, 'boolean' ) : $s( $v );
	}
	$groups = array( 'author-info' => 'author', 'author-profile-picture' => 'author', 'comments-number' => 'comments', 'current-date-time' => 'site', 'contact-url' => 'site', 'internal-url' => 'site', 'featured-image-data' => 'media' );
	return $s( array( 'name' => $name, 'group' => isset( $groups[ $name ] ) ? $groups[ $name ] : 'post', 'settings' => (object) $out ), 'dynamic' );
};

// Global variables in the active kit: a color first, then size variables.
$kit = \Elementor\Plugin::$instance->kits_manager->get_active_kit();
if ( class_exists( '\Elementor\Modules\Variables\Storage\Variables_Repository' ) ) {
	$data = array(
		'e-gv-ob1' => array( 'type' => 'global-color-variable', 'label' => 'ob-brand', 'value' => '#aa3300', 'order' => 1 ),
		'e-gv-ob2' => array( 'type' => 'global-size-variable', 'label' => 'ob-space', 'value' => '32px', 'order' => 2 ),
		'e-gv-ob3' => array( 'type' => 'global-size-variable', 'label' => 'ob-text', 'value' => '1.5rem', 'order' => 3 ),
		'e-gv-ob4' => array( 'type' => 'global-font-variable', 'label' => 'ob-font', 'value' => 'Georgia', 'order' => 4 ),
		'e-gv-ob5' => array( 'type' => 'global-size-variable', 'label' => 'ob-cols', 'value' => '3fr', 'order' => 5 ),
		'e-gv-ob6' => array( 'type' => 'global-custom-size-variable', 'label' => 'ob-calc', 'value' => 'calc(100% - 20px)', 'order' => 6 ),
	);
	$collection = \Elementor\Modules\Variables\Storage\Variables_Collection::hydrate( array( 'data' => $data, 'watermark' => 1, 'version' => 1 ) );
	( new \Elementor\Modules\Variables\Storage\Variables_Repository( $kit ) )->save( $collection );
}

// A saved section template holding an atomic element with local styles.
$tpl = ob_doc( 'section', 'Case atomic template', array( $el( 'e-div-block', array(), array( 'padding' => $size( 21 ), 'background' => $s( array( 'color' => $s( '#00aa77', 'color' ) ), 'background' ) ), array( $el( 'e-heading', $title( 'From template' ), array( 'color' => $s( '#123456', 'color' ) ) ) ) ) ) );

$dynamic_elements = array(
			$el(
				'e-div-block',
				array(),
				null,
				array(
					$el( 'e-heading', array( 'title' => $dyn( 'author-info', array( 'key' => 'url' ) ) ) ),
					$el( 'e-heading', array( 'title' => $dyn( 'post-terms', array( 'taxonomy' => 'post_tag', 'separator' => ' + ' ) ) ) ),
					$el( 'e-heading', array( 'title' => $dyn( 'comments-number', array( 'format_many_comments' => '{number} replies' ) ) ) ),
					$el( 'e-heading', array( 'title' => $dyn( 'current-date-time', array( 'date_format' => 'Y', 'time_format' => '' ) ) ) ),
					$el( 'e-heading', array( 'title' => $dyn( 'post-custom-field', array( 'key' => 'ob_field' ) ) ) ),
					$el( 'e-paragraph', array( 'paragraph' => $dyn( 'featured-image-data', array( 'attachment_data' => 'caption' ) ) ) ),
					$el( 'e-button', array( 'text' => $s( 'Mail', 'escaped-html' ), 'link' => $s( array( 'destination' => $dyn( 'contact-url', array( 'link_type' => 'email', 'mail_to' => 'hi@example.com', 'mail_subject' => 'Hello you' ) ) ), 'link' ) ) ),
					$el( 'e-button', array( 'text' => $s( 'Post', 'escaped-html' ), 'link' => $s( array( 'destination' => $dyn( 'internal-url', array( 'type' => 'post', 'post_id' => '7' ) ) ), 'link' ) ) ),
					$el( 'e-image', array( 'image' => $s( array( 'src' => $dyn( 'author-profile-picture' ) ), 'image' ) ) ),
				)
			),
		);

return array(
	'atomic-display-conditions' => array(
		'elements' => array(
			$el(
				'e-div-block',
				array(),
				null,
				array(
					$el( 'e-heading', $title( 'Visible: logged out' ) + $dc( array( array( array( 'condition' => 'login_status', 'comparator' => 'is', 'status' => 'logged_out' ) ) ) ) ),
					$el( 'e-heading', $title( 'Hidden: logged in' ) + $dc( array( array( array( 'condition' => 'login_status', 'comparator' => 'is', 'status' => 'logged_in' ) ) ) ) ),
					$el( 'e-heading', $title( 'Visible: or group' ) + $dc( array( array( array( 'condition' => 'login_status', 'comparator' => 'is', 'status' => 'logged_in' ) ), array( array( 'condition' => 'current_date', 'comparator' => 'is_after', 'date' => '01-01-2020', 'date_type' => 'server' ) ) ) ) ),
					$el( 'e-heading', $title( 'Hidden: and group' ) + $dc( array( array( array( 'condition' => 'login_status', 'comparator' => 'is', 'status' => 'logged_out' ), array( 'condition' => 'current_date', 'comparator' => 'is_before', 'date' => '01-01-2020' ) ) ) ) ),
					$el( 'e-heading', $title( 'Visible: empty' ) + array( 'display-conditions' => $s( array(), 'display-conditions' ) ) ),
					$el( 'e-heading', $title( 'Hidden: page title' ) + $dc( array( array( array( 'condition' => 'page_title', 'comparator' => 'is', 'titles' => array( array( 'id' => 9 ) ) ) ) ) ) ),
					$el( 'e-div-block', $dc( array( array( array( 'condition' => 'login_status', 'comparator' => 'is', 'status' => 'logged_in' ) ) ) ), array( 'padding' => $size( 5 ) ), array( $el( 'e-heading', $title( 'Hidden child' ) ) ) ),
					$el( 'e-div-block', $dc( array( array( array( 'condition' => 'login_status', 'comparator' => 'is', 'status' => 'logged_out' ) ) ) ), null, array( $el( 'e-paragraph', array( 'paragraph' => $s( 'Visible child', 'escaped-html' ) ) ) ) ),
					ob_w( 'heading', array( 'title' => 'Classic hidden', 'e_display_conditions' => array( wp_json_encode( array( array( array( 'condition' => 'login_status', 'comparator' => 'is', 'status' => 'logged_in' ) ) ) ) ) ) ),
				)
			),
		),
	),
	'atomic-variables' => array(
		'elements' => array(
			$el(
				'e-div-block',
				array(),
				array( 'padding' => $s( 'e-gv-ob2', 'global-size-variable' ), 'width' => $s( 'e-gv-ob6', 'global-size-variable' ) ),
				array(
					$el( 'e-heading', $title( 'Sized text' ), array( 'font-size' => $s( 'e-gv-ob3', 'global-size-variable' ), 'color' => $s( 'e-gv-ob1', 'global-color-variable' ), 'font-family' => $s( 'e-gv-ob4', 'global-font-variable' ) ) ),
					$el( 'e-heading', $title( 'Missing variable' ), array( 'font-size' => $s( 'e-gv-nope', 'global-size-variable' ), 'margin' => $s( 'e-gv-ob2', 'global-size-variable' ) ) ),
					$el( 'e-grid', array(), array( 'grid-template-columns' => $s( 'e-gv-ob5', 'global-size-variable' ), 'gap' => $s( 'e-gv-ob2', 'global-size-variable' ) ), array( $el( 'e-paragraph', array( 'paragraph' => $s( 'Cell', 'escaped-html' ) ) ) ) ),
				)
			),
		),
	),
	'atomic-dynamic' => array(
		'elements' => array( $el( 'e-div-block', array(), null, array( $el( 'e-heading', $title( 'placeholder' ) ) ) ) ),
		'after'    => function ( $id ) use ( $dynamic_elements ) {
			$base = get_option( 'ob_parity_ids' );
			set_post_thumbnail( $id, $base['att'] );
			$tag = get_term_by( 'name', 'Tag One', 'post_tag' );
			if ( $tag ) {
				wp_set_object_terms( $id, array( (int) $tag->term_id ), 'post_tag' );
			}
			update_post_meta( $id, 'ob_field', 'Atomic <em>meta</em>' );
			// Dynamic props as the editor saves them (CLI saves cannot validate tag settings).
			update_post_meta( $id, '_elementor_data', wp_slash( wp_json_encode( $dynamic_elements ) ) );
		},
	),
	'atomic-template-styles' => array(
		'elements' => array(
			ob_c( array( ob_w( 'template', array( 'template_id' => (string) $tpl ) ), ob_w( 'shortcode', array( 'shortcode' => '[elementor-template id="' . $tpl . '"]' ) ) ) ),
		),
	),
);
