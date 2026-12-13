<?php
/**
 * Term lists of taxonomy loops and the taxonomy filter.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Loop\Taxonomy;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Fetches terms with the options both term widgets offer (empty terms,
 * children, depth) and flattens hierarchies in display order.
 */
trait Term_Lister {

	/**
	 * Taxonomy choices of post types, as name => label.
	 *
	 * @param string[] $post_types Post types.
	 * @param string   $prefix     Key prefix.
	 * @return array
	 */
	protected function get_taxonomy_options( array $post_types, $prefix = '' ) {
		$skip    = array(
			'post'    => array( 'post_format' ),
			'product' => array( 'product_type', 'product_visibility', 'product_shipping_class', 'pa_color', 'pa_size' ),
		);
		$options = array();
		foreach ( $post_types as $post_type ) {
			$excluded = isset( $skip[ $post_type ] ) ? $skip[ $post_type ] : array();
			foreach ( get_object_taxonomies( $post_type, 'objects' ) as $taxonomy ) {
				if ( in_array( $taxonomy->name, $excluded, true ) ) {
					continue;
				}
				$options[ $prefix . $taxonomy->name ] = $taxonomy->label;
			}
		}
		return $options;
	}

	/**
	 * Whether child terms are left out.
	 *
	 * @param array $settings Term settings.
	 * @return bool
	 */
	public function should_exclude_child_taxonomies( array $settings ) {
		return ! isset( $settings['show_child_taxonomy'] ) || 'yes' !== $settings['show_child_taxonomy'];
	}

	/**
	 * Whether terms without posts are left out.
	 *
	 * @param array $settings Term settings.
	 * @return bool
	 */
	public function should_hide_empty_items( array $settings ) {
		return ! isset( $settings['show_empty_items'] ) || 'yes' !== $settings['show_empty_items'];
	}

	/**
	 * Terms for the settings.
	 *
	 * @param array $settings         Term settings.
	 * @param array $display_settings Settings passed on to get_terms().
	 * @param array $object_ids       Only terms of these posts, when not null.
	 * @return \WP_Term[]
	 */
	public function get_filtered_taxonomies( $settings, $display_settings, $object_ids = null ) {
		$args = array(
			'taxonomy'   => $settings['taxonomy'],
			'hide_empty' => $this->should_hide_empty_items( $settings ),
		);

		if ( $this->should_exclude_child_taxonomies( $settings ) && empty( $settings['avoid_reset_parent'] ) ) {
			$args['parent'] = 0;
		}

		if ( null !== $object_ids ) {
			$args['object_ids'] = $object_ids;
		}

		foreach ( array( 'include', 'exclude', 'term_taxonomy_id', 'child_taxonomy_depth', 'hierarchical', 'child_of', 'offset', 'orderby', 'order', 'number' ) as $key ) {
			if ( isset( $display_settings[ $key ] ) ) {
				$args[ $key ] = $display_settings[ $key ];
			}
		}

		/**
		 * Filters the term query of taxonomy loops and filters (hook name kept for existing sites).
		 *
		 * @param array $args             get_terms() arguments.
		 * @param array $settings         Term settings.
		 * @param array $display_settings Display settings.
		 */
		$args  = apply_filters( 'elementor/loop_taxonomy/args', $args, $settings, $display_settings );
		$terms = get_terms( $args );

		if ( is_wp_error( $terms ) ) {
			return array();
		}

		if ( isset( $settings['show_child_taxonomy'], $display_settings['child_taxonomy_depth'] ) && 'yes' === $settings['show_child_taxonomy'] ) {
			$flat = array();
			$this->flatten_terms( $flat, $this->group_terms_by_depth( $terms, $display_settings['child_taxonomy_depth'] ) );
			$terms = $flat ? $flat : $terms;
		}

		return $terms;
	}

	/**
	 * Groups terms by parent, leaving out terms deeper than a depth.
	 *
	 * @param \WP_Term[] $terms Terms.
	 * @param int        $depth Deepest level kept (0 = top level only).
	 * @return array Parent id => terms.
	 */
	public function group_terms_by_depth( $terms, $depth ) {
		$grouped = array();
		foreach ( $terms as $term ) {
			if ( 0 === $term->parent || $this->term_depth( $terms, $term, 0 ) <= $depth ) {
				$grouped[ $term->parent ][] = $term;
			}
		}
		return $grouped;
	}

	/**
	 * Depth of a child term among the listed terms.
	 *
	 * @param \WP_Term[] $terms Terms.
	 * @param \WP_Term   $child Term.
	 * @param int        $depth Depth so far.
	 * @return int|null
	 */
	private function term_depth( $terms, $child, $depth ) {
		++$depth;
		foreach ( $terms as $term ) {
			if ( $term->term_id !== $child->parent ) {
				continue;
			}
			return 0 === $term->parent ? $depth : $this->term_depth( $terms, $term, $depth );
		}
		return null;
	}

	/**
	 * Flattens grouped terms: each parent followed by its children.
	 *
	 * @param array $flat    Output.
	 * @param array $grouped Parent id => terms.
	 * @param int   $parent  Parent id.
	 */
	public function flatten_terms( &$flat, $grouped, $parent = 0 ) {
		if ( empty( $grouped[ $parent ] ) ) {
			return;
		}
		foreach ( $grouped[ $parent ] as $term ) {
			$flat[] = $term;
			$this->flatten_terms( $flat, $grouped, $term->term_id );
		}
	}
}
