<?php
/**
 * Posts widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Site\Posts;

use Elementor\Controls_Manager;
use OpenBuilder\Widgets\Site\Query\Group_Control_Related;
use OpenBuilder\Widgets\Site\Query\Query_Module;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A grid of posts from a custom query, in the classic, cards or full content skin.
 */
class Posts extends Posts_Base {

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'posts';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Posts', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_categories() {
		return array( 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_keywords() {
		return array( 'posts', 'cpt', 'item', 'loop', 'query', 'cards', 'custom post type' );
	}

	/**
	 * Falls back to posts when an imported post type does not exist.
	 *
	 * @param array $element Element data.
	 * @return array
	 */
	public function on_import( $element ) {
		if ( isset( $element['settings']['posts_post_type'] ) && ! get_post_type_object( $element['settings']['posts_post_type'] ) ) {
			$element['settings']['posts_post_type'] = 'post';
		}
		return $element;
	}

	/**
	 * {@inheritdoc}
	 */
	protected function register_skins() {
		$this->add_skin( new Skins\Skin_Classic( $this ) );
		$this->add_skin( new Skins\Skin_Cards( $this ) );
		$this->add_skin( new Skins\Skin_Full_Content( $this ) );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function register_controls() {
		parent::register_controls();

		$this->start_controls_section(
			'section_query',
			array(
				'label' => __( 'Query', 'openbuilder' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_group_control(
			Group_Control_Related::get_type(),
			array(
				'name'    => $this->get_name(),
				'presets' => array( 'full' ),
				// The layout section has its own posts per page.
				'exclude' => array( 'posts_per_page' ),
			)
		);

		if ( Archive_Note::is_editing_archive_template() ) {
			Archive_Note::add( $this, 'posts_query_id', 'posts_post_type' );
		}

		$this->end_controls_section();

		$this->register_pagination_section_controls();
	}

	/**
	 * Name of the query group control.
	 *
	 * @return string
	 */
	public function get_query_name() {
		return $this->get_name();
	}

	/**
	 * {@inheritdoc}
	 */
	public function query_posts() {
		$this->query = Query_Module::query(
			$this,
			$this->get_query_name(),
			array(
				'posts_per_page'        => $this->get_current_skin()->get_instance_value( 'posts_per_page' ),
				'paged'                 => $this->get_current_page(),
				'has_custom_pagination' => $this->is_allow_to_use_custom_page_option(),
			)
		);
	}
}
