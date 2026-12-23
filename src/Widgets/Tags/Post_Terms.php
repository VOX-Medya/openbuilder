<?php
/**
 * Dynamic tag: Post Terms.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Tags;

use Elementor\Controls_Manager;
use Elementor\Modules\DynamicTags\Module as TagsModule;
use OpenBuilder\Compat\ProHooks;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Terms of the current post in one taxonomy, linked or plain.
 */
class Post_Terms extends \Elementor\Core\DynamicTags\Tag {

	use \OpenBuilder\DynamicTags\Advanced_Output;

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'post-terms';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Post Terms', 'openbuilder' );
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
		$args = array(
			'show_in_nav_menus' => true,
			'object_type'       => array( get_post_type() ),
		);

		/** Filters the taxonomy list arguments while the pro-hooks module is active. */
		$args = ProHooks::filter( 'elementor_pro/dynamic_tags/post_terms/taxonomy_args', $args );

		$object_types = isset( $args['object_type'] ) ? (array) $args['object_type'] : null;
		unset( $args['object_type'] );

		$options = array();
		foreach ( wp_filter_object_list( get_taxonomies( array(), 'objects' ), $args ) as $name => $taxonomy ) {
			// Matches any of the post types, unlike get_taxonomies() (core ticket 27918).
			if ( null !== $object_types && ! array_intersect( $object_types, $taxonomy->object_type ) ) {
				continue;
			}
			$options[ $name ] = $taxonomy->label;
		}

		$this->add_control(
			'taxonomy',
			array(
				'label'   => __( 'Taxonomy', 'openbuilder' ),
				'type'    => Controls_Manager::SELECT,
				'options' => $options,
				'default' => 'post_tag',
			)
		);

		$this->add_control(
			'separator',
			array(
				'label'   => __( 'Separator', 'openbuilder' ),
				'type'    => Controls_Manager::TEXT,
				'default' => ', ',
				'ai'      => array( 'active' => false ),
			)
		);

		$this->add_control(
			'link',
			array(
				'label'   => __( 'Link', 'openbuilder' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => 'yes',
			)
		);
	}

	/**
	 * {@inheritdoc}
	 */
	public function render() {
		$settings = $this->get_settings();

		if ( 'yes' === $settings['link'] || true === $settings['link'] ) {
			$value = get_the_term_list( get_the_ID(), $settings['taxonomy'], '', $settings['separator'] );
		} else {
			$terms = get_the_terms( get_the_ID(), $settings['taxonomy'] );
			if ( is_wp_error( $terms ) || empty( $terms ) ) {
				return;
			}
			$names = array();
			foreach ( $terms as $term ) {
				$names[] = '<span>' . $term->name . '</span>';
			}
			$value = implode( $settings['separator'], $names );
		}

		echo wp_kses_post( $value );
	}
}
