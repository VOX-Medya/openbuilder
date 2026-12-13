<?php
/**
 * Explicitly saved integration IDs.
 *
 * @package OpenBuilder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="ob-app"><main class="ob-page ob-asset-settings">

<?php if ( isset( $_GET['asset_status'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only status flag after a redirect. ?>
<p class="ob-notice ob-tone--mint" role="status"><?php echo 'sync-error' === $_GET['asset_status'] ? esc_html__( 'Settings saved. Adobe synchronization failed; any previous data for this project was preserved.', 'openbuilder' ) : esc_html__( 'Settings saved.', 'openbuilder' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Compared with a fixed string, never printed. ?></p>
<?php endif; ?>
<form class="ob-card" id="ob-asset-settings-form" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
<input type="hidden" name="action" value="openbuilder_asset_settings">
<?php wp_nonce_field( 'openbuilder-asset-settings' ); ?>
<table class="form-table" role="presentation">
<tr><th><label for="ob-adobe-id"><?php esc_html_e( 'Adobe Fonts project ID', 'openbuilder' ); ?></label></th><td><input class="regular-text" id="ob-adobe-id" name="adobe_id" type="text" value="<?php echo esc_attr( get_option( self::ADOBE, '' ) ); ?>"><p class="description"><?php esc_html_e( 'Save and sync to load the project’s font families into Elementor.', 'openbuilder' ); ?></p></td></tr>
<tr><th><label for="ob-awesome-id"><?php esc_html_e( 'Font Awesome Pro kit ID', 'openbuilder' ); ?></label></th><td><input class="regular-text" id="ob-awesome-id" name="awesome_id" type="text" value="<?php echo esc_attr( get_option( self::AWESOME, '' ) ); ?>"></td></tr>
</table>
<div class="ob-asset-settings__actions">
<button type="submit" class="ob-button ob-button--primary"><?php esc_html_e( 'Save Changes', 'openbuilder' ); ?></button>
<button type="submit" class="ob-button ob-button--soft" name="sync_adobe" value="1"><?php esc_html_e( 'Save and Sync Adobe Fonts', 'openbuilder' ); ?></button>
</div>
</form>
</main></div>
