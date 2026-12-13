<?php
/**
 * Dynamic tag: Term Meta (Plus).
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
 * Meta value of the queried term on archives, or of the first term of the
 * current post in a chosen taxonomy.
 */
class Term_Meta extends \Elementor\Core\DynamicTags\Tag {

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'ob-term-meta';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Term Meta (Plus)', 'openbuilder' );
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
	public function is_settings_required() {
		return true;
	}

	/**
	 * {@inheritdoc}
	 */
	protected function register_controls() {
		$this->add_control(
			'source',
			array(
				'label'   => __( 'Source', 'openbuilder' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'archive',
				'options' => array(
					'archive' => __( 'Queried Term (Archive)', 'openbuilder' ),
					'post'    => __( 'First Term of Current Post', 'openbuilder' ),
				),
			)
		);

		$this->add_control(
			'taxonomy',
			array(
				'label'     => __( 'Taxonomy', 'openbuilder' ),
				'type'      => Controls_Manager::SELECT,
				'options'   => Module::taxonomy_options(),
				'default'   => 'category',
				'condition' => array( 'source' => 'post' ),
			)
		);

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
		$key  = $this->get_settings( 'key' );
		$term = $this->source_term();
		if ( empty( $key ) || ! $term instanceof \WP_Term ) {
			return;
		}

		$value = get_term_meta( $term->term_id, $key, true );
		if ( ! is_scalar( $value ) || '' === $value ) {
			return;
		}

		echo esc_html( (string) $value );
	}

	/**
	 * Term chosen by the source setting, or null when there is none.
	 *
	 * @return \WP_Term|null
	 */
	private function source_term() {
		global $wp_query;

		if ( 'post' === $this->get_settings( 'source' ) ) {
			return $this->post_term();
		}

		// The taxonomy loop provider sets these on the main query.
		if ( ! empty( $wp_query->is_loop_taxonomy ) && ! empty( $wp_query->loop_term ) ) {
			return get_term( $wp_query->loop_term->term_id );
		}

		$object = get_queried_object();
		return $object instanceof \WP_Term ? $object : null;
	}

	/**
	 * First term of the current post in the chosen taxonomy.
	 *
	 * @return \WP_Term|null
	 */
	private function post_term() {
		$taxonomy = $this->get_settings( 'taxonomy' );
		$post     = get_post();
		if ( empty( $taxonomy ) || ! $post instanceof \WP_Post ) {
			return null;
		}

		$terms = get_the_terms( $post, $taxonomy );
		if ( ! is_array( $terms ) || empty( $terms ) ) {
			return null;
		}

		return $terms[0];
	}
}
