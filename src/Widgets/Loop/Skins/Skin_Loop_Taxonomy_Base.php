<?php
/**
 * Base of the skins that list terms.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Loop\Skins;

use Elementor\Widget_Base;
use OpenBuilder\Widgets\Loop\Loop_Builder;
use OpenBuilder\Widgets\Loop\Loop_Context;
use OpenBuilder\Widgets\Loop\Taxonomy\Group_Control_Taxonomy;
use OpenBuilder\Widgets\Loop\Taxonomy\Taxonomy_Loop_Provider;
use OpenBuilder\Widgets\Loop\Taxonomy\Term_Lister;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Prints the template once per term. While a term prints, the main query
 * carries it in `loop_term` so dynamic tags read the term.
 */
abstract class Skin_Loop_Taxonomy_Base extends Skin_Loop_Base {

	use Term_Lister;

	/**
	 * Current term position.
	 *
	 * @var array
	 */
	private $term_position = array();

	/**
	 * Post type whose taxonomies are listed.
	 *
	 * @var string
	 */
	protected $post_type = 'post';

	/**
	 * Settings helper.
	 *
	 * @var Taxonomy_Loop_Provider
	 */
	protected $provider;

	/**
	 * Default taxonomy.
	 *
	 * @return string
	 */
	abstract protected function get_default_source_option();

	/**
	 * Settings helper of this skin.
	 *
	 * @return Taxonomy_Loop_Provider
	 */
	protected function provider() {
		if ( ! $this->provider ) {
			$this->provider = new Taxonomy_Loop_Provider( $this->get_id(), $this->get_default_source_option() );
		}
		return $this->provider;
	}

	/**
	 * {@inheritdoc}
	 */
	public function render() {
		$plugin      = \Elementor\Plugin::$instance;
		$template_id = $this->parent->get_settings_for_display( 'template_id' );
		$current     = $plugin->documents->get_current();
		$state       = Loop_Context::capture_postdata();

		try {
			if ( ! $this->is_template_available( $template_id ) ) {
				if ( $plugin->editor->is_edit_mode() ) {
					$this->render_empty_view();
				}
				return;
			}
			if ( Loop_Context::can_render() ) {
				$this->print_terms( $this->get_terms(), $template_id );
			}
		} finally {
			Loop_Context::restore_postdata( $state );
			if ( $current && $plugin->documents->get_current() !== $current ) {
				$plugin->documents->switch_to_document( $current );
			}
		}
	}

	/**
	 * Prints the container, one item per term and the footer.
	 *
	 * @param \WP_Term[] $terms       Terms.
	 * @param int        $template_id Template id.
	 */
	protected function print_terms( $terms, $template_id ) {
		global $wp_query;
		$query = $wp_query;
		$flags = array();
		foreach ( array( 'is_loop_taxonomy', 'loop_term' ) as $key ) {
			$flags[ $key ] = array( property_exists( $query, $key ), isset( $query->$key ) ? $query->$key : null );
		}
		$query->is_loop_taxonomy = ! empty( $terms );
		$skin_started            = false;

		try {
			$this->enqueue_loop_document_css_meta( $template_id );
			$this->maybe_add_load_more_wrapper_class();
			$skin_started = true;
			$this->parent->before_skin_render();
			$this->render_loop_header();

			foreach ( array_values( $terms ) as $index => $term ) {
				$query->loop_term    = $term;
				$this->term_position = array(
					'index' => $index,
					'total' => count( $terms ),
				);
				$this->render_post();
				$query->loop_term = null;
			}

			$this->render_loop_footer();
			$this->parent->after_skin_render();
			$skin_started = false;
		} finally {
			if ( $skin_started ) {
				$this->parent->after_skin_render();
			}
			foreach ( $flags as $key => $value ) {
				if ( $value[0] ) {
					$query->$key = $value[1];
				} else {
					unset( $query->$key );
				}
			}
			$this->term_position = array();
		}
	}

	/**
	 * Prints the template for the current term.
	 */
	protected function render_post() {
		global $wp_query;
		$template_id = $this->parent->get_settings_for_display( 'template_id' );
		$term_id     = isset( $wp_query->loop_term->term_id ) ? $wp_query->loop_term->term_id : 0;
		$this->render_item_template( $template_id, $term_id, $this->term_position );
	}

	/**
	 * Terms have no pagination.
	 */
	protected function render_loop_footer() {
		if ( $this->parent->uses_parent_render( 'footer' ) ) {
			?>
			</div>
			<?php
		}
		$this->parent->render_loop_footer();
	}

	/**
	 * Query controls, saved as `{skin}_query_*` and `{skin}_*`.
	 *
	 * @param Widget_Base $widget Widget.
	 */
	public function register_query_controls( Widget_Base $widget ) {
		$this->parent = $widget;
		$provider     = $this->provider();
		$post_types   = Taxonomy_Loop_Provider::get_supported_cpts( $this->post_type );

		$this->add_group_control(
			Group_Control_Taxonomy::get_type(),
			array(
				'name'           => Taxonomy_Loop_Provider::QUERY_CONTROL_GROUP_NAME,
				'post_type'      => Taxonomy_Loop_Provider::get_default_source_type( $this->get_id() ),
				'presets'        => array( 'include', 'exclude' ),
				'fields_options' => array(
					'post_type'     => array(
						'default' => $this->get_default_source_option(),
						'options' => $this->get_taxonomy_options( $post_types ),
					),
					'filter_by'     => $provider->get_control_args( Taxonomy_Loop_Provider::FILTER_BY, false ),
					'query_include' => $provider->get_control_args( Taxonomy_Loop_Provider::INCLUDE_TAB, false ),
					'query_exclude' => $provider->get_control_args( Taxonomy_Loop_Provider::EXCLUDE_TAB, false ),
				),
				'exclude'        => array( 'include', 'exclude' ),
			)
		);

		foreach ( array(
			Taxonomy_Loop_Provider::PARENT,
			Taxonomy_Loop_Provider::INCLUDE,
			Taxonomy_Loop_Provider::EXCLUDE,
			Taxonomy_Loop_Provider::ORDER_BY,
			Taxonomy_Loop_Provider::ORDER,
			Taxonomy_Loop_Provider::AVOID_DUPLICATES,
			Taxonomy_Loop_Provider::HIDE_EMPTY,
			Taxonomy_Loop_Provider::OFFSET,
			Taxonomy_Loop_Provider::HIERARCHICAL,
			Taxonomy_Loop_Provider::QUERY_DEPTH,
			Taxonomy_Loop_Provider::QUERY_ID,
		) as $key ) {
			$this->add_control( $key, $provider->get_control_args( $key, true ) );
		}
	}

	/**
	 * Terms to print.
	 *
	 * @return \WP_Term[]
	 */
	protected function get_terms() {
		$display  = $this->parent->get_settings_for_display();
		$settings = $this->provider()->get_query_settings( $display );

		add_filter( 'elementor/loop_taxonomy/args', array( $this, 'filter_loop_taxonomy_args' ), 10, 3 );
		$terms = $this->get_filtered_taxonomies( $settings, $settings );
		remove_filter( 'elementor/loop_taxonomy/args', array( $this, 'filter_loop_taxonomy_args' ) );

		Loop_Builder::remember_terms( wp_list_pluck( $terms, 'term_id' ) );

		return $terms;
	}

	/**
	 * Leaves out terms other taxonomy loops showed, when asked to.
	 *
	 * @param array $args             get_terms() arguments.
	 * @param array $settings         Term settings.
	 * @param array $display_settings Display settings.
	 * @return array
	 */
	public function filter_loop_taxonomy_args( $args, $settings, $display_settings ) {
		$key     = $this->provider()->get_property_name( Taxonomy_Loop_Provider::AVOID_DUPLICATES );
		$current = $this->parent->get_settings_for_display();

		if ( isset( $current[ $key ] ) && 'yes' === $current[ $key ] ) {
			$exclude         = isset( $args['exclude'] ) && is_array( $args['exclude'] ) ? $args['exclude'] : array();
			$args['exclude'] = array_merge( $exclude, Loop_Builder::shown_terms() );
		}

		return $args;
	}
}
