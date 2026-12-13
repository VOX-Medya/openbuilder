<?php
/**
 * Dynamic tag: Post Time.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\DynamicTags\Tags;

use Elementor\Controls_Manager;
use Elementor\Modules\DynamicTags\Module as TagsModule;
use OpenBuilder\DynamicTags\Module;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Post Time.
 */
class Post_Time extends \Elementor\Core\DynamicTags\Tag {

	use \OpenBuilder\DynamicTags\Advanced_Output;

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'post-time';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Post Time', 'openbuilder' );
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
		return array( TagsModule::TEXT_CATEGORY );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function register_controls() {
		$this->add_control(
			'type',
			array(
				'label'   => __( 'Type', 'openbuilder' ),
				'type'    => Controls_Manager::SELECT,
				'options' => array(
					'post_date_gmt'     => __( 'Post Published', 'openbuilder' ),
					'post_modified_gmt' => __( 'Post Modified', 'openbuilder' ),
				),
				'default' => 'post_date_gmt',
			)
		);

		$this->add_control(
			'format',
			array(
				'label'   => __( 'Format', 'openbuilder' ),
				'type'    => Controls_Manager::SELECT,
				'options' => array(
					'default' => __( 'Default', 'openbuilder' ),
					'g:i a'   => gmdate( 'g:i a' ),
					'g:i A'   => gmdate( 'g:i A' ),
					'H:i'     => gmdate( 'H:i' ),
					'custom'  => __( 'Custom', 'openbuilder' ),
				),
				'default' => 'default',
			)
		);

		$this->add_control(
			'custom_format',
			array(
				'label'     => __( 'Custom Format', 'openbuilder' ),
				'default'   => '',
				'condition' => array( 'format' => 'custom' ),
			)
		);
	}

	/**
	 * {@inheritdoc}
	 */
	public function render() {
		$format = $this->get_settings( 'format' );
		if ( 'default' === $format ) {
			$time_format = '';
		} elseif ( 'custom' === $format ) {
			$time_format = (string) $this->get_settings( 'custom_format' );
		} else {
			$time_format = (string) $format;
		}

		$value = 'post_date_gmt' === $this->get_settings( 'type' ) ? get_the_time( $time_format ) : get_the_modified_time( $time_format );
		echo wp_kses_post( $value );
	}
}
