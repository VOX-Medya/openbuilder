<?php
// Shared helpers for parity fixtures and widget cases.
use Elementor\Plugin;

$GLOBALS['ob_seq'] = 0;
function ob_id() {
	return substr( md5( 'ob' . ( ++$GLOBALS['ob_seq'] ) ), 0, 7 );
}
function ob_tag( $name, $settings = array() ) {
	return sprintf( '[elementor-tag id="%s" name="%s" settings="%s"]', ob_id(), $name, rawurlencode( wp_json_encode( (object) $settings ) ) );
}
function ob_w( $type, $settings = array() ) {
	$defaults = array(
		'theme-post-title'          => array( 'title' => 'post-title' ),
		'theme-page-title'          => array( 'title' => 'page-title' ),
		'theme-archive-title'       => array( 'title' => 'archive-title' ),
		'theme-site-title'          => array( 'title' => 'site-title', 'link' => 'site-url' ),
		'theme-site-logo'           => array( 'image' => 'site-logo' ),
		'theme-post-featured-image' => array( 'image' => 'post-featured-image' ),
		'theme-post-excerpt'        => array( 'excerpt' => 'post-excerpt' ),
	);
	if ( isset( $defaults[ $type ] ) && ! isset( $settings['__dynamic__'] ) ) {
		$settings['__dynamic__'] = array();
		foreach ( $defaults[ $type ] as $key => $tag ) {
			$settings['__dynamic__'][ $key ] = ob_tag( $tag );
		}
	}
	return array( 'id' => ob_id(), 'elType' => 'widget', 'widgetType' => $type, 'settings' => (object) $settings, 'elements' => array() );
}
function ob_c( $elements, $settings = array() ) {
	return array( 'id' => ob_id(), 'elType' => 'container', 'settings' => (object) $settings, 'elements' => $elements, 'isInner' => false );
}
function ob_doc( $type, $title, $elements, $conditions = null, $meta = array() ) {
	$doc = Plugin::$instance->documents->create( $type, array( 'post_title' => $title, 'post_status' => 'publish' ), $meta );
	if ( is_wp_error( $doc ) ) {
		fwrite( STDERR, $type . ': ' . $doc->get_error_message() . "\n" );
		exit( 1 );
	}
	$doc->save( array( 'elements' => json_decode( wp_json_encode( $elements ), true ) ) );
	if ( null !== $conditions ) {
		$parts = array();
		foreach ( $conditions as $c ) {
			$p = explode( '/', $c );
			$parts[] = array_combine( array_slice( array( 'type', 'name', 'sub_name', 'sub_id' ), 0, count( $p ) ), $p );
		}
		if ( class_exists( '\\ElementorPro\\Modules\\ThemeBuilder\\Module' ) ) {
			\ElementorPro\Modules\ThemeBuilder\Module::instance()->get_conditions_manager()->save_conditions( $doc->get_main_id(), $parts );
		} else {
			\OpenBuilder\ThemeBuilder\Module::instance()->get_conditions_manager()->save_conditions( $doc->get_main_id(), $parts );
		}
	}
	return $doc->get_main_id();
}

