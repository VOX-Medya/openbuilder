<?php
/**
 * User row, as Notes needs it.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Notes\Database\Models;

use OpenBuilder\Widgets\Notes\Database\Query\User_Query_Builder;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A row of the users table.
 *
 * It holds the e-mail address and login name too, because notifications need them,
 * but they are never part of the JSON form: a user object that ends up in a REST
 * response must not disclose them.
 */
class User extends Model_Base {

	/**
	 * User ID.
	 *
	 * @var int
	 */
	public $ID;

	/**
	 * Login name. Never serialised.
	 *
	 * @var string
	 */
	public $user_login;

	/**
	 * URL-friendly name, the handle used for mentions.
	 *
	 * @var string
	 */
	public $user_nicename;

	/**
	 * E-mail address. Never serialised.
	 *
	 * @var string
	 */
	public $user_email;

	/**
	 * Website.
	 *
	 * @var string
	 */
	public $user_url;

	/**
	 * Status.
	 *
	 * @var int
	 */
	public $user_status;

	/**
	 * Display name.
	 *
	 * @var string
	 */
	public $display_name;

	/**
	 * Casts.
	 *
	 * @var array
	 */
	protected static $casts = array(
		'ID' => self::TYPE_INTEGER,
	);

	/**
	 * Builds the model from a WP_User.
	 *
	 * @param \WP_User $user User.
	 * @return static
	 */
	public static function from_wp_user( \WP_User $user ) {
		return new static( (array) $user->data );
	}

	/**
	 * {@inheritdoc}
	 *
	 * @param \wpdb|null $connection Connection.
	 * @return User_Query_Builder
	 */
	public static function query( ?\wpdb $connection = null ) {
		return ( new User_Query_Builder( $connection ) )->from( static::get_table() );
	}

	/**
	 * Table name.
	 *
	 * @return string
	 */
	public static function get_table() {
		return 'users';
	}

	/**
	 * Avatar URLs of a user by size.
	 *
	 * @param int $id User ID.
	 * @return array<int, string>
	 */
	public static function generate_avatars_urls( $id ) {
		$urls = array();
		foreach ( array( 24, 48, 96 ) as $size ) {
			$urls[ $size ] = get_avatar_url( $id, array( 'size' => $size ) );
		}
		return $urls;
	}

	/**
	 * Avatar URLs of this user.
	 *
	 * @return array<int, string>
	 */
	public function get_avatars() {
		return static::generate_avatars_urls( $this->ID );
	}

	/**
	 * Only fields that are safe to show to another user.
	 *
	 * @return array
	 */
	#[\ReturnTypeWillChange]
	public function jsonSerialize() {
		return array(
			'ID'            => $this->ID,
			'user_nicename' => $this->user_nicename,
			'user_url'      => $this->user_url,
			'display_name'  => $this->display_name,
		);
	}
}
