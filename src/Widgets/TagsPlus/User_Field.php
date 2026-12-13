<?php
/**
 * Dynamic tag: User Field (Plus).
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\TagsPlus;

use Elementor\Controls_Manager;
use Elementor\Modules\DynamicTags\Module as TagsModule;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A field of the logged-in visitor or of the post author. Sensitive values
 * (password, session tokens, keys, secrets) and the email of users the viewer
 * cannot enumerate are never output.
 */
class User_Field extends \Elementor\Core\DynamicTags\Tag {

	/**
	 * Meta keys that must never be output.
	 *
	 * @var string
	 */
	const SENSITIVE_META_PATTERN = '/pass|token|secret|key|session/i';

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'ob-user-field';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'User Field (Plus)', 'openbuilder' );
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
	public function get_categories() {
		return array( TagsModule::TEXT_CATEGORY );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_panel_template_setting_key() {
		return 'field';
	}

	/**
	 * {@inheritdoc}
	 */
	public function is_settings_required() {
		return true;
	}

	/**
	 * {@inheritdoc}
	 */
	protected function register_controls() {
		$this->add_control(
			'source',
			array(
				'label'   => __( 'Source', 'openbuilder' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'current',
				'options' => array(
					'current' => __( 'Current User', 'openbuilder' ),
					'author'  => __( 'Post Author', 'openbuilder' ),
				),
			)
		);

		$this->add_control(
			'field',
			array(
				'label'   => __( 'Field', 'openbuilder' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'display_name',
				'options' => array(
					'display_name' => __( 'Display Name', 'openbuilder' ),
					'first_name'   => __( 'First Name', 'openbuilder' ),
					'last_name'    => __( 'Last Name', 'openbuilder' ),
					'nickname'     => __( 'Nickname', 'openbuilder' ),
					'description'  => __( 'Description', 'openbuilder' ),
					'email'        => __( 'Email', 'openbuilder' ),
					'website'      => __( 'Website', 'openbuilder' ),
					'registered'   => __( 'Registered Date', 'openbuilder' ),
					'role'         => __( 'Role Label', 'openbuilder' ),
					'avatar'       => __( 'Avatar URL', 'openbuilder' ),
					'meta'         => __( 'User Meta', 'openbuilder' ),
				),
			)
		);

		$this->add_control(
			'date_format',
			array(
				'label'       => __( 'Date Format', 'openbuilder' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => get_option( 'date_format' ),
				'condition'   => array( 'field' => 'registered' ),
				'ai'          => array( 'active' => false ),
			)
		);

		$this->add_control(
			'meta_key',
			array(
				'label'       => __( 'Meta Key', 'openbuilder' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => 'meta_key',
				'condition'   => array( 'field' => 'meta' ),
				'ai'          => array( 'active' => false ),
			)
		);
	}

	/**
	 * {@inheritdoc}
	 */
	public function render() {
		$user = $this->source_user();
		if ( ! $user instanceof \WP_User || ! $user->exists() ) {
			return;
		}

		$field = $this->get_settings( 'field' );

		switch ( $field ) {
			case 'display_name':
			case 'first_name':
			case 'last_name':
			case 'nickname':
			case 'description':
				$value = isset( $user->$field ) ? $user->$field : '';
				echo esc_html( $value );
				return;
			case 'email':
				// Visitors see their own address; anyone else's needs the right to list users.
				if ( get_current_user_id() === (int) $user->ID || current_user_can( 'list_users' ) ) {
					echo esc_html( $user->user_email );
				}
				return;
			case 'website':
				echo esc_url( $user->user_url );
				return;
			case 'registered':
				$this->render_registered_date( $user );
				return;
			case 'role':
				$this->render_role( $user );
				return;
			case 'avatar':
				$url = get_avatar_url( $user->ID );
				if ( $url ) {
					echo esc_url( $url );
				}
				return;
			case 'meta':
				$this->render_meta( $user );
				return;
		}
	}

	/**
	 * User chosen by the source setting, or false when there is none.
	 *
	 * @return \WP_User|false
	 */
	private function source_user() {
		if ( 'author' === $this->get_settings( 'source' ) ) {
			$post = get_post();
			return $post ? get_userdata( (int) $post->post_author ) : false;
		}

		$user = wp_get_current_user();
		return $user instanceof \WP_User ? $user : false;
	}

	/**
	 * Registered date in the chosen (or site) format.
	 *
	 * @param \WP_User $user User.
	 */
	private function render_registered_date( $user ) {
		$format = $this->get_settings( 'date_format' );
		if ( empty( $format ) ) {
			$format = get_option( 'date_format' );
		}
		if ( empty( $user->user_registered ) || empty( $format ) ) {
			return;
		}

		echo esc_html( mysql2date( $format, $user->user_registered ) );
	}

	/**
	 * Label of the user's first role.
	 *
	 * @param \WP_User $user User.
	 */
	private function render_role( $user ) {
		$roles = array_values( array_filter( (array) $user->roles ) );
		if ( empty( $roles ) ) {
			return;
		}

		$wp_roles = wp_roles();
		if ( empty( $wp_roles->roles[ $roles[0] ]['name'] ) ) {
			return;
		}

		echo esc_html( translate_user_role( $wp_roles->roles[ $roles[0] ]['name'] ) );
	}

	/**
	 * User meta value, unless the key looks sensitive.
	 *
	 * @param \WP_User $user User.
	 */
	private function render_meta( $user ) {
		$key = $this->get_settings( 'meta_key' );
		if ( empty( $key ) || preg_match( self::SENSITIVE_META_PATTERN, $key ) ) {
			return;
		}

		$value = get_user_meta( $user->ID, $key, true );
		if ( ! is_scalar( $value ) || '' === $value ) {
			return;
		}

		echo esc_html( (string) $value );
	}
}
