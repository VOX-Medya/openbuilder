<?php
/**
 * Turns a user into what other users may see.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Notes\Data;

use OpenBuilder\Widgets\Notes\Database\Models\User;
use OpenBuilder\Widgets\Notes\User\Capabilities;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The public shape of a user in Notes responses. It never holds the login, the e-mail or
 * anything else private: any user who can use Notes may see these fields of any other.
 */
class User_Transformer {

	/**
	 * Transforms a user.
	 *
	 * @param User  $user         User.
	 * @param array $dependencies Optional `post_id`: also tell whether the user may edit it.
	 * @return array
	 */
	public function transform( User $user, $dependencies = array() ) {
		$data = array(
			'id'          => (int) $user->ID,
			'name'        => $user->display_name,
			'url'         => $user->user_url,
			'slug'        => $user->user_nicename,
			'avatar_urls' => $user->get_avatars(),
		);

		$data['capabilities']['notes']['can_read'] = Capabilities::can_read_notes( $data['id'] );

		if ( ! empty( $dependencies['post_id'] ) ) {
			$data['capabilities']['post']['can_edit'] = Capabilities::can_edit_post( $data['id'], $dependencies['post_id'] );
		}

		return $data;
	}
}
