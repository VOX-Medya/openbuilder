<?php
/**
 * Dynamic tag: Archive Meta.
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
 * Term or author meta of the current archive (or of the term in a taxonomy loop).
 */
class Archive_Meta extends \Elementor\Core\DynamicTags\Tag {

	use \OpenBuilder\DynamicTags\Advanced_Output;

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'archive-meta';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Archive Meta', 'openbuilder' );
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
	public function get_panel_template() {
		return ' ({{{ key }}})';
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
	protected function register_controls() {
		$this->add_control(
			'key',
			array(
				'label' => __( 'Meta Key', 'openbuilder' ),
				'ai'    => array( 'active' => false ),
			)
		);
	}

	/**
	 * {@inheritdoc}
	 */
	public function render() {
		$key = $this->get_settings( 'key' );
		if ( empty( $key ) ) {
			return;
		}

		$value = '';
		if ( Module::is_loop_taxonomy( true ) ) {
			$value = get_term_meta( $GLOBALS['wp_query']->loop_term->term_id, $key, true );
		} elseif ( is_category() || is_tax() ) {
			$value = get_term_meta( get_queried_object_id(), $key, true );
		} elseif ( is_author() ) {
			$value = get_user_meta( get_queried_object_id(), $key, true );
		}

		echo wp_kses_post( $value );
	}
}
