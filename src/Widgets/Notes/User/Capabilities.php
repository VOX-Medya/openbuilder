<?php
/**
 * Notes capabilities: who may read, write, edit and delete which note.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Notes\User;

use OpenBuilder\Widgets\Notes\Database\Models\Note;
use OpenBuilder\Widgets\Notes\Database\Note_Capabilities;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Meta capability rules of Notes, with the premium add-on's capability names so roles and
 * users that already hold them keep working.
 *
 * The rules are the add-on's, with these additions (every one only takes access away):
 * - a private note, a draft and every reply of a private thread need the "read others'
 *   private notes" capability for any action, not only for reading (a draft is private to the
 *   author of that draft, a private thread to the author of the thread);
 * - a trashed note is open to nobody;
 * - privacy of a reply follows its thread, not the reply's own column.
 */
class Capabilities {

	const ENABLE_PERMISSIONS_OPTION = 'elementor_pro_notes_enable_permissions';

	const CREATE_NOTES              = Note_Capabilities::CREATE_NOTES;
	const EDIT_NOTES                = Note_Capabilities::EDIT_NOTES;
	const EDIT_OTHERS_NOTES         = Note_Capabilities::EDIT_OTHERS_NOTES;
	const DELETE_NOTES              = Note_Capabilities::DELETE_NOTES;
	const DELETE_OTHERS_NOTES       = Note_Capabilities::DELETE_OTHERS_NOTES;
	const READ_NOTES                = Note_Capabilities::READ_NOTES;
	const READ_OTHERS_PRIVATE_NOTES = Note_Capabilities::READ_OTHERS_PRIVATE_NOTES;

	const EDIT_POST = 'edit_post';

	/**
	 * Every Notes capability.
	 *
	 * @return string[]
	 */
	public static function all() {
		return Note_Capabilities::all();
	}

	/**
	 * The capabilities a user needs to use Notes at all.
	 *
	 * @return string[]
	 */
	public static function basic() {
		return Note_Capabilities::basic();
	}

	/**
	 * Whether the user has every basic capability.
	 *
	 * @param \WP_User $user User.
	 * @return bool
	 */
	public static function has_all_basic_capabilities( \WP_User $user ) {
		foreach ( static::basic() as $cap ) {
			if ( ! user_can( $user, $cap ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Hooks.
	 */
	public function register() {
		add_filter( 'map_meta_cap', array( $this, 'map_meta_cap' ), 10, 4 );
		add_action( 'edit_user_profile', array( $this, 'render_edit_user_profile_options' ) );
		add_action( 'edit_user_profile_update', array( $this, 'update_user_capabilities' ) );
	}

	/**
	 * Saves the "allow user to access Notes" checkbox of the profile screen.
	 *
	 * @param int $user_id User ID.
	 */
	public function update_user_capabilities( $user_id ) {
		$nonce = isset( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'update-user_' . (int) $user_id ) ) {
			return;
		}

		$user = get_user_by( 'id', $user_id );
		if ( ! $this->can_edit_capabilities_of( $user ) ) {
			return;
		}

		$should_add_cap = ! empty( $_POST[ static::ENABLE_PERMISSIONS_OPTION ] );

		foreach ( static::basic() as $cap ) {
			if ( $should_add_cap ) {
				$user->add_cap( $cap );
			} else {
				$user->remove_cap( $cap );
			}
		}
	}

	/**
	 * Prints the checkbox on the profile screen of another user.
	 *
	 * @param \WP_User $user The user being edited.
	 */
	public function render_edit_user_profile_options( $user ) {
		if ( ! $user instanceof \WP_User || ! $this->can_edit_capabilities_of( $user ) ) {
			return;
		}

		$option_name = static::ENABLE_PERMISSIONS_OPTION;
		?>
		<br/>
		<h2 id="e-notes"><?php echo esc_html__( 'Notes', 'openbuilder' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th>
					<label for="<?php echo esc_attr( $option_name ); ?>">
						<?php echo esc_html__( 'Permissions', 'openbuilder' ); ?>
					</label>
				</th>
				<td>
					<label for="<?php echo esc_attr( $option_name ); ?>">
						<input
							name="<?php echo esc_attr( $option_name ); ?>"
							id="<?php echo esc_attr( $option_name ); ?>"
							type="checkbox"
							value="true"
							<?php checked( static::has_all_basic_capabilities( $user ) ); ?>
						/>
						<?php echo esc_html__( 'Allow user to access the Notes feature.', 'openbuilder' ); ?>
					</label>
					<p class="description">
						<?php echo esc_html__( '* Please note that this user will be able to find other users by name to mention them in Notes.', 'openbuilder' ); ?>
					</p>
				</td>
			</tr>
		</table>
		<?php
	}

	/**
	 * Whether the current user may change the Notes capabilities of a user.
	 *
	 * @param \WP_User|false $user The user to change.
	 * @return bool
	 */
	private function can_edit_capabilities_of( $user ) {
		return $user instanceof \WP_User
			&& current_user_can( 'manage_options' )
			&& current_user_can( 'edit_user', $user->ID )
			&& ! in_array( 'administrator', (array) $user->roles, true ); // Administrators always have them.
	}

	/**
	 * Maps a Notes capability that names a note to the capabilities it really needs.
	 *
	 * @param string[] $caps    Capabilities needed so far.
	 * @param string   $cap     Capability asked for.
	 * @param int      $user_id User ID.
	 * @param array    $args    Arguments: the note (a Note or its ID) first. For "create" it is the
	 *                          parent thread of a reply, as there is no new note yet.
	 * @return string[]
	 */
	public function map_meta_cap( $caps, $cap, $user_id, $args ) {
		if ( ! in_array( $cap, static::all(), true ) || empty( $args[0] ) ) {
			// Not a Notes capability, or asked without a note (a plain role check).
			return $caps;
		}

		$user_id = (int) $user_id;
		$note    = static::resolve_note( $args[0] );

		// No such note, or a trashed one: nobody may do anything with it.
		if ( ! $note || Note::STATUS_TRASH === $note->status ) {
			$caps[] = 'do_not_allow';
			return $caps;
		}

		// Whoever cannot read the page or the document of a note may do nothing with it.
		foreach ( array_unique( array_filter( array( (int) $note->route_post_id, (int) $note->post_id ) ) ) as $post_id ) {
			if ( ! static::can_read_post( $user_id, $post_id ) ) {
				$caps[] = 'do_not_allow';
				return $caps;
			}
		}

		// A reply belongs to its thread: the thread decides who may see it.
		$thread = $note->is_reply() ? Note::query()->find( $note->parent_id ) : $note;
		if ( ! $thread ) {
			$caps[] = 'do_not_allow';
			return $caps;
		}

		// A private thread (and so its replies) is for the author of the thread; a draft is for its own author.
		$is_private_thread = ! $thread->is_public || Note::STATUS_DRAFT === $thread->status;
		$is_draft          = Note::STATUS_DRAFT === $note->status;

		if (
			( $is_private_thread && (int) $thread->author_id !== $user_id )
			|| ( $is_draft && (int) $note->author_id !== $user_id )
		) {
			$caps[] = static::READ_OTHERS_PRIVATE_NOTES;
		}

		// The author of the note needs nothing more.
		if ( (int) $note->author_id === $user_id ) {
			return $caps;
		}

		if ( static::EDIT_NOTES === $cap ) {
			$caps[] = static::EDIT_OTHERS_NOTES;
		}

		if ( static::DELETE_NOTES === $cap ) {
			$caps[] = static::DELETE_OTHERS_NOTES;
		}

		return $caps;
	}

	/**
	 * The note a capability check is about.
	 *
	 * @param Note|int|string $value A note, or its ID.
	 * @return Note|null
	 */
	private static function resolve_note( $value ) {
		if ( $value instanceof Note ) {
			return $value;
		}

		if ( is_numeric( $value ) && (int) $value > 0 ) {
			return Note::query()->find( (int) $value );
		}

		return null;
	}

	/**
	 * Whether a user may read a post.
	 *
	 * @param int $user_id User ID.
	 * @param int $post_id Post ID.
	 * @return bool
	 */
	public static function can_read_post( $user_id, $post_id ) {
		$post_id = (int) $post_id;
		if ( $post_id < 1 ) {
			return false;
		}

		$post_type = get_post_type_object( (string) get_post_type( $post_id ) );

		return $post_type && user_can( $user_id, $post_type->cap->read_post, $post_id );
	}

	/**
	 * Whether a user may use Notes at all.
	 *
	 * @param int $user_id User ID.
	 * @return bool
	 */
	public static function can_read_notes( $user_id ) {
		return user_can( $user_id, static::READ_NOTES );
	}

	/**
	 * Whether a user may edit a post.
	 *
	 * @param int $user_id User ID.
	 * @param int $post_id Post ID.
	 * @return bool
	 */
	public static function can_edit_post( $user_id, $post_id ) {
		if ( empty( $user_id ) || empty( $post_id ) ) {
			return false;
		}

		return user_can( $user_id, static::EDIT_POST, $post_id );
	}
}
