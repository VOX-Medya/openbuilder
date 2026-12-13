<?php
/**
 * Dynamic tag: Post Custom Field.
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
 * A post meta value by key.
 */
class Post_Custom_Field extends \Elementor\Core\DynamicTags\Tag {

	use \OpenBuilder\DynamicTags\Advanced_Output;

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'post-custom-field';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Post Custom Field', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_group() {
		return Module::POST_GROUP;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_categories() {
		return array( TagsModule::TEXT_CATEGORY, TagsModule::URL_CATEGORY, TagsModule::POST_META_CATEGORY, TagsModule::COLOR_CATEGORY, TagsModule::DATETIME_CATEGORY, TagsModule::MEDIA_CATEGORY, 'svg' ); // Elementor's SVG_CATEGORY constant only exists in newer versions.
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_panel_template_setting_key() {
		return 'key';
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
		$options = array( '' => __( 'Select...', 'openbuilder' ) );
		foreach ( (array) get_post_custom_keys() as $key ) {
			if ( '' !== $key && '_' !== $key[0] ) {
				$options[ $key ] = $key;
			}
		}

		$this->add_control(
			'key',
			array(
				'label'   => __( 'Key', 'openbuilder' ),
				'type'    => Controls_Manager::SELECT,
				'options' => $options,
			)
		);

		$this->add_control(
			'custom_key',
			array(
				'label'       => __( 'Custom Key', 'openbuilder' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => 'key',
				'condition'   => array( 'key' => '' ),
				'ai'          => array( 'active' => false ),
			)
		);
	}

	/**
	 * Meta value as a string ('' for arrays and objects).
	 *
	 * @param string $key Meta key.
	 * @return string
	 */
	public function get_custom_field_value( string $key ): string {
		$value = get_post_meta( get_the_ID(), $key, true );
		return is_string( $value ) ? $value : '';
	}

	/**
	 * {@inheritdoc}
	 */
	public function render() {
		$key = $this->get_settings( 'key' );
		if ( empty( $key ) ) {
			$key = $this->get_settings( 'custom_key' );
		}
		if ( empty( $key ) ) {
			return;
		}

		$value = $this->get_custom_field_value( $key );
		if ( empty( $value ) ) {
			return;
		}

		echo wp_kses_post( $value );
	}
}
