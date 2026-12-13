<?php
/**
 * Dynamic tag: User Profile Picture.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Tags;

use Elementor\Controls_Manager;
use Elementor\Modules\DynamicTags\Module as TagsModule;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Avatar of the visitor.
 */
class User_Profile_Picture extends Author_Profile_Picture {

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'user-profile-picture';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'User Profile Picture', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 *
	 * @param array $options Unused.
	 */
	public function get_value( array $options = array() ) {
		return array(
			'id'  => '',
			'url' => get_avatar_url( get_current_user_id() ),
		);
	}
}
