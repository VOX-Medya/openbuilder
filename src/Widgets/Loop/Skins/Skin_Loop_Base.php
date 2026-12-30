<?php
/**
 * Base skin of the loop widgets.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Loop\Skins;

use Elementor\Core\Files\CSS\Post as Post_CSS;
use Elementor\Utils;
use Elementor\Widget_Base;
use OpenBuilder\Widgets\Loop\Loop_Context;
use OpenBuilder\Widgets\Loop\Source_Controls;
use OpenBuilder\Widgets\Loop\Source_Query;
use OpenBuilder\Widgets\Site\Query\Query_Module;
use OpenBuilder\Widgets\Loop\Css\Loop_Css;
use OpenBuilder\Widgets\Loop\Css\Loop_Css_Preview;
use OpenBuilder\Widgets\Loop\Css\Loop_Dynamic_Css;
use OpenBuilder\Widgets\Loop\Taxonomy\Taxonomy_Loop_Provider;
use OpenBuilder\Widgets\Site\Posts\Archive_Note;
use OpenBuilder\Widgets\Site\Posts\Skins\Skin_Base;
use OpenBuilder\Widgets\Site\Query\Group_Control_Related;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Prints the chosen loop item template for each post, inside the listing's
 * grid markup and pagination. Registers the query controls.
 */
abstract class Skin_Loop_Base extends Skin_Base {

	use Alternate_Templates;

	/**
	 * Previous flags for active item render hooks.
	 *
	 * @var array
	 */
	private $loop_flags = array();

	/**
	 * {@inheritdoc}
	 */
	protected function _register_controls_actions() { // phpcs:ignore PSR2.Methods.MethodDeclaration.Underscore
		add_action( 'elementor/element/' . $this->parent->get_name() . '/section_query/after_section_start', array( $this, 'register_query_controls' ) );
	}

	/**
	 * Query controls, saved as `{skin}_query_*`.
	 *
	 * @param Widget_Base $widget Widget.
	 */
	public function register_query_controls( Widget_Base $widget ) {
		$this->parent = $widget;

		if ( 'post' === $this->get_id() ) {
			Source_Controls::register( $widget );
		}

		$this->add_group_control(
			Group_Control_Related::get_type(),
			array(
				'name'    => 'query',
				'presets' => array( 'full' ),
				// The layout section has its own items per page.
				'exclude' => array( 'posts_per_page' ),
			)
		);

		if ( 'loop-grid' === $widget->get_name() && Archive_Note::is_editing_archive_template() ) {
			Archive_Note::add( $widget, 'post_query_query_id', 'post_query_post_type' );
		}
	}

	/**
	 * Query that makes room for static alternate templates, if any.
	 *
	 * @return false|\WP_Query
	 */
	public function query_posts() {
		$query = $this->query_posts_for_alternate_templates();
		if ( $query ) {
			return $query;
		}
		return $this->has_custom_source() ? $this->query_loop_posts(
			array(
				'posts_per_page' => $this->parent->get_posts_per_page_value(),
				'paged'          => $this->parent->get_current_page(),
			)
		) : false;
	}

	/**
	 * Whether this post skin uses an opt-in source.
	 *
	 * @return bool
	 */
	private function has_custom_source() {
		return 'post' === $this->get_id() && (bool) $this->parent->get_settings_for_display( 'ob_source' );
	}

	/**
	 * Query factory shared with static alternate template pagination.
	 *
	 * @param array $args Paging arguments.
	 * @return \WP_Query
	 */
	protected function query_loop_posts( array $args ) {
		if ( $this->has_custom_source() ) {
			return Source_Query::query( $this->parent, $args );
		}
		return Query_Module::query( $this->parent, $this->parent->get_query_name(), $args );
	}

	/**
	 * Only published templates can render.
	 *
	 * @param int $template_id Template ID.
	 * @return bool
	 */
	protected function is_template_available( $template_id ) {
		$template = $template_id ? get_post( $template_id ) : null;
		if ( ! $template || 'trash' === $template->post_status || 'auto-draft' === $template->post_status ) {
			return false;
		}
		return 'publish' === $template->post_status;
	}

	/**
	 * Load more on click: the button wrapper gets a class to target.
	 */
	protected function maybe_add_load_more_wrapper_class() {
		$settings = $this->parent->get_settings_for_display();
		if ( isset( $settings['pagination_type'] ) && 'load_more_on_click' === $settings['pagination_type'] ) {
			$this->parent->add_render_attribute( 'wrapper', 'class', 'e-loop__load-more' );
		}
	}

	/**
	 * Builds the template CSS once, so items with dynamic styles are known
	 * before the first item prints.
	 *
	 * @param int $template_id Template id.
	 */
	protected function enqueue_loop_document_css_meta( $template_id ) {
		if ( ! empty( get_post_meta( $template_id, Post_CSS::META_KEY ) ) ) {
			return;
		}
		$css = wp_is_post_autosave( $template_id ) ? Loop_Css_Preview::create( $template_id ) : Loop_Css::create( $template_id );
		$css->update();
	}

	/**
	 * {@inheritdoc}
	 */
	public function render() {
		$plugin       = \Elementor\Plugin::$instance;
		$template_id  = $this->parent->get_settings_for_display( 'template_id' );
		$current      = $plugin->documents->get_current();
		$state        = Loop_Context::capture_postdata();
		$hook_depth   = count( $this->loop_flags );
		$skin_started = false;

		try {
			if ( ! $this->is_template_available( $template_id ) ) {
				if ( $plugin->editor->is_edit_mode() ) {
					$this->render_empty_view();
				}
				return;
			}
			if ( ! Loop_Context::can_render() ) {
				return;
			}
			$this->enqueue_loop_document_css_meta( $template_id );
			$this->alternate_templates_start();
			$this->maybe_add_load_more_wrapper_class();
			$skin_started = true;
			$this->parent->before_skin_render();
			parent::render();
			$this->parent->after_skin_render();
			$skin_started = false;
		} finally {
			if ( $skin_started ) {
				$this->parent->after_skin_render();
			}
			for ( $pending = count( $this->loop_flags ) - $hook_depth; $pending > 0; --$pending ) {
				$this->remove_render_hooks();
			}
			$this->alternate_templates_end();
			Loop_Context::restore_postdata( $state );
			if ( $current && $plugin->documents->get_current() !== $current ) {
				$plugin->documents->switch_to_document( $current );
			}
		}
	}

	/**
	 * {@inheritdoc}
	 */
	protected function add_render_hooks() {
		global $wp_query;
		$flags = array();
		foreach ( array( 'is_loop_widget', 'is_loop_taxonomy', 'loop_term' ) as $key ) {
			$flags[ $key ] = array( property_exists( $wp_query, $key ), isset( $wp_query->$key ) ? $wp_query->$key : null );
		}
		$this->loop_flags[]       = array( $wp_query, $flags );
		$wp_query->is_loop_widget = true;
		// An inner post loop must not inherit an enclosing taxonomy item.
		$wp_query->is_loop_taxonomy = false;
		$wp_query->loop_term        = null;
		add_filter( 'openbuilder/off_canvas/id', array( $this, 'filter_off_canvas_id' ) );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function remove_render_hooks() {
		$previous = array_pop( $this->loop_flags );
		if ( $previous ) {
			foreach ( $previous[1] as $key => $value ) {
				if ( $value[0] ) {
					$previous[0]->$key = $value[1];
				} else {
					unset( $previous[0]->$key );
				}
			}
		}
		remove_filter( 'openbuilder/off_canvas/id', array( $this, 'filter_off_canvas_id' ) );
	}

	/**
	 * Off-canvas widgets inside items get an id per item.
	 *
	 * @param string $id Off-canvas id.
	 * @return string
	 */
	public function filter_off_canvas_id( $id ) {
		return $this->parent->get_id() . '-' . get_the_ID() . '-' . $id;
	}

	/**
	 * {@inheritdoc}
	 */
	protected function handle_no_posts_found() {
		$settings = $this->parent->get_settings_for_display();
		?>
		<div class="e-loop-nothing-found-message">
		<?php
		if ( isset( $settings['enable_nothing_found_message'] ) && 'yes' === $settings['enable_nothing_found_message'] ) {
			$tag = Utils::validate_html_tag( $settings['nothing_found_message_html_tag'] );
			?>
			<<?php Utils::print_validated_html_tag( $tag ); ?> class="e-loop-nothing-found-message__text">
				<?php echo wp_kses_post( $settings['nothing_found_message_text'] ); ?>
			</<?php Utils::print_validated_html_tag( $tag ); ?>>
			<?php
		}
		?>
		</div>
		<?php
	}

	/**
	 * {@inheritdoc}
	 */
	protected function get_loop_header_widget_classes() {
		$classes   = $this->parent->get_loop_header_widget_classes();
		$classes[] = 'elementor-loop-container';
		return $classes;
	}

	/**
	 * Opens the items container. The grid class is set when posts were
	 * queried or terms are listed.
	 */
	protected function render_loop_header() {
		if ( $this->parent->uses_parent_render( 'header' ) ) {
			$classes = $this->get_loop_header_widget_classes();
			$query   = $this->parent->get_query();
			if ( isset( $query->found_posts ) || Taxonomy_Loop_Provider::is_loop_taxonomy() ) {
				$classes[] = 'elementor-grid';
			}

			/** Filters the container attributes (hook name kept for existing sites). */
			$attributes = apply_filters(
				'elementor/skin/loop_header_attributes',
				array(
					'class' => $classes,
					'role'  => 'list',
				)
			);
			$this->parent->add_render_attribute( 'container', $attributes );
			?>
			<div <?php $this->parent->print_render_attribute_string( 'container' ); ?>>
			<?php
		}

		$this->parent->render_loop_header();
	}

	/**
	 * Closes the container and prints the pagination.
	 */
	protected function render_loop_footer() {
		if ( $this->parent->uses_parent_render( 'footer' ) ) {
			parent::render_loop_footer();
		}
		$this->parent->render_loop_footer();
	}

	/**
	 * {@inheritdoc}
	 */
	protected function render_post() {
		if ( $this->has_alternate_templates() ) {
			$this->render_post_with_alternates();
			return;
		}
		$this->render_post_content( $this->parent->get_settings_for_display( 'template_id' ) );
	}

	/**
	 * Prints the template for the current post.
	 *
	 * @param int $template_id Template id.
	 */
	protected function render_post_content( $template_id ) {
		$this->render_item_template( $template_id, get_the_ID() );
	}

	/**
	 * Render a template with scoped post, document, position and recursion state.
	 *
	 * @param int        $template_id Template ID.
	 * @param int        $item_id Post or term ID used by dynamic CSS.
	 * @param array|null $position Optional term position.
	 */
	protected function render_item_template( $template_id, $item_id, $position = null ) {
		if ( ! $this->is_template_available( $template_id ) ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				$this->render_empty_view();
			}
			return;
		}
		$plugin   = \Elementor\Plugin::$instance;
		$document = $plugin->documents->get( $template_id );
		if ( ! $document || ! Loop_Context::can_render() ) {
			return;
		}
		$query = $this->parent->get_query();
		$index = $this->alt_static_active ? $this->alt_index : ( $query ? max( 0, (int) $query->current_post ) : 0 );
		$total = $query ? (int) $query->found_posts : 0;
		if ( null !== $position ) {
			$index = $position['index'];
			$total = $position['total'];
		}
		$start   = ( max( 1, $this->parent->get_current_page() ) - 1 ) * max( 0, (int) $this->parent->get_posts_per_page_value() );
		$current = $plugin->documents->get_current();
		$state   = Loop_Context::capture_postdata();
		Loop_Context::push( $index, $total, $start );
		try {
			$this->print_dynamic_css( $item_id, $template_id );
			$document->print_content();
		} finally {
			Loop_Context::pop();
			Loop_Context::restore_postdata( $state );
			if ( $current && $plugin->documents->get_current() !== $current ) {
				$plugin->documents->switch_to_document( $current );
			}
		}
	}

	/**
	 * Prints the dynamic style rules of the template for one item.
	 *
	 * @param int $post_id     Item id (post or term).
	 * @param int $template_id Template id.
	 */
	protected function print_dynamic_css( $post_id, $template_id ) {
		$plugin   = \Elementor\Plugin::$instance;
		$document = $plugin->documents->get_doc_for_frontend( $template_id );
		if ( ! $document ) {
			return;
		}

		$plugin->documents->switch_to_document( $document );

		try {
			$css = ( new Loop_Dynamic_Css( $post_id, $template_id ) )->get_content();
			if ( empty( $css ) ) {
				return;
			}

			$css = str_replace( '.elementor-' . $post_id, '.e-loop-item-' . $post_id, $css );
			// The CSS differs per item. The scripts skip styles whose ID is on the page already, so the ID names the item.
			\OpenBuilder\Support\Inline_Style::print_css( 'openbuilder-loop-dynamic-' . $template_id . '-' . $post_id, $css );
		} finally {
			$plugin->documents->restore_document();
		}
	}

	/**
	 * Placeholder the editor fills when no template is chosen.
	 */
	protected function render_empty_view() {
		?>
		<div class="e-loop-empty-view__wrapper"></div>
		<?php
	}
}
