<?php
/**
 * Shared behaviour of single templates.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\ThemeBuilder\Documents;

use OpenBuilder\ThemeBuilder\Conditions\ConditionsManager;
use OpenBuilder\ThemeBuilder\Module;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Template for single views.
 */
abstract class Single_Base extends Archive_Single_Base {

	/**
	 * {@inheritdoc}
	 */
	public static function get_properties() {
		$properties                   = parent::get_properties();
		$properties['location']       = 'single';
		$properties['condition_type'] = 'singular';
		return $properties;
	}

	/**
	 * {@inheritdoc}
	 */
	protected static function get_editor_panel_categories() {
		$categories = array(
			'theme-elements-single' => array( 'title' => __( 'Single', 'openbuilder' ) ),
		);
		return $categories + parent::get_editor_panel_categories();
	}

	/**
	 * {@inheritdoc}
	 */
	public static function get_editor_panel_config() {
		$config = parent::get_editor_panel_config();
		$config['widgets_settings']['theme-post-content'] = array( 'show_in_panel' => true );
		return $config;
	}

	/**
	 * Sets up the post so `loop_start` and template tags work.
	 */
	public function before_get_content() {
		parent::before_get_content();
		if ( have_posts() ) {
			the_post();
		}
	}

	/**
	 * Restores post data.
	 */
	public function after_get_content() {
		wp_reset_postdata();
		parent::after_get_content();
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_container_attributes() {
		$attributes = parent::get_container_attributes();
		if ( is_singular() ) {
			$attributes['class'] .= ' ' . implode( ' ', get_post_class( '', get_the_ID() ) );
		}
		return $attributes;
	}

	/**
	 * {@inheritdoc}
	 */
	public function print_content() {
		$requested_id = get_the_ID();
		if ( $requested_id !== $this->post->ID ) {
			$requested = Module::instance()->get_document( $requested_id );
			if ( $requested && ! $requested instanceof Section && $requested->get_location() !== $this->get_location() ) {
				echo '<div class="elementor-theme-builder-content-area">' . esc_html__( 'Content Area', 'openbuilder' ) . '</div>';
				return;
			}
		}
		parent::print_content();
	}

	/**
	 * {@inheritdoc}
	 */
	public static function get_preview_as_options() {
		$post_types               = ConditionsManager::public_post_types();
		$post_types['attachment'] = get_post_type_object( 'attachment' )->label;
		$options                  = array();
		foreach ( array_keys( $post_types ) as $post_type ) {
			$object = get_post_type_object( $post_type );
			if ( $object ) {
				$options[ 'single/' . $post_type ] = $object->labels->singular_name;
			}
		}
		return array(
			'single'   => array(
				'label'   => __( 'Single', 'openbuilder' ),
				'options' => $options,
			),
			'page/404' => __( '404', 'openbuilder' ),
		);
	}
}
