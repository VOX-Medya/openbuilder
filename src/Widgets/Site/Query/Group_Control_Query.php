<?php
/**
 * Query group control: which posts a listing widget shows.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Site\Query;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Base;
use OpenBuilder\Compat\ProHooks;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Source, include/exclude rules, date range, order and query id. Saved keys
 * are `{name}_post_type`, `{name}_include_term_ids` and so on.
 */
class Group_Control_Query extends Group_Control_Base {

	/**
	 * Fields of the last initialised group.
	 *
	 * @var array
	 */
	protected static $fields;

	/**
	 * Field names by preset.
	 *
	 * @var array
	 */
	protected static $presets = array();

	/**
	 * {@inheritdoc}
	 */
	public static function get_type() {
		return 'query-group';
	}

	/**
	 * {@inheritdoc}
	 */
	protected function init_args( $args ) {
		parent::init_args( $args );
		$args           = $this->get_args();
		static::$fields = $this->build_fields( $args['name'] );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function init_fields() {
		$args = $this->get_args();
		return $this->build_fields( $args['name'] );
	}

	/**
	 * Fields for a group name.
	 *
	 * @param string $name Group name.
	 * @return array
	 */
	protected function build_fields( $name ) {
		static::define_presets();
		return $this->query_fields( $name );
	}

	/**
	 * Condition that hides a field for manual selection and the current query.
	 *
	 * @param array $extra Extra conditions.
	 * @return array
	 */
	protected static function not_manual( $extra = array() ) {
		return $extra + array( 'post_type!' => array( 'by_id', 'current_query' ) );
	}

	/**
	 * The field definitions.
	 *
	 * @param string $name Group name.
	 * @return array
	 */
	protected function query_fields( $name ) {
		$tabs    = $name . '_query_args';
		$include = $name . '_query_include';
		$exclude = $name . '_query_exclude';
		$prefix  = $name . '_';
		$in_tab  = function ( $tab, $field ) use ( $tabs ) {
			return $field + array(
				'tabs_wrapper' => $tabs,
				'inner_tab'    => $tab,
			);
		};
		$lookup  = function ( $label, $object, $condition, $extra = array() ) {
			return array_merge(
				array(
					'label'        => $label,
					'type'         => Query_Control::TYPE,
					'options'      => array(),
					'label_block'  => true,
					'multiple'     => true,
					'autocomplete' => array( 'object' => $object ),
					'condition'    => $condition,
				),
				$extra
			);
		};

		$fields = array();

		$fields['post_type'] = array(
			'label'   => __( 'Source', 'openbuilder' ),
			'type'    => Controls_Manager::SELECT,
			'options' => array(
				'by_id'         => __( 'Manual Selection', 'openbuilder' ),
				'current_query' => __( 'Current Query', 'openbuilder' ),
			),
		);

		$fields['query_args'] = array( 'type' => Controls_Manager::TABS );

		$fields['query_include'] = array(
			'type'         => Controls_Manager::TAB,
			'label'        => __( 'Include', 'openbuilder' ),
			'tabs_wrapper' => $tabs,
			'condition'    => array( 'post_type!' => array( 'current_query', 'by_id' ) ),
		);

		$fields['posts_ids'] = $in_tab( $include, $lookup( __( 'Search & Select', 'openbuilder' ), 'post', array( 'post_type' => 'by_id' ), array( 'export' => false ) ) );

		$fields['include'] = $in_tab(
			$include,
			array(
				'label'       => __( 'Include By', 'openbuilder' ),
				'type'        => Controls_Manager::SELECT2,
				'multiple'    => true,
				'options'     => array(
					'terms'   => __( 'Term', 'openbuilder' ),
					'authors' => __( 'Author', 'openbuilder' ),
				),
				'condition'   => self::not_manual(),
				'label_block' => true,
			)
		);

		$fields['include_term_ids'] = $in_tab(
			$include,
			$lookup(
				__( 'Term', 'openbuilder' ),
				'cpt_tax',
				self::not_manual( array( 'include' => 'terms' ) ),
				array(
					'description'  => __( 'Terms are the items of a taxonomy, such as categories, tags and formats.', 'openbuilder' ),
					'autocomplete' => array(
						'object'  => 'cpt_tax',
						'display' => 'detailed',
					),
					'group_prefix' => $prefix,
				)
			)
		);

		$fields['include_authors'] = $in_tab(
			$include,
			$lookup(
				__( 'Author', 'openbuilder' ),
				'author',
				self::not_manual( array( 'include' => 'authors' ) ),
				array(
					'default' => array(),
					'export'  => false,
				)
			)
		);

		$fields['query_exclude'] = array(
			'type'         => Controls_Manager::TAB,
			'label'        => __( 'Exclude', 'openbuilder' ),
			'tabs_wrapper' => $tabs,
			'condition'    => self::not_manual(),
		);

		$fields['exclude'] = $in_tab(
			$exclude,
			array(
				'label'       => __( 'Exclude By', 'openbuilder' ),
				'type'        => Controls_Manager::SELECT2,
				'multiple'    => true,
				'options'     => array(
					'current_post'     => __( 'Current Post', 'openbuilder' ),
					'manual_selection' => __( 'Manual Selection', 'openbuilder' ),
					'terms'            => __( 'Term', 'openbuilder' ),
					'authors'          => __( 'Author', 'openbuilder' ),
				),
				'condition'   => self::not_manual(),
				'label_block' => true,
			)
		);

		$fields['exclude_ids'] = $in_tab( $exclude, $lookup( __( 'Search & Select', 'openbuilder' ), 'post', self::not_manual( array( 'exclude' => 'manual_selection' ) ), array( 'export' => false ) ) );

		$fields['exclude_term_ids'] = $in_tab(
			$exclude,
			$lookup(
				__( 'Term', 'openbuilder' ),
				'cpt_tax',
				self::not_manual( array( 'exclude' => 'terms' ) ),
				array(
					'autocomplete' => array(
						'object'  => 'cpt_tax',
						'display' => 'detailed',
					),
					'group_prefix' => $prefix,
					'export'       => false,
				)
			)
		);

		$fields['exclude_authors'] = $in_tab(
			$exclude,
			$lookup(
				__( 'Author', 'openbuilder' ),
				'author',
				self::not_manual( array( 'exclude' => 'authors' ) ),
				array(
					'autocomplete' => array(
						'object'  => 'author',
						'display' => 'detailed',
					),
					'export'       => false,
				)
			)
		);

		$fields['avoid_duplicates'] = $in_tab(
			$exclude,
			array(
				'label'       => __( 'Avoid Duplicates', 'openbuilder' ),
				'type'        => Controls_Manager::SWITCHER,
				'default'     => '',
				'description' => __( 'Skips posts that another listing on the page already shows. Front end only.', 'openbuilder' ),
				'condition'   => self::not_manual(),
			)
		);

		$fields['offset'] = $in_tab(
			$exclude,
			array(
				'label'       => __( 'Offset', 'openbuilder' ),
				'type'        => Controls_Manager::NUMBER,
				'default'     => 0,
				'condition'   => self::not_manual(),
				'description' => __( 'Number of posts to skip, e.g. 2 starts at the third post.', 'openbuilder' ),
			)
		);

		$fields['select_date'] = array(
			'label'     => __( 'Date', 'openbuilder' ),
			'type'      => Controls_Manager::SELECT,
			'post_type' => '',
			'options'   => array(
				'anytime' => __( 'All', 'openbuilder' ),
				'today'   => __( 'Past Day', 'openbuilder' ),
				'week'    => __( 'Past Week', 'openbuilder' ),
				'month'   => __( 'Past Month', 'openbuilder' ),
				'quarter' => __( 'Past Quarter', 'openbuilder' ),
				'year'    => __( 'Past Year', 'openbuilder' ),
				'exact'   => __( 'Custom', 'openbuilder' ),
			),
			'default'   => 'anytime',
			'multiple'  => false,
			'condition' => self::not_manual(),
			'separator' => 'before',
		);

		foreach ( array(
			'date_before' => array( __( 'Before', 'openbuilder' ), __( 'Shows posts published up to this date, inclusive.', 'openbuilder' ) ),
			'date_after'  => array( __( 'After', 'openbuilder' ), __( 'Shows posts published since this date, inclusive.', 'openbuilder' ) ),
		) as $key => $texts ) {
			$fields[ $key ] = array(
				'label'       => $texts[0],
				'type'        => Controls_Manager::DATE_TIME,
				'post_type'   => '',
				'label_block' => false,
				'multiple'    => false,
				'placeholder' => __( 'Choose', 'openbuilder' ),
				'condition'   => self::not_manual( array( 'select_date' => 'exact' ) ),
				'description' => $texts[1],
			);
		}

		$fields['orderby'] = array(
			'label'     => __( 'Order By', 'openbuilder' ),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'post_date',
			'options'   => array(
				'post_date'     => __( 'Date', 'openbuilder' ),
				'post_title'    => __( 'Title', 'openbuilder' ),
				'menu_order'    => __( 'Menu Order', 'openbuilder' ),
				'modified'      => __( 'Last Modified', 'openbuilder' ),
				'comment_count' => __( 'Comment Count', 'openbuilder' ),
				'rand'          => __( 'Random', 'openbuilder' ),
			),
			'condition' => array( 'post_type!' => 'current_query' ),
		);

		$fields['order'] = array(
			'label'     => __( 'Order', 'openbuilder' ),
			'type'      => Controls_Manager::SELECT,
			'default'   => 'desc',
			'options'   => array(
				'asc'  => __( 'ASC', 'openbuilder' ),
				'desc' => __( 'DESC', 'openbuilder' ),
			),
			'condition' => array( 'post_type!' => 'current_query' ),
		);

		$fields['posts_per_page'] = array(
			'label'     => __( 'Posts Per Page', 'openbuilder' ),
			'type'      => Controls_Manager::NUMBER,
			'default'   => 3,
			'condition' => array( 'post_type!' => 'current_query' ),
		);

		$fields['ignore_sticky_posts'] = array(
			'label'       => __( 'Ignore Sticky Posts', 'openbuilder' ),
			'type'        => Controls_Manager::SWITCHER,
			'default'     => 'yes',
			'condition'   => array( 'post_type' => 'post' ),
			'description' => __( 'Sticky posts are only ordered first on the front end.', 'openbuilder' ),
		);

		$fields['query_id'] = array(
			'label'       => __( 'Query ID', 'openbuilder' ),
			'type'        => Controls_Manager::TEXT,
			'default'     => '',
			'ai'          => array( 'active' => false ),
			'description' => __( 'A unique id lets code change this query through the elementor/query/{id} action.', 'openbuilder' ),
			'separator'   => 'before',
			'dynamic'     => array( 'active' => true ),
		);

		return $fields;
	}

	/**
	 * Field names by preset.
	 */
	protected static function define_presets() {
		$tabs = array( 'query_args', 'query_include', 'query_exclude' );

		static::$presets                     = array(
			'include'    => array_merge( $tabs, array( 'include', 'include_ids', 'include_term_ids', 'include_authors' ) ),
			'exclude'    => array_merge( $tabs, array( 'exclude', 'exclude_ids', 'exclude_term_ids', 'exclude_authors' ) ),
			'date'       => array( 'select_date', 'date_before', 'date_after' ),
			'pagination' => array( 'posts_per_page', 'ignore_sticky_posts' ),
			'order'      => array( 'orderby', 'order' ),
			'query_id'   => array( 'query_id' ),
		);
		static::$presets['advanced_exclude'] = array_merge( static::$presets['exclude'], array( 'avoid_duplicates', 'offset' ) );
	}

	/**
	 * Keeps only the fields of the requested presets ("full" keeps all).
	 *
	 * @param array $presets Preset names.
	 * @param array $fields  Fields.
	 * @return array
	 */
	private function apply_presets( $presets, $fields ) {
		if ( in_array( 'full', $presets, true ) ) {
			return $fields;
		}
		$drop = array();
		foreach ( static::$presets as $names ) {
			$drop = array_merge( $drop, $names );
		}
		foreach ( $presets as $preset ) {
			if ( isset( static::$presets[ $preset ] ) ) {
				$drop = array_diff( $drop, static::$presets[ $preset ] );
			}
		}
		return array_diff_key( $fields, array_flip( $drop ) );
	}

	/**
	 * Public post types, name => label.
	 *
	 * @param array $args Extra get_post_types() arguments.
	 * @return array
	 */
	public static function public_post_types( $args = array() ) {
		$query = array( 'show_in_nav_menus' => true );
		if ( ! empty( $args['post_type'] ) ) {
			$query['name'] = $args['post_type'];
			unset( $args['post_type'] );
		}
		$types = array();
		foreach ( get_post_types( wp_parse_args( $query, $args ), 'objects' ) as $name => $object ) {
			$types[ $name ] = $object->label;
		}
		/** Filters this list of post types while the pro-hooks module is active. */
		return ProHooks::filter( 'elementor_pro/utils/get_public_post_types', $types );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function prepare_fields( $fields ) {
		$args = $this->get_args();

		if ( ! empty( $args['presets'] ) ) {
			$fields = $this->apply_presets( $args['presets'], $fields );
		}

		$type_args = empty( $args['post_type'] ) ? array() : array( 'post_type' => $args['post_type'] );
		$types     = self::public_post_types( $type_args );

		$fields['post_type']['options']     = array_merge( $types, $fields['post_type']['options'] );
		$fields['post_type']['default']     = key( $types );
		$fields['posts_ids']['object_type'] = array_keys( $types );

		return Group_Control_Base::prepare_fields( $fields );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function get_child_default_args() {
		$args            = parent::get_child_default_args();
		$args['presets'] = array( 'full' );
		return $args;
	}

	/**
	 * {@inheritdoc}
	 */
	protected function get_default_options() {
		return array( 'popover' => false );
	}
}
