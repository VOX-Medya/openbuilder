<?php
/**
 * Dynamic tag: Post Date.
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
 * Post Date.
 */
class Post_Date extends \Elementor\Core\DynamicTags\Tag {

	use \OpenBuilder\DynamicTags\Advanced_Output;

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'post-date';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Post Date', 'openbuilder' );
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
					'F j, Y'  => gmdate( 'F j, Y' ),
					'Y-m-d'   => gmdate( 'Y-m-d' ),
					'm/d/Y'   => gmdate( 'm/d/Y' ),
					'd/m/Y'   => gmdate( 'd/m/Y' ),
					'human'   => __( 'Human Readable', 'openbuilder' ),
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
		$date_type = $this->get_settings( 'type' );
		$format    = $this->get_settings( 'format' );

		if ( 'human' === $format ) {
			$field = 'post_modified_gmt' === $date_type ? 'post_modified_gmt' : 'post_date_gmt';
			/* translators: %s: human readable time difference. */
			$value = sprintf( __( '%s ago', 'openbuilder' ), human_time_diff( strtotime( get_post()->{$field} ) ) );
		} else {
			if ( 'default' === $format ) {
				$date_format = '';
			} elseif ( 'custom' === $format ) {
				$date_format = (string) $this->get_settings( 'custom_format' );
			} else {
				$date_format = (string) $format;
			}
			$value = 'post_date_gmt' === $date_type ? get_the_date( $date_format ) : get_the_modified_date( $date_format );
		}

		echo wp_kses_post( $value );
	}
}
