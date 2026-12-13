<?php
/**
 * Builds `tax_query` clauses from filter bar selections.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Loop\Taxonomy;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One selected term filters on that term (a parent also matches its
 * children). With several terms, top level terms without children form one
 * clause with the join's operator, and terms of one family (a parent and its
 * children) form a nested OR clause: with "all terms" a chosen child replaces
 * its parent, with "any term" a chosen parent replaces its children.
 */
class Filter_Query_Builder {

	/**
	 * Non-empty terms of the taxonomy by slug.
	 *
	 * @var array
	 */
	private $by_slug = array();

	/**
	 * Non-empty terms by id.
	 *
	 * @var array
	 */
	private $by_id = array();

	/**
	 * Child terms by parent id.
	 *
	 * @var array
	 */
	private $children = array();

	/**
	 * Adds the clauses of one taxonomy filter.
	 *
	 * @param array  $tax_query Clauses, changed in place.
	 * @param string $taxonomy  Taxonomy.
	 * @param array  $filter    `terms` and `logicalJoin`.
	 */
	public function add( array &$tax_query, $taxonomy, array $filter ) {
		if ( ! empty( $filter['terms'] ) && '' === $filter['terms'][0] ) {
			return;
		}

		$this->load_terms( $taxonomy );

		$join  = isset( $filter['logicalJoin'] ) ? $filter['logicalJoin'] : 'AND';
		$terms = isset( $filter['terms'] ) ? (array) $filter['terms'] : array();

		if ( 1 === count( $terms ) ) {
			$single = $this->single_clause( $terms, $taxonomy, $join, true );
			if ( $single ) {
				$tax_query = array_merge( $tax_query, $single );
			}
			return;
		}

		$plain    = array();
		$families = array();
		foreach ( $terms as $slug ) {
			$slug = urldecode( sanitize_title( $slug ) );
			if ( $this->is_top_level( $slug, $taxonomy ) && ! $this->has_children( $slug, $taxonomy ) ) {
				$plain[] = $slug;
			} elseif ( $this->has_children( $slug, $taxonomy ) ) {
				$families[ $slug ][] = $slug;
			} else {
				$parent = $this->parent_slug( $slug, $taxonomy );
				if ( null !== $parent ) {
					$families[ $parent ][] = $slug;
				}
			}
		}

		$single = $this->single_clause( $plain, $taxonomy, $join, false );
		$nested = array();
		if ( 'AND' === $join || 'OR' === $join ) {
			foreach ( $families as $parent => $members ) {
				$nested[] = $this->family_clause( $this->pick_family_terms( $parent, $members, $join ), $taxonomy );
			}
		}

		if ( ! $single && ! $nested ) {
			return;
		}

		$relation  = isset( Loop_Filter::JOINS[ $join ] ) ? Loop_Filter::JOINS[ $join ]['relation'] : 'AND';
		$tax_query = array( array_merge( $tax_query, $single, $nested, array( 'relation' => $relation ) ) );
	}

	/**
	 * Clause of single (or top level, childless) terms.
	 *
	 * @param string[] $terms    Slugs.
	 * @param string   $taxonomy Taxonomy.
	 * @param string   $join     Join type.
	 * @param bool     $single   Whether only one term was chosen.
	 * @return array
	 */
	private function single_clause( array $terms, $taxonomy, $join, $single ) {
		if ( empty( $terms ) || ( $single && empty( $terms[0] ) ) ) {
			return array();
		}

		if ( 1 === count( $terms ) && $this->has_children( $terms[0], $taxonomy ) ) {
			$operator = Loop_Filter::JOINS['OR']['operator'];
		} elseif ( 'DISABLED' !== $join && isset( Loop_Filter::JOINS[ $join ] ) ) {
			$operator = Loop_Filter::JOINS[ $join ]['operator'];
		} else {
			$operator = Loop_Filter::JOINS['AND']['operator'];
		}

		$clause = array(
			'taxonomy' => $taxonomy,
			'field'    => 'slug',
			'terms'    => array(),
			'operator' => $operator,
		);
		foreach ( $terms as $term ) {
			$clause['terms'][] = urldecode( sanitize_title( (string) $term ) );
		}
		return array( $clause );
	}

	/**
	 * Terms of a family that the clause uses.
	 *
	 * @param string   $parent  Parent slug.
	 * @param string[] $members Chosen slugs of the family.
	 * @param string   $join    `AND` or `OR`.
	 * @return string[]
	 */
	private function pick_family_terms( $parent, array $members, $join ) {
		$has_parent = in_array( $parent, $members, true );
		if ( $has_parent && count( $members ) > 1 ) {
			return 'AND' === $join ? array_values( array_diff( $members, array( $parent ) ) ) : array( $parent );
		}
		return $members;
	}

	/**
	 * Nested OR clause of a family.
	 *
	 * @param string[] $terms    Slugs.
	 * @param string   $taxonomy Taxonomy.
	 * @return array
	 */
	private function family_clause( array $terms, $taxonomy ) {
		$parent_clause = array();
		$clauses       = array();
		foreach ( $terms as $term ) {
			if ( 1 < count( $terms ) && $this->has_children( $term, $taxonomy ) ) {
				$parent_clause = $this->family_clause( array( $term ), $taxonomy );
				continue;
			}
			$clauses[] = array(
				'taxonomy' => $taxonomy,
				'field'    => 'slug',
				'terms'    => array( urldecode( sanitize_title( (string) $term ) ) ),
				'operator' => Loop_Filter::JOINS['OR']['operator'],
			);
		}
		$clause             = array_merge( $parent_clause, $clauses );
		$clause['relation'] = Loop_Filter::JOINS['OR']['relation'];
		return $clause;
	}

	/**
	 * Loads the non-empty terms of a taxonomy.
	 *
	 * @param string $taxonomy Taxonomy.
	 */
	private function load_terms( $taxonomy ) {
		$terms = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => true,
			)
		);
		if ( is_wp_error( $terms ) ) {
			return;
		}
		foreach ( $terms as $term ) {
			$slug = urldecode( $term->slug );
			if ( ! isset( $this->by_slug[ $taxonomy ][ $slug ] ) ) {
				$this->by_slug[ $taxonomy ][ $slug ] = $term;
			}
			$this->by_id[ $taxonomy ][ $term->term_id ] = $slug;
			if ( 0 !== $term->parent ) {
				$this->children[ $term->parent ][ $term->term_id ] = $term;
			}
		}
	}

	/**
	 * Whether a term is listed and has no parent.
	 *
	 * @param string $slug     Slug.
	 * @param string $taxonomy Taxonomy.
	 * @return bool
	 */
	private function is_top_level( $slug, $taxonomy ) {
		return isset( $this->by_slug[ $taxonomy ][ $slug ] ) && 0 === $this->by_slug[ $taxonomy ][ $slug ]->parent;
	}

	/**
	 * Whether a listed term has listed children.
	 *
	 * @param string $slug     Slug.
	 * @param string $taxonomy Taxonomy.
	 * @return bool
	 */
	private function has_children( $slug, $taxonomy ) {
		if ( ! isset( $this->by_slug[ $taxonomy ][ $slug ] ) ) {
			return false;
		}
		return ! empty( $this->children[ $this->by_slug[ $taxonomy ][ $slug ]->term_id ] );
	}

	/**
	 * Slug of a term's parent, or null.
	 *
	 * @param string $slug     Slug.
	 * @param string $taxonomy Taxonomy.
	 * @return string|null
	 */
	private function parent_slug( $slug, $taxonomy ) {
		if ( ! isset( $this->by_slug[ $taxonomy ][ $slug ] ) ) {
			return null;
		}
		$parent = $this->by_slug[ $taxonomy ][ $slug ]->parent;
		return isset( $this->by_id[ $taxonomy ][ $parent ] ) ? $this->by_id[ $taxonomy ][ $parent ] : null;
	}
}
