<?php
/**
 * Dynamic tag: User Info.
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
 * A field of the logged-in visitor.
 */
class User_Info extends \Elementor\Core\DynamicTags\Tag {

	use \OpenBuilder\DynamicTags\Advanced_Output;

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'user-info';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'User Info', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_group() {
		return Module::SITE_GROUP;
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
		return 'type';
	}

	/**
	 * {@inheritdoc}
	 */
	protected function register_controls() {
		$this->add_control(
			'type',
			array(
				'label'   => __( 'Field', 'openbuilder' ),
				'type'    => Controls_Manager::SELECT,
				'options' => array(
					''             => __( 'Choose', 'openbuilder' ),
					'id'           => __( 'ID', 'openbuilder' ),
					'display_name' => __( 'Display Name', 'openbuilder' ),
					'login'        => __( 'Username', 'openbuilder' ),
					'first_name'   => __( 'First Name', 'openbuilder' ),
					'last_name'    => __( 'Last Name', 'openbuilder' ),
					'description'  => __( 'Bio', 'openbuilder' ),
					'email'        => __( 'Email', 'openbuilder' ),
					'url'          => __( 'Website', 'openbuilder' ),
					'meta'         => __( 'User Meta', 'openbuilder' ),
				),
			)
		);

		$this->add_control(
			'meta_key',
			array(
				'label'     => __( 'Meta Key', 'openbuilder' ),
				'condition' => array( 'type' => 'meta' ),
				'ai'        => array( 'active' => false ),
			)
		);
	}

	/**
	 * {@inheritdoc}
	 */
	public function render() {
		$type = $this->get_settings( 'type' );
		$user = wp_get_current_user();
		if ( empty( $type ) || 0 === $user->ID ) {
			return;
		}

		$value = '';
		if ( in_array( $type, array( 'login', 'email', 'url', 'nicename' ), true ) ) {
			$field = 'user_' . $type;
			$value = isset( $user->$field ) ? $user->$field : '';
		} elseif ( 'id' === $type ) {
			$value = $user->ID;
		} elseif ( in_array( $type, array( 'description', 'first_name', 'last_name', 'display_name' ), true ) ) {
			$value = isset( $user->$type ) ? $user->$type : '';
		} elseif ( 'meta' === $type ) {
			$key = $this->get_settings( 'meta_key' );
			if ( ! empty( $key ) ) {
				$value = get_user_meta( $user->ID, $key, true );
			}
		}

		echo wp_kses_post( $value );
	}
}
