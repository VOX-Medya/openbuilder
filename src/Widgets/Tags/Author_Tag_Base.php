<?php
/**
 * Base for tags that print a field of the post author.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Tags;

use Elementor\Modules\DynamicTags\Module as TagsModule;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Prints `get_the_author_meta( key )`, never login data, and the e-mail only
 * for admins or posts written by an admin.
 */
abstract class Author_Tag_Base extends \Elementor\Core\DynamicTags\Tag {

	use \OpenBuilder\DynamicTags\Advanced_Output;

	/**
	 * {@inheritdoc}
	 */
	public function get_categories() {
		return array( TagsModule::TEXT_CATEGORY );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_group() {
		return Module::AUTHOR_GROUP;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_panel_template_setting_key() {
		return 'key';
	}

	/**
	 * Fields that never print.
	 *
	 * @return string[]
	 */
	private function blocked_fields() {
		$blocked = array( 'user_login', 'user_pass', 'user_registered', 'user_activation_key', 'user_status', 'login', 'pass', 'registered', 'activation_key', 'status' );

		$post         = get_post();
		$author_admin = $post && user_can( (int) $post->post_author, 'manage_options' );
		if ( ! current_user_can( 'manage_options' ) && ! $author_admin ) {
			$blocked[] = 'user_email';
			$blocked[] = 'email';
		}

		return $blocked;
	}

	/**
	 * {@inheritdoc}
	 */
	public function render() {
		$key = $this->get_settings( 'key' );

		if ( empty( $key ) || in_array( $key, $this->blocked_fields(), true ) ) {
			return;
		}

		echo wp_kses_post( get_the_author_meta( $key ) );
	}
}
