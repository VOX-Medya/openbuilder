<?php
/**
 * Shared post source controls for the TagsPlus post tags.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\TagsPlus;

use Elementor\Controls_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Resolves which post a tag reads from: the current post, its parent, a post
 * id, or the first post of an ACF relationship or post object field.
 */
trait Post_Source {

	/**
	 * Adds the source controls.
	 */
	protected function add_post_source_controls() {
		$this->add_control(
			'source',
			array(
				'label'   => __( 'Source', 'openbuilder' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'current',
				'options' => array(
					'current' => __( 'Current Post', 'openbuilder' ),
					'parent'  => __( 'Parent Post', 'openbuilder' ),
					'id'      => __( 'Specific Post (ID)', 'openbuilder' ),
					'acf'     => __( 'ACF Relationship Field', 'openbuilder' ),
				),
			)
		);

		$this->add_control(
			'post_id',
			array(
				'label'     => __( 'Post ID', 'openbuilder' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 1,
				'condition' => array( 'source' => 'id' ),
				'ai'        => array( 'active' => false ),
			)
		);

		// The ACF source only exists when ACF is active.
		if ( class_exists( '\acf' ) ) {
			$this->add_control(
				'acf_field',
				array(
					'label'       => __( 'Field Name', 'openbuilder' ),
					'type'        => Controls_Manager::TEXT,
					'placeholder' => 'related_posts',
					'condition'   => array( 'source' => 'acf' ),
					'ai'          => array( 'active' => false ),
				)
			);
		}
	}

	/**
	 * Post object chosen by the source setting, or null when there is none.
	 *
	 * @return \WP_Post|null
	 */
	protected function source_post() {
		$post = $this->resolve_post();
		return $this->can_show( $post ) ? $post : null;
	}

	/**
	 * Whether a post other than the one being viewed may be shown: only
	 * public, published posts without a password, unless the viewer can read it.
	 *
	 * @param \WP_Post|null $post Post.
	 * @return bool
	 */
	private function can_show( $post ) {
		if ( ! $post instanceof \WP_Post ) {
			return false;
		}
		if ( current_user_can( 'read_post', $post->ID ) && ( 'publish' === $post->post_status || is_user_logged_in() ) ) {
			return ! post_password_required( $post );
		}
		return 'publish' === $post->post_status && is_post_publicly_viewable( $post ) && ! post_password_required( $post );
	}

	/**
	 * Post object chosen by the source setting.
	 *
	 * @return \WP_Post|null
	 */
	private function resolve_post() {
		$source = $this->get_settings( 'source' );

		if ( 'id' === $source ) {
			return get_post( (int) $this->get_settings( 'post_id' ) );
		}

		$post = get_post();
		if ( ! $post instanceof \WP_Post ) {
			return null;
		}

		if ( 'parent' === $source ) {
			$parent = wp_get_post_parent_id( $post );
			return $parent ? get_post( $parent ) : null;
		}

		if ( 'acf' === $source && class_exists( '\acf' ) ) {
			return $this->acf_source_post( $post );
		}

		return $post;
	}

	/**
	 * First post of an ACF relationship or post object field.
	 *
	 * @param \WP_Post $post Post holding the field.
	 * @return \WP_Post|null
	 */
	private function acf_source_post( $post ) {
		$field = $this->get_settings( 'acf_field' );
		if ( empty( $field ) || ! function_exists( 'get_field' ) ) {
			return null;
		}

		$value = get_field( $field, $post->ID );
		if ( is_array( $value ) ) {
			$value = reset( $value );
		}
		if ( is_object( $value ) && isset( $value->ID ) ) {
			$value = $value->ID;
		}
		if ( ! is_numeric( $value ) ) {
			return null;
		}

		return get_post( (int) $value );
	}
}
