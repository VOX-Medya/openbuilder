<?php
/**
 * Dynamic tag: Archive Title.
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
 * Archive Title.
 */
class Archive_Title extends \Elementor\Core\DynamicTags\Tag {

	use \OpenBuilder\DynamicTags\Advanced_Output;

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'archive-title';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Archive Title', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_group() {
		return Module::ARCHIVE_GROUP;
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
			'include_context',
			array(
				'label'   => __( 'Include Context', 'openbuilder' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => 'yes',
			)
		);
	}

	/**
	 * {@inheritdoc}
	 */
	public function render() {
		global $wp_query;
		if ( isset( $wp_query->loop_term ) && is_object( $wp_query->loop_term ) ) {
			echo wp_kses_post( isset( $wp_query->loop_term->name ) ? $wp_query->loop_term->name : '' );
			return;
		}
		$include = $this->get_settings( 'include_context' );
		echo wp_kses_post( Module::get_page_title( 'yes' === $include || true === $include ) );
	}
}
