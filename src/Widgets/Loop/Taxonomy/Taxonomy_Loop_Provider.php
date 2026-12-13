<?php
/**
 * Settings of loops that list terms.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Loop\Taxonomy;

use Elementor\Controls_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Control definitions and query settings of the taxonomy loop skins. Keys
 * are saved as `{skin}_{key}`, e.g. `post_taxonomy_hide_empty`.
 */
class Taxonomy_Loop_Provider {

	const TABS_WRAPPER = 'query_args';
	const INCLUDE_TAB  = 'query_include';
	const EXCLUDE_TAB  = 'query_exclude';

	const QUERY_CONTROL_GROUP_NAME = 'query';
	const POST_TYPE                = 'post_type';
	const FILTER_BY                = 'filter_by';
	const PARENT                   = 'child_of';
	const INCLUDE                  = 'posts_ids';
	const EXCLUDE                  = 'exclude_ids';
	const AVOID_DUPLICATES         = 'avoid_duplicates';
	const OFFSET                   = 'offset';
	const ORDER_BY                 = 'orderby';
	const ORDER                    = 'order';
	const HIDE_EMPTY               = 'hide_empty';
	const HIERARCHICAL             = 'hierarchical';
	const QUERY_DEPTH              = 'child_taxonomy_depth';
	const QUERY_ID                 = 'term_taxonomy_id';

	const POST_CATEGORY_TAXONOMY    = 'category';
	const POST_TAG_TAXONOMY         = 'post_tag';
	const PRODUCT_CATEGORY_TAXONOMY = 'product_cat';
	const PRODUCT_TAG_TAXONOMY      = 'product_tag';

	const MANUAL_SELECTION = 'manual_selection';
	const SHOW_ALL         = 'show_all';

	const POST_TAXONOMY_SKIN    = 'post_taxonomy';
	const PRODUCT_TAXONOMY_SKIN = 'product_taxonomy';

	/**
	 * Skin id, the settings prefix.
	 *
	 * @var string
	 */
	private $skin_id;

	/**
	 * Taxonomy used when none is chosen.
	 *
	 * @var string
	 */
	private $default_source_type;

	/**
	 * Constructor.
	 *
	 * @param string $skin_id             Skin id.
	 * @param string $default_source_type Default taxonomy.
	 */
	public function __construct( $skin_id = self::POST_TAXONOMY_SKIN, $default_source_type = self::POST_CATEGORY_TAXONOMY ) {
		$this->skin_id             = $skin_id;
		$this->default_source_type = $default_source_type;
	}

	/**
	 * Term list settings from the widget settings.
	 *
	 * @param array $settings Widget settings for display.
	 * @return array
	 */
	public function get_query_settings( array $settings ) {
		$get = function ( $key ) use ( $settings ) {
			return isset( $settings[ $key ] ) ? $settings[ $key ] : null;
		};

		$taxonomy     = $get( $this->get_query_property_name( self::POST_TYPE ) );
		$tt_id        = (string) $get( $this->get_property_name( self::QUERY_ID ) );
		$depth        = (int) $get( $this->get_property_name( self::QUERY_DEPTH ) );
		$hierarchical = $get( $this->get_property_name( self::HIERARCHICAL ) );

		$query = array(
			'taxonomy'            => empty( $taxonomy ) ? $this->default_source_type : $taxonomy,
			'show_empty_items'    => 'yes' === $get( $this->get_property_name( self::HIDE_EMPTY ) ) ? 'no' : 'yes',
			'include'             => $get( $this->get_property_name( self::INCLUDE ) ),
			'exclude'             => $get( $this->get_property_name( self::EXCLUDE ) ),
			'term_taxonomy_id'    => strlen( $tt_id ) ? $tt_id : null,
			'child_of'            => $get( $this->get_property_name( self::PARENT ) ),
			'offset'              => $get( $this->get_property_name( self::OFFSET ) ),
			'number'              => $get( 'posts_per_page' ),
			'orderby'             => $get( $this->get_property_name( self::ORDER_BY ) ),
			'order'               => $get( $this->get_property_name( self::ORDER ) ),
			'avoid_reset_parent'  => true,
			'show_child_taxonomy' => 'no',
		);

		if ( $depth && 'yes' === $hierarchical ) {
			$query['hierarchical']         = 'yes';
			$query['child_taxonomy_depth'] = $depth - 1;
			$query['show_child_taxonomy']  = 'yes';
		}

		return $query;
	}

	/**
	 * Condition term.
	 *
	 * @param string $name     Control.
	 * @param string $operator Operator.
	 * @param mixed  $value    Value.
	 * @return array
	 */
	private static function term( $name, $operator, $value ) {
		return array(
			'name'     => $name,
			'operator' => $operator,
			'value'    => $value,
		);
	}

	/**
	 * Conditions on the chosen taxonomy being (or not being) a tag taxonomy.
	 *
	 * @param string $name     Control.
	 * @param string $operator Operator.
	 * @param array  $extra    Extra terms.
	 * @return array
	 */
	private static function tag_terms( $name, $operator, array $extra = array() ) {
		$terms = array();
		foreach ( array( self::POST_TAG_TAXONOMY, self::PRODUCT_TAG_TAXONOMY ) as $tag ) {
			$terms[] = self::term( $name, $operator, $tag );
		}
		return array_merge( $terms, $extra );
	}

	/**
	 * Control arguments of one key, or all of them.
	 *
	 * @param string $key         Key.
	 * @param bool   $is_prefixed Whether conditions use the prefixed names.
	 * @return array
	 */
	public function get_control_args( $key, $is_prefixed ) {
		$tabs_wrapper = $this->get_query_property_name( self::TABS_WRAPPER );
		$include_tab  = $this->get_query_property_name( self::INCLUDE_TAB );
		$exclude_tab  = $this->get_query_property_name( self::EXCLUDE_TAB );

		$post_type_key    = $is_prefixed ? $this->get_query_property_name( self::POST_TYPE ) : self::POST_TYPE;
		$filter_by_key    = $is_prefixed ? $this->get_query_property_name( self::FILTER_BY ) : self::FILTER_BY;
		$hierarchical_key = $is_prefixed ? $this->get_property_name( self::HIERARCHICAL ) : self::HIERARCHICAL;

		$include_exclude = array(
			'relation' => 'or',
			'terms'    => self::tag_terms( $post_type_key, '===', array( self::term( $filter_by_key, '===', self::MANUAL_SELECTION ) ) ),
		);
		$not_tags        = function ( $hierarchy, array $extra = array() ) use ( $post_type_key, $filter_by_key ) {
			$terms = self::tag_terms( $post_type_key, '!==' );
			if ( $hierarchy ) {
				$terms[] = self::term( $filter_by_key, '!==', self::MANUAL_SELECTION );
			}
			return array(
				'relation' => 'and',
				'terms'    => array_merge( $terms, $extra ),
			);
		};

		$args = array(
			self::FILTER_BY        => array(
				'label'      => __( 'Filter By', 'openbuilder' ),
				'type'       => Controls_Manager::SELECT,
				'default'    => self::SHOW_ALL,
				'options'    => array(
					self::SHOW_ALL         => __( 'Show All', 'openbuilder' ),
					self::MANUAL_SELECTION => __( 'Manual Selection', 'openbuilder' ),
				),
				'conditions' => $not_tags( false ),
			),
			self::PARENT           => array(
				'label'        => __( 'Parent', 'openbuilder' ),
				'type'         => Controls_Manager::SELECT,
				'default'      => '',
				'options'      => array( 1, 2, 3, 4 ),
				'conditions'   => array(
					'relation' => 'and',
					'terms'    => self::tag_terms( $post_type_key, '!==', array( self::term( $filter_by_key, '===', self::PARENT ) ) ),
				),
				'tabs_wrapper' => $tabs_wrapper,
				'inner_tab'    => $include_tab,
			),
			self::INCLUDE_TAB      => array(
				'type'         => Controls_Manager::TAB,
				'label'        => __( 'Include', 'openbuilder' ),
				'tabs_wrapper' => $tabs_wrapper,
				'conditions'   => $include_exclude,
			),
			self::EXCLUDE_TAB      => array(
				'type'         => Controls_Manager::TAB,
				'label'        => __( 'Exclude', 'openbuilder' ),
				'tabs_wrapper' => $tabs_wrapper,
				'conditions'   => $include_exclude,
			),
			self::INCLUDE          => array(
				'label'        => __( 'Include By', 'openbuilder' ),
				'type'         => 'query',
				'label_block'  => true,
				'multiple'     => true,
				'autocomplete' => array(
					'object'       => 'tax',
					'autocomplete' => array(),
				),
				'default'      => '',
				'conditions'   => $include_exclude,
				'tabs_wrapper' => $tabs_wrapper,
				'inner_tab'    => $include_tab,
			),
			self::EXCLUDE          => array(
				'label'        => __( 'Search & Select', 'openbuilder' ),
				'type'         => 'query',
				'label_block'  => true,
				'multiple'     => true,
				'autocomplete' => array( 'object' => 'tax' ),
				'default'      => '',
				'conditions'   => $include_exclude,
				'tabs_wrapper' => $tabs_wrapper,
				'inner_tab'    => $exclude_tab,
			),
			self::ORDER_BY         => array(
				'label'        => __( 'Order By', 'openbuilder' ),
				'type'         => Controls_Manager::SELECT,
				'default'      => 'name',
				'options'      => array(
					'name'    => __( 'Name', 'openbuilder' ),
					'term_id' => __( 'ID', 'openbuilder' ),
				),
				'separator'    => 'before',
				'tabs_wrapper' => $tabs_wrapper,
				'inner_tab'    => $include_tab,
				'condition'    => array(),
			),
			self::ORDER            => array(
				'label'        => __( 'Order', 'openbuilder' ),
				'type'         => Controls_Manager::SELECT,
				'default'      => 'DESC',
				'options'      => array(
					'ASC'  => __( 'ASC', 'openbuilder' ),
					'DESC' => __( 'DESC', 'openbuilder' ),
				),
				'tabs_wrapper' => $tabs_wrapper,
				'inner_tab'    => $include_tab,
				'condition'    => array(),
			),
			self::AVOID_DUPLICATES => array(
				'label'        => __( 'Avoid Duplicates', 'openbuilder' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'no',
				'description'  => __( 'Leaves out terms other taxonomy loops above already showed (front end only).', 'openbuilder' ),
				'tabs_wrapper' => $tabs_wrapper,
				'inner_tab'    => $exclude_tab,
			),
			self::HIDE_EMPTY       => array(
				'label'        => __( 'Hide Empty', 'openbuilder' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'no',
				'separator'    => 'before',
				'condition'    => array(),
				'tabs_wrapper' => $tabs_wrapper,
				'inner_tab'    => $include_tab,
			),
			self::OFFSET           => array(
				'label'        => __( 'Skip Terms', 'openbuilder' ),
				'type'         => Controls_Manager::NUMBER,
				'default'      => 0,
				'description'  => __( 'Number of terms to skip at the start.', 'openbuilder' ),
				'tabs_wrapper' => $tabs_wrapper,
				'inner_tab'    => $exclude_tab,
			),
			self::HIERARCHICAL     => array(
				'label'        => __( 'Limit Depth', 'openbuilder' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'no',
				'conditions'   => $not_tags( true ),
				'tabs_wrapper' => $tabs_wrapper,
				'inner_tab'    => $include_tab,
			),
			self::QUERY_DEPTH      => array(
				'label'        => __( 'Depth', 'openbuilder' ),
				'type'         => Controls_Manager::SELECT,
				'default'      => '0',
				'options'      => array(
					'0' => __( 'All', 'openbuilder' ),
					'1' => '1',
					'2' => '2',
					'3' => '3',
					'4' => '4',
					'5' => '5',
					'6' => '6',
				),
				'conditions'   => $not_tags( true, array( self::term( $hierarchical_key, '===', 'yes' ) ) ),
				'tabs_wrapper' => $tabs_wrapper,
				'inner_tab'    => $include_tab,
			),
			self::QUERY_ID         => array(
				'label'        => __( 'Query ID', 'openbuilder' ),
				'type'         => Controls_Manager::TEXT,
				'default'      => '',
				'ai'           => array( 'active' => false ),
				'description'  => __( 'A unique id that code can use to change the term list.', 'openbuilder' ),
				'separator'    => 'before',
				'dynamic'      => array( 'active' => true ),
				'tabs_wrapper' => $tabs_wrapper,
				'inner_tab'    => $include_tab,
			),
		);

		return isset( $args[ $key ] ) ? $args[ $key ] : $args;
	}

	/**
	 * Prefixed setting name.
	 *
	 * @param string $key Key.
	 * @return string
	 */
	public function get_property_name( $key ) {
		return $this->skin_id . '_' . $key;
	}

	/**
	 * Prefixed name of a query group setting.
	 *
	 * @param string $key Key.
	 * @return string
	 */
	public function get_query_property_name( $key ) {
		return $this->get_property_name( 'query_' . $key );
	}

	/**
	 * Loop source types that list terms.
	 *
	 * @return string[]
	 */
	public static function get_loop_taxonomy_types() {
		return array( self::POST_TAXONOMY_SKIN, self::PRODUCT_TAXONOMY_SKIN );
	}

	/**
	 * Whether a loop source type lists terms.
	 *
	 * @param string $source_type Source type.
	 * @return bool
	 */
	public static function is_source_type_taxonomy( $source_type ) {
		return in_array( $source_type, self::get_loop_taxonomy_types(), true );
	}

	/**
	 * Default taxonomy of a taxonomy loop type.
	 *
	 * @param string $type   Loop type.
	 * @param string $prefix Prefix.
	 * @return string
	 */
	public static function get_default_source_type( $type, $prefix = '' ) {
		$map = array(
			self::PRODUCT_TAXONOMY_SKIN => self::PRODUCT_CATEGORY_TAXONOMY,
			self::POST_TAXONOMY_SKIN    => self::POST_CATEGORY_TAXONOMY,
		);
		return isset( $map[ $type ] ) ? $prefix . $map[ $type ] : '';
	}

	/**
	 * Post types whose taxonomies a loop type can list.
	 *
	 * @param string $type Loop type or post type.
	 * @return string[]
	 */
	public static function get_supported_cpts( $type ) {
		$custom = array_filter(
			get_post_types(
				array(
					'public'   => true,
					'_builtin' => false,
				)
			),
			function ( $post_type ) {
				return ! in_array( $post_type, array( 'product', 'e-landing-page', 'elementor_library' ), true );
			}
		);
		$posts  = array_merge( array( 'post' ), $custom );
		$map    = array(
			self::PRODUCT_TAXONOMY_SKIN => array( 'product' ),
			'product'                   => array( 'product' ),
			self::POST_TAXONOMY_SKIN    => $posts,
			'post'                      => $posts,
		);
		return isset( $map[ $type ] ) ? $map[ $type ] : array();
	}

	/**
	 * Whether a taxonomy loop is printing.
	 *
	 * @return bool
	 */
	public static function is_loop_taxonomy() {
		global $wp_query;
		return ! empty( $wp_query->is_loop_taxonomy );
	}
}
