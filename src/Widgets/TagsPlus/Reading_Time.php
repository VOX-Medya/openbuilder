<?php
/**
 * Dynamic tag: Reading Time (Plus).
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\TagsPlus;

use Elementor\Controls_Manager;
use Elementor\Modules\DynamicTags\Module as TagsModule;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Estimated reading time of the current post.
 */
class Reading_Time extends \Elementor\Core\DynamicTags\Tag {

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'ob-reading-time';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Reading Time (Plus)', 'openbuilder' );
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
	public function is_settings_required() {
		return true;
	}

	/**
	 * {@inheritdoc}
	 */
	protected function register_controls() {
		$this->add_control(
			'wpm',
			array(
				'label'       => __( 'Words per Minute', 'openbuilder' ),
				'type'        => Controls_Manager::NUMBER,
				'default'     => 250,
				'min'         => 60,
				'max'         => 1000,
				'description' => __( 'Average reading speed used for the estimate.', 'openbuilder' ),
			)
		);

		$this->add_control(
			'format',
			array(
				'label'       => __( 'Label Format', 'openbuilder' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '%d min read',
				/* translators: %d: placeholder, replaced with the number of minutes. */
				'description' => __( '%d is replaced with the number of minutes.', 'openbuilder' ),
				'ai'          => array( 'active' => false ),
			)
		);
	}

	/**
	 * {@inheritdoc}
	 */
	public function render() {
		$post = get_post();
		if ( ! $post instanceof \WP_Post ) {
			return;
		}

		$words = str_word_count( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ) );
		if ( $words < 1 ) {
			return;
		}

		$wpm     = (int) $this->get_settings( 'wpm' );
		$minutes = (int) ceil( $words / max( 1, $wpm ) );
		$format  = $this->get_settings( 'format' );
		if ( empty( $format ) ) {
			$format = '%d min read';
		}

		echo esc_html( str_replace( '%d', (string) $minutes, $format ) );
	}
}
