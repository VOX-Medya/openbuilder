<?php
/**
 * The loop element.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Atomic\Loop;

use Elementor\Core\Breakpoints\Manager as Breakpoints_Manager;
use Elementor\Modules\AtomicWidgets\Controls\Section;
use Elementor\Modules\AtomicWidgets\Controls\Types\Select_Control;
use Elementor\Modules\AtomicWidgets\Controls\Types\Switch_Control;
use Elementor\Modules\AtomicWidgets\Controls\Types\Text_Control;
use Elementor\Modules\AtomicWidgets\Elements\Base\Element_Builder;
use Elementor\Modules\AtomicWidgets\PropTypes\Attributes_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Classes_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Primitives\Boolean_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Primitives\String_Prop_Type;
use Elementor\Modules\AtomicWidgets\Styles\Style_Definition;
use Elementor\Modules\AtomicWidgets\Styles\Style_Variant;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * `e-collection-loop`: runs the query and shares it with its layout,
 * pagination and empty state through the render context.
 */
class Collection_Loop extends Part {

	const ELEMENT_TYPE     = 'e-collection-loop';
	const TEMPLATE         = 'collection-loop';
	const LOCKED           = false;
	const CONTEXT_KEY      = 'collection-loop';
	const LAYOUT_ID_PREFIX = 'e-collection-loop-layout-';
	const PAGINATION       = 'pagination';
	const PAGINATION_TYPE  = 'pagination_type';
	const PAGINATION_LOAD  = 'pagination_load_type';
	const EMPTY_STATE      = 'empty_state';
	const LOAD_PAGE_RELOAD = 'page_reload';
	const LOAD_AJAX        = 'ajax';
	const TYPE_PREV_NEXT   = 'prev_next';
	const SCRIPT_HANDLE    = 'ob-collection-loop';

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return esc_html__( 'Loop', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_keywords() {
		return array( 'loop', 'collection', 'repeater', 'posts', 'grid', 'dynamic', 'query', 'listing' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_icon() {
		return 'eicon-loop-widget';
	}

	/**
	 * {@inheritdoc}
	 */
	protected static function define_props_schema(): array {
		return Non_Overridable::schema(
			array(
				'classes'             => Classes_Prop_Type::make()->default( array() ),
				'attributes'          => Attributes_Prop_Type::make(),
				'query'               => Query_Prop_Type::make()->default(
					array(
						'template_type' => String_Prop_Type::generate( Post_Type::ID ),
						'source'        => String_Prop_Type::generate( 'post' ),
					)
				),
				self::PAGINATION      => Boolean_Prop_Type::make()->default( false ),
				self::PAGINATION_TYPE => String_Prop_Type::make()->enum( array( self::TYPE_PREV_NEXT ) )->default( self::TYPE_PREV_NEXT ),
				self::PAGINATION_LOAD => String_Prop_Type::make()->enum( array( self::LOAD_PAGE_RELOAD, self::LOAD_AJAX ) )->default( self::LOAD_PAGE_RELOAD ),
				self::EMPTY_STATE     => Boolean_Prop_Type::make()->default( false ),
			)
		);
	}

	/**
	 * {@inheritdoc}
	 */
	protected function define_atomic_controls(): array {
		return array(
			Section::make()
				->set_label( __( 'Structure', 'openbuilder' ) )
				->set_id( 'structure' )
				->set_items(
					array(
						Switch_Control::bind_to( self::PAGINATION )->set_label( __( 'Pagination', 'openbuilder' ) ),
						Select_Control::bind_to( self::PAGINATION_TYPE )
							->set_label( __( 'Pagination type', 'openbuilder' ) )
							->set_options(
								array(
									array(
										'value' => self::TYPE_PREV_NEXT,
										'label' => __( 'Prev / Next', 'openbuilder' ),
									),
								)
							),
						Select_Control::bind_to( self::PAGINATION_LOAD )
							->set_label( __( 'Load type', 'openbuilder' ) )
							->set_options(
								array(
									array(
										'value' => self::LOAD_PAGE_RELOAD,
										'label' => __( 'Page reload', 'openbuilder' ),
									),
									array(
										'value' => self::LOAD_AJAX,
										'label' => __( 'AJAX', 'openbuilder' ),
									),
								)
							),
						Switch_Control::bind_to( self::EMPTY_STATE )->set_label( __( 'Empty state', 'openbuilder' ) ),
					)
				),
			Section::make()
				->set_label( __( 'Settings', 'openbuilder' ) )
				->set_id( 'settings' )
				->set_items(
					array(
						Text_Control::bind_to( '_cssid' )
							->set_label( __( 'ID', 'openbuilder' ) )
							->set_meta( $this->get_css_id_control_meta() ),
					)
				),
		);
	}

	/**
	 * {@inheritdoc}
	 */
	protected function define_base_styles(): array {
		return array(
			static::BASE_STYLE_KEY => Style_Definition::make()
				->add_variant(
					Style_Variant::make()
						->set_breakpoint( Breakpoints_Manager::BREAKPOINT_KEY_DESKTOP )
						->add_prop( 'display', String_Prop_Type::generate( 'block' ) )
				),
		);
	}

	/**
	 * {@inheritdoc}
	 */
	protected function define_default_children() {
		return array(
			Element_Builder::make( Layout::ELEMENT_TYPE )
				->meta( array( 'required' => true ) )
				->children(
					array(
						Element_Builder::make( Item::ELEMENT_TYPE )->meta( array( 'required' => true ) )->build(),
					)
				)
				->build(),
		);
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_script_depends() {
		$depends   = parent::get_script_depends();
		$depends[] = self::SCRIPT_HANDLE;
		return $depends;
	}

	/**
	 * {@inheritdoc}
	 */
	public function register_frontend_handlers() {
		$deps = array();
		if ( class_exists( '\Elementor\Modules\AtomicWidgets\Elements\Loader\Frontend_Assets_Loader' ) ) {
			$deps[] = \Elementor\Modules\AtomicWidgets\Elements\Loader\Frontend_Assets_Loader::FRONTEND_HANDLERS_HANDLE;
		}
		wp_register_script(
			self::SCRIPT_HANDLE,
			\OpenBuilder\Support\Assets::src( 'assets/js/frontend/collection-loop.js' ),
			$deps,
			OPENBUILDER_VERSION,
			true
		);
	}

	/**
	 * Shares the query with the children.
	 *
	 * @return array
	 */
	protected function define_render_context(): array {
		$items   = $this->build_items();
		$context = array(
			'items'     => $items,
			'query'     => $items->query(),
			'has_items' => $items->has_items(),
		);

		$loop_id  = (string) $this->get_id();
		$children = $this->get_children();
		$layout   = isset( $children[0] ) ? $children[0] : null;
		$layout   = $layout ? (string) $layout->get_id() : '';
		$window   = $this->slot_window( $items );
		$max      = $window['max_pages'];

		return array(
			array(
				'context_key' => self::CONTEXT_KEY,
				'context'     => array_merge(
					$context,
					array(
						'loop_id'              => $loop_id,
						'layout_content_id'    => $layout ? self::LAYOUT_ID_PREFIX . $layout : '',
						'current_page'         => Query::current_page( $loop_id ),
						'max_pages'            => $max,
						'start_slot'           => $window['start_slot'],
						'slot_budget'          => $window['slot_budget'],
						'pagination_enabled'   => (bool) $this->setting( self::PAGINATION, false ) && $max > 1,
						'pagination_type'      => (string) $this->setting( self::PAGINATION_TYPE, self::TYPE_PREV_NEXT ),
						'pagination_load_type' => (string) $this->setting( self::PAGINATION_LOAD, self::LOAD_PAGE_RELOAD ),
						'empty_state_enabled'  => (bool) $this->setting( self::EMPTY_STATE, false ),
					)
				),
			),
		);
	}

	/**
	 * Resolved setting.
	 *
	 * @param string $key      Key.
	 * @param mixed  $fallback Fallback.
	 * @return mixed
	 */
	private function setting( $key, $fallback ) {
		$value = $this->get_atomic_setting( $key );
		return null === $value ? $fallback : $value;
	}

	/**
	 * Query settings.
	 *
	 * @return array
	 */
	private function query_settings() {
		return Query::settings_of( $this->get_atomic_setting( 'query' ) );
	}

	/**
	 * Selector over the layout's items.
	 *
	 * @return Alternate_Selector|null
	 */
	private function selector() {
		$children = $this->get_children();
		return isset( $children[0] ) ? Alternate_Selector::for_items( $children[0]->get_children() ) : null;
	}

	/**
	 * Runs the query for the current page.
	 *
	 * @return Items
	 */
	private function build_items() {
		$resolved = $this->get_atomic_setting( 'query' );
		if ( ! is_array( $resolved ) ) {
			return Items::posts( new \WP_Query() );
		}
		$settings = Query::settings_of( $resolved );
		$page     = Query::current_page( (string) $this->get_id() );
		$start    = ( $page - 1 ) * Query::per_page( isset( $settings['posts_per_page'] ) ? $settings['posts_per_page'] : null );
		$selector = $this->selector();

		if ( $start > 0 && $selector && $selector->has_static_alternates() ) {
			$offset = Alternate_Selector::items_before_slot( $selector, $start );
			if ( $offset > 0 ) {
				$settings[ Query::OFFSET_KEY ] = $offset;
			}
		} elseif ( $page > 1 ) {
			$settings[ Query::PAGE_KEY ] = $page;
		}

		return Query::items( $settings, $this );
	}

	/**
	 * Which slots this page shows.
	 *
	 * @param Items $items Items.
	 * @return array
	 */
	private function slot_window( Items $items ) {
		$settings = $this->query_settings();
		$per_page = Query::per_page( isset( $settings['posts_per_page'] ) ? $settings['posts_per_page'] : null );
		$start    = ( Query::current_page( (string) $this->get_id() ) - 1 ) * $per_page;
		$selector = $this->selector();

		if ( ! $selector || ! $selector->has_static_alternates() ) {
			return array(
				'start_slot'  => $start,
				'slot_budget' => $items->count(),
				'max_pages'   => $items->max_num_pages(),
			);
		}

		$total = Alternate_Selector::total_slots( $selector, $items->found() );
		if ( null === $items->query() ) {
			return array(
				'start_slot'  => 0,
				'slot_budget' => $total,
				'max_pages'   => 1,
			);
		}
		return array(
			'start_slot'  => $start,
			'slot_budget' => min( $per_page, max( 0, $total - $start ) ),
			'max_pages'   => (int) ceil( $total / $per_page ),
		);
	}
}
