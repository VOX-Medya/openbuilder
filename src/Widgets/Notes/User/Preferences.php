<?php
/**
 * Per-user Notes preferences.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Notes\User;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The "Enable notifications" checkbox on the user's profile. The option name is the premium
 * add-on's, so a user's choice carries over.
 */
class Preferences {

	const ENABLE_NOTIFICATIONS = 'elementor_pro_enable_notes_notifications';

	/**
	 * Hooks.
	 */
	public function register() {
		add_action( 'profile_personal_options', array( $this, 'add_personal_options_settings' ) );
		add_action( 'personal_options_update', array( $this, 'update_personal_options_settings' ) );
	}

	/**
	 * Whether a user wants Notes e-mails. On unless the user turned it off.
	 *
	 * @param int $user_id User ID.
	 * @return bool
	 */
	public static function are_notifications_enabled( $user_id ) {
		$value = get_user_option( self::ENABLE_NOTIFICATIONS, (int) $user_id );

		if ( false === $value || '' === $value || null === $value ) {
			return true;
		}

		return (bool) $value;
	}

	/**
	 * Prints the checkbox.
	 *
	 * @param \WP_User $user The user whose profile is shown.
	 */
	public function add_personal_options_settings( $user ) {
		if ( ! ( $user instanceof \WP_User ) || ! $this->has_permissions_to_edit_user( $user->ID ) ) {
			return;
		}

		$name  = self::ENABLE_NOTIFICATIONS;
		$value = self::are_notifications_enabled( $user->ID ) ? '1' : '0';
		?>
		<h2><?php echo esc_html__( 'OpenBuilder Notes', 'openbuilder' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th>
					<label for="<?php echo esc_attr( $name ); ?>">
						<?php echo esc_html__( 'Notifications', 'openbuilder' ); ?>
					</label>
				</th>
				<td>
					<label for="<?php echo esc_attr( $name ); ?>">
						<input name="<?php echo esc_attr( $name ); ?>" id="<?php echo esc_attr( $name ); ?>" type="checkbox" value="1"<?php checked( '1', $value ); ?> />
						<?php echo esc_html__( 'Enable Notes notifications', 'openbuilder' ); ?>
					</label>
				</td>
			</tr>
		</table>
		<?php
	}

	/**
	 * Saves the checkbox.
	 *
	 * @param int $user_id The user being saved.
	 */
	public function update_personal_options_settings( $user_id ) {
		$user_id = (int) $user_id;
		$nonce   = isset( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : '';

		if ( ! wp_verify_nonce( $nonce, 'update-user_' . $user_id ) ) {
			return;
		}

		if ( ! $this->has_permissions_to_edit_user( $user_id ) ) {
			return;
		}

		// The checkbox is absent when it is unticked.
		$value = empty( $_POST[ self::ENABLE_NOTIFICATIONS ] ) ? '0' : '1'; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified above.

		update_user_option( $user_id, self::ENABLE_NOTIFICATIONS, $value );
	}

	/**
	 * Whether the current user may change this user's Notes preference.
	 *
	 * @param int $user_id User ID.
	 * @return bool
	 */
	protected function has_permissions_to_edit_user( $user_id ) {
		return current_user_can( Capabilities::READ_NOTES ) && current_user_can( 'edit_user', (int) $user_id );
	}
}
