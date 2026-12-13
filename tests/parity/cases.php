<?php
// Creates one page per widget case. Run with the premium add-on active.
// Usage: php boot.php cases.php [family ...]   (no family = every file in cases/)
// Writes the page list to cases-urls.txt (name path).
require_once __DIR__ . '/helpers.php';

$families = $GLOBALS['ob_args'];
$files    = glob( __DIR__ . '/cases/*.php' );
sort( $files );
$ids  = get_option( 'ob_parity_ids', array() );
$urls = array();

foreach ( $files as $file ) {
	$family = basename( $file, '.php' );
	if ( $families && ! in_array( $family, $families, true ) ) {
		continue;
	}
	$GLOBALS['ob_seq'] = crc32( $family ) % 100000; // Stable element ids per family.
	$cases = include $file;
	foreach ( $cases as $slug => $case ) {
		$name = 'case-' . $slug;
		foreach ( get_posts( array( 'name' => $name, 'post_type' => array( 'page', 'elementor_library' ), 'post_status' => 'any', 'numberposts' => -1 ) ) as $old ) {
			wp_delete_post( $old->ID, true );
		}
		$type = isset( $case['type'] ) ? $case['type'] : 'wp-page';
		$doc  = \Elementor\Plugin::$instance->documents->create( $type, array( 'post_title' => $name, 'post_name' => $name, 'post_status' => 'publish' ), isset( $case['meta'] ) ? $case['meta'] : array() );
		if ( is_wp_error( $doc ) ) {
			fwrite( STDERR, "$name: " . $doc->get_error_message() . "\n" );
			continue;
		}
		$data = array( 'elements' => json_decode( wp_json_encode( $case['elements'] ), true ) );
		if ( isset( $case['settings'] ) ) {
			$data['settings'] = $case['settings'];
		}
		$doc->save( $data );
		if ( ! empty( $case['after'] ) && is_callable( $case['after'] ) ) {
			call_user_func( $case['after'], $doc->get_main_id() );
		}
		$path = isset( $case['path'] ) ? $case['path'] : wp_make_link_relative( get_permalink( $doc->get_main_id() ) );
		$urls[] = $name . ' ' . $path;
	}
}

file_put_contents( __DIR__ . '/cases-urls.txt', implode( "\n", $urls ) . "\n" );
echo count( $urls ) . " case pages\n";
