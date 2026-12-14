<?php
/**
 * What happens to a user's notes when the user is deleted.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Notes\User;

use OpenBuilder\Widgets\Notes\Database\Models\Note;
use OpenBuilder\Widgets\Notes\Module;
use OpenBuilder\Widgets\Notes\Database\Query\Query_Builder;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Notes of a deleted user stay, with the name the user had saved on them, so a thread still shows who
 * wrote what. The user's read marks and mentions are removed. An administrator can delete the notes by hand,
 * or erase them through the privacy tools.
 */
class Delete_User {

	/**
	 * Hooks.
	 */
	public function register() {
		add_action( 'delete_user_form', array( $this, 'on_user_delete_form' ), 10, 2 );
		add_action( 'delete_user', array( $this, 'on_delete_user' ), 10, 3 );
		add_action( 'deleted_user', array( $this, 'on_deleted_user' ) );
	}

	/**
	 * Saves the display name on the notes, before the user row is gone.
	 *
	 * @param int           $id       User ID.
	 * @param int|null      $reassign ID the content goes to.
	 * @param \WP_User|null $user     The user.
	 */
	public function on_delete_user( $id, $reassign = null, $user = null ) {
		$user = ( $user instanceof \WP_User ) ? $user : get_userdata( (int) $id );

		if ( ! $user ) {
			return;
		}

		Note::query()
			->with_trashed()
			->where( 'author_id', '=', (int) $user->ID )
			->update( array( 'author_display_name' => $user->display_name ) );
	}

	/**
	 * Removes the read marks and mentions of a deleted user.
	 *
	 * @param int $id User ID.
	 */
	public function on_deleted_user( $id ) {
		( new Query_Builder() )
			->from( Module::TABLE_NOTES_USERS_RELATIONS )
			->where( 'user_id', '=', (int) $id )
			->delete();
	}

	/**
	 * Notice on the "delete users" screen.
	 *
	 * @param \WP_User $current_user   The current user.
	 * @param int[]    $users_to_delete IDs of the users being deleted.
	 */
	public function on_user_delete_form( $current_user, $users_to_delete = array() ) {
		$ids = array_filter( array_map( 'intval', (array) $users_to_delete ) );

		if ( ! $ids ) {
			return;
		}

		$count = Note::query()->with_trashed()->where_in( 'author_id', $ids )->count();

		if ( 0 === (int) $count ) {
			return;
		}
		?>
		<h4><?php echo esc_html__( 'OpenBuilder Notes', 'openbuilder' ); ?></h4>
		<p><?php echo esc_html__( 'Please note that this user has notes/replies in the Notes feature.', 'openbuilder' ); ?></p>
		<p><?php echo esc_html__( 'Once deleted, those notes will remain and include an indication that this user was deleted. If you wish, you can manually delete this user\'s notes.', 'openbuilder' ); ?></p>
		<?php
	}
}
