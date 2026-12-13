<?php
/**
 * Dynamic tag: Query Var (Plus).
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
 * Data of the main query: current page number, search query, found posts, or
 * the current post's position in the loop.
 */
class Query_Var extends \Elementor\Core\DynamicTags\Tag {

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'ob-query-var';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Query Var (Plus)', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_group() {
		return Module::SITE_GROUP;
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
	public function get_panel_template_setting_key() {
		return 'field';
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
			'field',
			array(
				'label'   => __( 'Value', 'openbuilder' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'paged',
				'options' => array(
					'paged'       => __( 'Current Page Number', 'openbuilder' ),
					'search'      => __( 'Search Query', 'openbuilder' ),
					'found_posts' => __( 'Found Posts (Archive/Search)', 'openbuilder' ),
					'position'    => __( 'Post Position (X of Y)', 'openbuilder' ),
				),
			)
		);
	}

	/**
	 * {@inheritdoc}
	 */
	public function render() {
		global $wp_query;
		if ( ! isset( $wp_query ) ) {
			return;
		}

		switch ( $this->get_settings( 'field' ) ) {
			case 'paged':
				$paged = max( 1, (int) get_query_var( 'paged' ), (int) get_query_var( 'page' ) );
				echo esc_html( (string) $paged );
				return;
			case 'search':
				echo esc_html( get_search_query() );
				return;
			case 'found_posts':
				if ( is_archive() || is_search() ) {
					echo esc_html( (string) (int) $wp_query->found_posts );
				}
				return;
			case 'position':
				if ( $wp_query->current_post >= 0 && $wp_query->post_count > 0 ) {
					// translators: 1: current position, 2: total posts.
					echo esc_html( sprintf( __( '%1$s of %2$s', 'openbuilder' ), $wp_query->current_post + 1, $wp_query->post_count ) );
				}
				return;
		}
	}
}
