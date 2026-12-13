<?php
/**
 * Taxonomy Filter widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Loop;

use Elementor\Utils;
use Elementor\Widget_Base;
use OpenBuilder\Widgets\Creative\Controls;
use OpenBuilder\Widgets\Loop\Taxonomy\Loop_Filter;
use OpenBuilder\Widgets\Loop\Taxonomy\Term_Lister;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A bar of term buttons that filters a loop grid of the page.
 */
class Taxonomy_Filter extends Widget_Base {

	use Term_Lister;

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'taxonomy-filter';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Taxonomy Filter', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_icon() {
		return 'eicon-taxonomy-filter';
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
		return array( 'filter', 'loop', 'filter bar', 'taxonomy', 'categories', 'tags' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_style_depends(): array {
		return array( 'widget-loop-filter' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_script_depends() {
		return array( 'ob-loop-taxonomy-filter' );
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
	protected function register_controls() {
		Controls::apply( $this, Spec::load( 'taxonomy-filter' ) );
	}

	/**
	 * Message shown in the editor when there is nothing to show.
	 *
	 * @param string $key Message key.
	 */
	private function print_editor_notice( $key ) {
		if ( ! \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
			return;
		}
		$messages = array(
			'select_loop_widget'   => __( 'Choose a loop grid for the filter.', 'openbuilder' ),
			'no_taxonomy_selected' => __( 'Choose a taxonomy.', 'openbuilder' ),
			'no_terms_found'       => __( 'The taxonomy has no terms to show.', 'openbuilder' ),
		);
		?>
		<div class="e-filter-empty"><?php echo esc_html( $messages[ $key ] ); ?></div>
		<?php
	}

	/**
	 * Id of the document that holds the grid: the template printing in the
	 * current location, or the viewed post.
	 *
	 * @return int
	 */
	private function get_document_id() {
		$module    = \OpenBuilder\ThemeBuilder\Module::instance();
		$location  = $module->get_locations_manager()->get_current_location();
		$documents = $module->get_conditions_manager()->get_documents_for_location( $location );

		if ( empty( $documents ) ) {
			return get_the_ID();
		}

		$post_id = 0;
		foreach ( $documents as $document ) {
			$post_id = $document->get_post()->ID;
		}
		return $post_id;
	}

	/**
	 * Saved data of the filtered grid.
	 *
	 * @param int|null $post_id Document id, the location's template by default.
	 * @return array|false
	 */
	private function get_grid_data( $post_id = null ) {
		$document = \Elementor\Plugin::$instance->documents->get_doc_for_frontend( null === $post_id ? $this->get_document_id() : $post_id );
		if ( ! $document ) {
			return false;
		}
		return Utils::find_element_recursive( $document->get_elements_data(), $this->get_settings_for_display( 'selected_element' ) );
	}

	/**
	 * Settings of the filtered grid.
	 *
	 * @return array
	 */
	private function get_grid_settings() {
		$data = $this->get_grid_data();
		return ! empty( $data['settings'] ) ? $data['settings'] : array();
	}

	/**
	 * Post ids the grid's query finds, for hiding empty terms.
	 *
	 * @return int[]|null
	 */
	private function get_grid_post_ids() {
		$current = \Elementor\Plugin::$instance->documents->get_current();
		$data    = $this->get_grid_data( $current ? $current->get_main_id() : get_the_ID() );
		if ( ! $data ) {
			return null;
		}
		$grid = \Elementor\Plugin::$instance->elements_manager->create_element_instance( $data );
		if ( ! $grid || ! method_exists( $grid, 'get_query_name' ) ) {
			return null;
		}

		global $wp_query;
		$wp_query->include_field_ids_arg = true;
		add_filter( 'elementor/query/query_args', array( $this, 'keep_own_term_clauses' ), 15, 2 );

		$query = new Unlisted_Post_Query(
			$grid,
			$grid->get_query_name(),
			array(
				'posts_per_page' => -1,
				'fields'         => 'ids',
			)
		);
		$ids   = $query->get_query()->posts;

		remove_filter( 'elementor/query/query_args', array( $this, 'keep_own_term_clauses' ), 15 );
		unset( $wp_query->include_field_ids_arg );

		return $ids;
	}

	/**
	 * Leaves out clauses that filters added, so the bar does not filter itself.
	 *
	 * @param array $args Query arguments.
	 * @return array
	 */
	public function keep_own_term_clauses( $args ) {
		global $wp_query;
		if ( isset( $args['tax_query'] ) && ! empty( $wp_query->include_field_ids_arg ) ) {
			$args['tax_query'] = array_filter( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_query_tax_query
				$args['tax_query'],
				function ( $clause ) {
					return isset( $clause['field'] ) && 'term_taxonomy_id' === $clause['field'];
				}
			);
		}
		return $args;
	}

	/**
	 * Terms of the chosen taxonomy.
	 *
	 * @param array $settings Settings for display.
	 * @return \WP_Term[]
	 */
	private function get_terms( array $settings ) {
		$object_ids = null;
		if ( ! empty( $settings['selected_element'] ) && ! wp_doing_ajax() && $this->should_hide_empty_items( $settings ) ) {
			$object_ids = $this->get_grid_post_ids();
		}
		return $this->get_filtered_taxonomies( $settings, $settings, $object_ids );
	}

	/**
	 * URL of the page without paging, as the bar's base.
	 *
	 * @return string
	 */
	private function get_base_url() {
		if ( is_page() || is_single() ) {
			return get_permalink();
		}
		if ( is_year() ) {
			return get_year_link( get_query_var( 'year' ) );
		}
		if ( is_month() ) {
			return get_month_link( get_query_var( 'year' ), get_query_var( 'monthnum' ) );
		}
		if ( is_day() ) {
			return get_day_link( get_query_var( 'year' ), get_query_var( 'monthnum' ), get_query_var( 'day' ) );
		}
		if ( is_category() || is_tag() || is_tax() ) {
			$term = get_queried_object();
			return get_term_link( $term->term_id, $term->taxonomy );
		}
		if ( is_author() ) {
			return get_author_posts_url( get_the_author_meta( 'ID' ) );
		}
		if ( is_search() ) {
			return get_search_link();
		}
		if ( is_archive() ) {
			return get_post_type_archive_link( get_post_type() );
		}
		if ( is_singular() && ! in_array( get_post_type(), array( 'post', 'page' ), true ) ) {
			$type = get_post_type_object( get_post_type() );
			return $type->has_archive ? get_post_type_archive_link( get_post_type() ) : get_permalink();
		}
		if ( ! is_front_page() && is_home() ) {
			return get_permalink( get_option( 'page_for_posts' ) );
		}
		return home_url( '/' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function render() {
		$settings = $this->get_settings_for_display();
		$grid_id  = $settings['selected_element'];
		$taxonomy = $settings['taxonomy'];

		$settings['taxonomy'] = $taxonomy;
		$terms                = $this->get_terms( $settings );

		if ( empty( $grid_id ) ) {
			$this->print_editor_notice( 'select_loop_widget' );
			return;
		}
		if ( empty( $taxonomy ) ) {
			$this->print_editor_notice( 'no_taxonomy_selected' );
			return;
		}
		if ( empty( $terms ) ) {
			$this->print_editor_notice( 'no_terms_found' );
			return;
		}

		$filter  = Loop_Filter::instance();
		$active  = array();
		$current = $filter->get_query_string_filters();
		if ( array_key_exists( $grid_id, $current ) ) {
			$active = $current[ $grid_id ]['taxonomy'];
		}

		$grid_settings = $this->get_grid_settings();
		$skin          = ! empty( $grid_settings['_skin'] ) ? $grid_settings['_skin'] : 'post';
		$limit         = $settings['number_of_taxonomies'];
		$active_count  = 0;
		$counted       = 0;

		$this->add_render_attribute(
			'filter-bar',
			array(
				'class'         => 'e-filter',
				'role'          => 'search',
				'data-base-url' => $this->get_base_url(),
				'data-page-num' => max( 1, get_query_var( 'paged' ), get_query_var( 'page' ) ),
			)
		);
		?>
		<search <?php $this->print_render_attribute_string( 'filter-bar' ); ?>>
			<?php
			foreach ( $terms as $term ) {
				++$counted;
				$pressed = 'false';

				if ( ! isset( $term->taxonomy ) || $filter->is_term_excluded( $grid_settings, $term, $taxonomy, $skin ) ) {
					continue;
				}

				if ( array_key_exists( $term->taxonomy, $active ) && in_array( urldecode( $term->slug ), $active[ $term->taxonomy ]['terms'] ) ) { // phpcs:ignore WordPress.PHP.StrictInArray.MissingTrueStrict
					$pressed = 'true';
					++$active_count;
				}

				if ( ! empty( $limit ) && $counted > $limit ) {
					continue;
				}

				/** Lets slugs with non-latin characters print readable (WordPress core filter). */
				$slug = apply_filters( 'editable_slug', $term->slug, $term );
				?>
				<button class="e-filter-item" data-filter="<?php echo esc_attr( $slug ); ?>" aria-pressed="<?php echo esc_attr( $pressed ); ?>"><?php echo esc_html( $term->name ); ?></button>
			<?php } ?>

			<?php if ( 'yes' === $settings['show_first_item'] ) : ?>
			<button class="e-filter-item" data-filter="__all" aria-pressed="<?php echo esc_attr( 0 === $active_count ? 'true' : 'false' ); ?>">
				<?php echo wp_kses_post( $settings['first_item_title'] ); ?>
			</button>
			<?php endif; ?>
		</search>
		<?php
	}
}
