<?php
// Args: theme, comma separated plugins (dir names).
list( $theme, $plugins ) = $GLOBALS['ob_args'] + array( 'ob-hello', 'elementor' );
$map = array( 'elementor' => 'elementor/elementor.php', 'elementor-pro' => 'elementor-pro/elementor-pro.php', 'openbuilder' => ( getenv( 'OBSLUG' ) ?: 'openbuilder' ) . '/openbuilder.php', 'ob-wc-standin' => 'ob-wc-standin/ob-wc-standin.php' ); // ob-wc-standin: woo stream test tooling (WooCommerce stand-in).
$active = array();
foreach ( array_filter( explode( ',', $plugins ) ) as $p ) {
	$active[] = isset( $map[ $p ] ) ? $map[ $p ] : $p . '/' . $p . '.php'; // e.g. woocommerce/woocommerce.php
}
update_option( 'active_plugins', $active );
update_option( 'template', $theme );
update_option( 'stylesheet', $theme );
update_option( 'elementor_css_print_method', 'internal' );
delete_option( 'rewrite_rules' );
// Rendered output cached by the previous plugin set (OpenBuilder clears it itself on a real plugin switch).
foreach ( array( '_elementor_element_cache', '_elementor_css', '_elementor_page_assets' ) as $ob_key ) {
	delete_post_meta_by_key( $ob_key );
}
echo "theme=$theme plugins=" . implode( ',', $active ) . "\n";
