<?php
/**
 * Archive upload and existing set summary.
 *
 * @package OpenBuilder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<p><label for="ob-icon-zip"><?php esc_html_e( 'Fontello, IcoMoon or Fontastic ZIP export', 'openbuilder' ); ?></label></p>
<input id="ob-icon-zip" type="file" name="openbuilder_icon_zip" accept=".zip,application/zip">
<p><?php esc_html_e( 'Save the post to import. Leave this empty to keep the current set.', 'openbuilder' ); ?></p>
<?php if ( is_array( $config ) ) : ?>
<p><?php echo esc_html( ( $config['custom_icon_type'] ?? '' ) . ' — ' . ( $config['count'] ?? 0 ) ); ?> <?php esc_html_e( 'icons', 'openbuilder' ); ?></p>
<p><?php esc_html_e( 'CSS prefix:', 'openbuilder' ); ?> <code><?php echo esc_html( $config['prefix'] ?? '' ); ?></code></p>
<?php endif; ?>
