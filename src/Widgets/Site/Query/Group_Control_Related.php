<?php
/**
 * Query group control with a "Related" source.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Site\Query;

use Elementor\Controls_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds posts related to the viewed one (sharing terms or the author) and a
 * fallback when none are found.
 */
class Group_Control_Related extends Group_Control_Query {

	/**
	 * Fields of the last initialised group.
	 *
	 * @var array
	 */
	protected static $fields;

	/**
	 * {@inheritdoc}
	 */
	public static function get_type() {
		return 'related-query';
	}

	/**
	 * {@inheritdoc}
	 */
	protected function build_fields( $name ) {
		$fields  = parent::build_fields( $name );
		$related = 'related';

		$fields['post_type']['options'][ $related ] = __( 'Related', 'openbuilder' );

		foreach ( array( 'include_term_ids', 'include_authors', 'exclude_authors', 'avoid_duplicates', 'offset' ) as $key ) {
			$fields[ $key ]['condition']['post_type!'][] = $related;
		}

		$taxonomies = array(
			'label'        => __( 'Term', 'openbuilder' ),
			'type'         => Controls_Manager::SELECT2,
			'options'      => $this->related_taxonomy_choices(),
			'label_block'  => true,
			'multiple'     => true,
			'condition'    => array(
				'include'   => 'terms',
				'post_type' => array( $related ),
			),
			'tabs_wrapper' => $name . '_query_args',
			'inner_tab'    => $name . '_query_include',
		);

		$fallback = array(
			'label'       => __( 'Fallback', 'openbuilder' ),
			'type'        => Controls_Manager::SELECT,
			'options'     => array(
				'fallback_none'   => __( 'None', 'openbuilder' ),
				'fallback_by_id'  => __( 'Manual Selection', 'openbuilder' ),
				'fallback_recent' => __( 'Recent Posts', 'openbuilder' ),
			),
			'default'     => 'fallback_none',
			'description' => __( 'Shown when nothing related is found. Manually selected posts appear in random order.', 'openbuilder' ),
			'condition'   => array( 'post_type' => $related ),
			'separator'   => 'before',
		);

		$fallback_ids = array(
			'label'        => __( 'Search & Select', 'openbuilder' ),
			'type'         => Query_Control::TYPE,
			'options'      => array(),
			'label_block'  => true,
			'multiple'     => true,
			'autocomplete' => array( 'object' => 'post' ),
			'condition'    => array(
				'post_type'        => $related,
				'related_fallback' => 'fallback_by_id',
			),
			'export'       => false,
		);

		$fields = self::insert_after( $fields, 'include_term_ids', array( 'related_taxonomies' => $taxonomies ) );
		$fields = self::insert_after( $fields, 'offset', array( 'related_fallback' => $fallback ) );
		return self::insert_after( $fields, 'related_fallback', array( 'fallback_ids' => $fallback_ids ) );
	}

	/**
	 * Inserts entries after a key.
	 *
	 * @param array  $items  Items.
	 * @param string $after  Key to insert after.
	 * @param array  $insert Entries.
	 * @return array
	 */
	private static function insert_after( array $items, $after, array $insert ) {
		$position = array_search( $after, array_keys( $items ), true );
		if ( false === $position ) {
			return $items + $insert;
		}
		return array_slice( $items, 0, $position + 1, true ) + $insert + array_slice( $items, $position + 1, null, true );
	}

	/**
	 * Taxonomies of the public post types.
	 *
	 * @return array
	 */
	private function related_taxonomy_choices() {
		$choices = array();
		foreach ( array_keys( self::public_post_types() ) as $type ) {
			foreach ( get_object_taxonomies( $type, 'objects' ) as $key => $taxonomy ) {
				if ( isset( $choices[ $key ] ) ) {
					continue;
				}
				$choices[ $key ] = in_array( $taxonomy->label, $choices, true ) ? $taxonomy->label . ' (' . $taxonomy->name . ')' : $taxonomy->label;
			}
		}
		return $choices;
	}

	/**
	 * {@inheritdoc}
	 */
	protected static function define_presets() {
		parent::define_presets();
		static::$presets['related'] = array( 'related_fallback', 'fallback_ids' );
	}
}
