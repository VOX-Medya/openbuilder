<?php
/**
 * Opt-in Query section controls for the post skin.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Loop;

use Elementor\Controls_Manager;
use OpenBuilder\Widgets\Site\Query\Query_Control;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Keeps new source settings separate from compatible Pro query settings. */
class Source_Controls {

	/**
	 * Register controls without changing existing query settings.
	 *
	 * @param Loop_Base $widget Loop widget.
	 */
	public static function register( $widget ) {
		$options = array(
			''                   => __( 'Default', 'openbuilder' ),
			'manual'             => __( 'Manual selection (in order)', 'openbuilder' ),
			'related'            => __( 'Related by shared terms', 'openbuilder' ),
			'children'           => __( 'Children of a post', 'openbuilder' ),
			'current_user_posts' => __( 'Current user posts', 'openbuilder' ),
		);
		if ( function_exists( 'get_field' ) ) {
			$options['acf_relationship'] = __( 'ACF relationship / post object', 'openbuilder' );
		}
		$widget->add_control(
			'ob_source',
			array(
				'label'     => __( 'OpenBuilder Source', 'openbuilder' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => '',
				'options'   => $options,
				'condition' => array( '_skin' => 'post' ),
			)
		);
		$widget->add_control(
			'ob_manual_ids',
			array(
				'label'        => __( 'Posts (selection order)', 'openbuilder' ),
				'type'         => Query_Control::TYPE,
				'multiple'     => true,
				'label_block'  => true,
				'options'      => array(),
				'autocomplete' => array( 'object' => 'post' ),
				'condition'    => array(
					'_skin'     => 'post',
					'ob_source' => 'manual',
				),
			)
		);
		$taxonomies = array();
		foreach ( get_taxonomies( array( 'public' => true ), 'objects' ) as $taxonomy ) {
			$taxonomies[ $taxonomy->name ] = $taxonomy->label;
		}
		$widget->add_control(
			'ob_related_taxonomy',
			array(
				'label'     => __( 'Shared taxonomy', 'openbuilder' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'category',
				'options'   => $taxonomies,
				'condition' => array(
					'_skin'     => 'post',
					'ob_source' => 'related',
				),
			)
		);
		if ( function_exists( 'get_field' ) ) {
			$widget->add_control(
				'ob_acf_field',
				array(
					'label'     => __( 'ACF field name', 'openbuilder' ),
					'type'      => Controls_Manager::TEXT,
					'condition' => array(
						'_skin'     => 'post',
						'ob_source' => 'acf_relationship',
					),
				)
			);
		}
		$widget->add_control(
			'ob_parent_id',
			array(
				'label'       => __( 'Parent post ID', 'openbuilder' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 0,
				'default'     => 0,
				'description' => __( 'Leave zero to use the current post.', 'openbuilder' ),
				'condition'   => array(
					'_skin'     => 'post',
					'ob_source' => 'children',
				),
			)
		);
	}
}
