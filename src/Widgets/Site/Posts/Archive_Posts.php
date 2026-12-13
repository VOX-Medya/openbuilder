<?php
/**
 * Archive posts widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Site\Posts;

use Elementor\Controls_Manager;
use Elementor\Core\Kits\Documents\Tabs\Global_Colors;
use Elementor\Core\Kits\Documents\Tabs\Global_Typography;
use Elementor\Group_Control_Typography;
use OpenBuilder\Widgets\Site\Query\Query_Module;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Lists the posts of the archive being viewed.
 */
class Archive_Posts extends Posts_Base {

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'archive-posts';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Archive Posts', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_icon() {
		return 'eicon-archive-posts';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_categories() {
		return array( 'theme-elements-archive' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_keywords() {
		return array( 'posts', 'cpt', 'archive', 'loop', 'query', 'cards', 'custom post type' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function has_widget_inner_wrapper(): bool {
		return ! \Elementor\Plugin::$instance->experiments->is_feature_active( 'e_optimized_markup' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function register_skins() {
		$this->add_skin( new Skins\Archive_Skin_Classic( $this ) );
		$this->add_skin( new Skins\Archive_Skin_Cards( $this ) );
		$this->add_skin( new Skins\Archive_Skin_Full_Content( $this ) );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function register_controls() {
		parent::register_controls();
		$this->register_pagination_section_controls();
		$this->register_nothing_found_controls();
		$this->update_control( 'pagination_type', array( 'default' => 'numbers' ) );
	}

	/**
	 * Message shown when the archive is empty.
	 */
	private function register_nothing_found_controls() {
		$this->start_controls_section( 'section_advanced', array( 'label' => __( 'Advanced', 'openbuilder' ) ) );

		$this->add_control(
			'nothing_found_message',
			array(
				'label'   => __( 'Nothing Found Message', 'openbuilder' ),
				'type'    => Controls_Manager::TEXTAREA,
				'default' => __( 'It seems we can’t find what you’re looking for.', 'openbuilder' ),
				'dynamic' => array( 'active' => true ),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_nothing_found_style',
			array(
				'tab'       => Controls_Manager::TAB_STYLE,
				'label'     => __( 'Nothing Found Message', 'openbuilder' ),
				'condition' => array( 'nothing_found_message!' => '' ),
			)
		);

		$this->add_control(
			'nothing_found_color',
			array(
				'label'     => __( 'Color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'global'    => array( 'default' => Global_Colors::COLOR_TEXT ),
				'selectors' => array( '{{WRAPPER}} .elementor-posts-nothing-found' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'nothing_found_typography',
				'global'   => array( 'default' => Global_Typography::TYPOGRAPHY_TEXT ),
				'selector' => '{{WRAPPER}} .elementor-posts-nothing-found',
			)
		);

		$this->end_controls_section();
	}

	/**
	 * {@inheritdoc}
	 */
	public function query_posts() {
		global $wp_query;

		/** Filters the archive query variables (hook name kept for existing sites). */
		$vars = apply_filters( 'elementor/theme/posts_archive/query_posts/query_vars', $wp_query->query_vars );

		$this->query = $vars !== $wp_query->query_vars ? new \WP_Query( $vars ) : $wp_query;

		Query_Module::remember_shown( wp_list_pluck( $this->query->posts, 'ID' ) );
	}
}
