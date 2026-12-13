<?php
/**
 * Shared base of the loop widgets.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Loop;

use OpenBuilder\Widgets\Creative\Controls;
use OpenBuilder\Widgets\Site\Posts\Posts_Base;
use OpenBuilder\Widgets\Site\Query\Query_Module;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Prints a loop item template once per post of a query. The skin (`_skin`)
 * decides what is listed: `post` for posts, `post_taxonomy` for terms.
 */
abstract class Loop_Base extends Posts_Base {

	/**
	 * {@inheritdoc}
	 */
	public function get_categories() {
		return array( 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_script_depends() {
		return array( 'imagesloaded' );
	}

	/**
	 * Name of the query group control: `{skin}_query`.
	 *
	 * @return string
	 */
	public function get_query_name() {
		return str_replace( '-', '_', $this->get_current_skin_id() ) . '_query';
	}

	/**
	 * {@inheritdoc}
	 */
	protected function get_initial_config() {
		$config                             = parent::get_initial_config();
		$config['is_loop']                  = true;
		$config['add_parent_render_header'] = true;
		$config['add_parent_render_footer'] = true;
		return $config;
	}

	/**
	 * Whether the listing prints its own grid header and footer.
	 *
	 * @param string $part `header` or `footer`.
	 * @return bool
	 */
	public function uses_parent_render( $part ) {
		$config = $this->get_config();
		return ! empty( $config[ 'add_parent_render_' . $part ] );
	}

	/**
	 * {@inheritdoc}
	 */
	public function query_posts() {
		$skin  = $this->get_current_skin();
		$query = $skin && method_exists( $skin, 'query_posts' ) ? $skin->query_posts() : false;

		if ( $query ) {
			$this->query = $query;
			return;
		}

		$this->query = Query_Module::query(
			$this,
			$this->get_query_name(),
			array(
				'posts_per_page'        => $this->get_posts_per_page_value(),
				'paged'                 => $this->get_current_page(),
				'has_custom_pagination' => $this->is_allow_to_use_custom_page_option(),
			)
		);
	}

	/**
	 * Items per page.
	 *
	 * @return mixed
	 */
	public function get_posts_per_page_value() {
		return $this->get_settings_for_display( 'posts_per_page' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function register_skins() {
		$this->add_skin( new Skins\Skin_Loop_Post( $this ) );
		$this->add_skin( new Skins\Skin_Loop_Post_Taxonomy( $this ) );
	}

	/**
	 * Controls come from the widget's spec file (same ids, defaults and
	 * selectors as saved pages use). The skins add the query controls.
	 */
	protected function register_controls() {
		Controls::apply( $this, Spec::load( $this->get_name() ) );
	}

	/**
	 * Extra classes of the items container.
	 *
	 * @return string[]
	 */
	public function get_loop_header_widget_classes() {
		return array();
	}

	/**
	 * Printed after the container opens.
	 */
	public function render_loop_header() {}

	/**
	 * Printed after the container closes.
	 */
	public function render_loop_footer() {}

	/**
	 * Runs before the skin prints.
	 */
	public function before_skin_render() {}

	/**
	 * Runs after the skin printed.
	 */
	public function after_skin_render() {}
}
