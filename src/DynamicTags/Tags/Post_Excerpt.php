<?php
/**
 * Dynamic tag: Post Excerpt.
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
 * Post Excerpt.
 */
class Post_Excerpt extends \Elementor\Core\DynamicTags\Tag {

	use \OpenBuilder\DynamicTags\Advanced_Output;

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'post-excerpt';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Post Excerpt', 'openbuilder' );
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
			'max_length',
			array(
				'label'            => __( 'Excerpt Length', 'openbuilder' ),
				'type'             => Controls_Manager::NUMBER,
				'default'          => null,
				'min'              => 0,
				'step'             => 1,
				'should_force_int' => true,
			)
		);

		$this->add_control(
			'apply_to_post_content',
			array(
				'label'     => __( 'Apply to post content', 'openbuilder' ),
				'type'      => Controls_Manager::SWITCHER,
				'label_on'  => __( 'Yes', 'openbuilder' ),
				'label_off' => __( 'No', 'openbuilder' ),
				'default'   => 'no',
			)
		);
	}

	/**
	 * {@inheritdoc}
	 */
	public function render() {
		$post     = get_post();
		$settings = $this->get_settings_for_display();
		if ( ! $post ) {
			return;
		}

		$from_content = isset( $settings['apply_to_post_content'] ) && ( 'yes' === $settings['apply_to_post_content'] || true === $settings['apply_to_post_content'] );

		if ( empty( $post->post_excerpt ) && ( ! $from_content || empty( $post->post_content ) ) ) {
			return;
		}

		$excerpt = (string) $post->post_excerpt;
		if ( '' === $excerpt && $from_content ) {
			$excerpt = apply_filters( 'the_excerpt', get_the_excerpt( $post ) );
		}

		$max_length = isset( $settings['max_length'] ) ? (int) $settings['max_length'] : 0;
		echo wp_kses_post( Module::trim_words( $excerpt, $max_length ) );
	}
}
