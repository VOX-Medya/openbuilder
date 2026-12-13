<?php
/**
 * Query group control of taxonomy loops.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Loop\Taxonomy;

use Elementor\Controls_Manager;
use OpenBuilder\Widgets\Site\Query\Group_Control_Query;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The query group with a "Filter By" choice before the include/exclude tabs.
 */
class Group_Control_Taxonomy extends Group_Control_Query {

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
		return 'taxonomy-query';
	}

	/**
	 * {@inheritdoc}
	 */
	protected function build_fields( $name ) {
		$fields = parent::build_fields( $name );
		$out    = array();

		foreach ( $fields as $key => $field ) {
			if ( 'query_args' === $key ) {
				$out['filter_by'] = array(
					'label'        => __( 'Filter By', 'openbuilder' ),
					'type'         => Controls_Manager::SELECT,
					'default'      => 'show_all',
					'options'      => array(
						'show_all'         => __( 'Show All', 'openbuilder' ),
						'manual_selection' => __( 'Manual Selection', 'openbuilder' ),
					),
					// Saved pages' editors expect these doubled separators.
					'tabs_wrapper' => $name . '__query_args',
					'inner_tab'    => $name . '__query_include',
				);
			}
			$out[ $key ] = $field;
		}

		return $out;
	}
}
