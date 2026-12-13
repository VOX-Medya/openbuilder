<?php
/**
 * Makes display conditions portable between sites.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\ThemeBuilder\Kit;

use OpenBuilder\ThemeBuilder\Conditions\ConditionsManager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Turns condition strings into kit entries and back.
 *
 * A condition that points at one object (`include/singular/page/20`) carries a
 * numeric ID that means nothing on another site. On export the entry also keeps
 * the kind, type and slug of the object (`ref`). On import the ID is looked up
 * in what the same import created, then by slug; what cannot be found is
 * reported, never guessed.
 */
class Condition_Refs {

	/**
	 * Conditions manager.
	 *
	 * @var ConditionsManager
	 */
	private $manager;

	/**
	 * Constructor.
	 *
	 * @param ConditionsManager $manager Conditions manager.
	 */
	public function __construct( ConditionsManager $manager ) {
		$this->manager = $manager;
	}

	/**
	 * Kit entry for a condition string.
	 *
	 * @param string $condition Condition string, for example `include/singular/page/20`.
	 * @return array{type:string,name:string,sub_name:string,sub_id:string,ref?:array}
	 */
	public function describe( $condition ) {
		$entry = $this->manager->parse_condition( $condition );
		if ( '' === $entry['sub_id'] ) {
			return $entry;
		}

		$ref = $this->build_ref( $entry );
		if ( $ref ) {
			$entry['ref'] = $ref;
		}
		return $entry;
	}

	/**
	 * Entries for every condition string of a template.
	 *
	 * @param string[] $conditions Condition strings.
	 * @return array[]
	 */
	public function describe_all( array $conditions ) {
		$entries = array();
		foreach ( $conditions as $condition ) {
			if ( is_string( $condition ) && '' !== $condition ) {
				$entries[] = $this->describe( $condition );
			}
		}
		return $entries;
	}

	/**
	 * Pro shaped summary: the first plain "include" condition, as parts.
	 *
	 * A site that runs the premium add-on reads only this one.
	 *
	 * @param array[] $entries Kit entries.
	 * @return array[]
	 */
	public function pro_summary( array $entries ) {
		foreach ( $entries as $entry ) {
			if ( 'include' === $entry['type'] && '' === $entry['sub_id'] ) {
				return array(
					array(
						'type'     => $entry['type'],
						'name'     => $entry['name'],
						'sub_name' => $entry['sub_name'],
						'sub_id'   => $entry['sub_id'],
					),
				);
			}
		}
		return array();
	}

	/**
	 * Condition strings from kit entries (full list, or the premium summary).
	 *
	 * @param array $settings Manifest entry of a template.
	 * @return array[] Entries.
	 */
	public function entries_from_manifest( array $settings ) {
		$raw = array();
		if ( isset( $settings['ob_conditions'] ) && is_array( $settings['ob_conditions'] ) ) {
			$raw = $settings['ob_conditions'];
		} elseif ( isset( $settings['conditions'] ) && is_array( $settings['conditions'] ) ) {
			$raw = $settings['conditions'];
		}

		$entries = array();
		foreach ( $raw as $item ) {
			$entry = $this->normalize_entry( $item );
			if ( $entry ) {
				$entries[] = $entry;
			}
		}
		return $entries;
	}

	/**
	 * Resolves entries to condition strings valid on this site.
	 *
	 * @param array[] $entries  Kit entries.
	 * @param array   $post_map Old post ID => new post ID created by the same import.
	 * @param array   $term_map Old term ID => new term ID created by the same import.
	 * @return array{conditions:string[],unresolved:array[]}
	 */
	public function resolve_all( array $entries, array $post_map = array(), array $term_map = array() ) {
		$conditions = array();
		$unresolved = array();

		foreach ( $entries as $entry ) {
			$string = $this->manager->build_condition(
				array(
					'type'     => $entry['type'],
					'name'     => $entry['name'],
					'sub_name' => $entry['sub_name'],
					'sub_id'   => '',
				)
			);

			if ( '' !== $entry['sub_id'] ) {
				$new_id = $this->resolve_id( $entry, $post_map, $term_map );
				if ( ! $new_id ) {
					$unresolved[] = array(
						'condition' => $this->manager->build_condition( $entry ),
						'ref'       => isset( $entry['ref'] ) ? $entry['ref'] : null,
					);
					continue;
				}
				$string .= '/' . $new_id;
			}

			if ( $this->manager->is_valid_condition_string( $string ) ) {
				$conditions[] = $string;
			}
		}

		return array(
			'conditions' => array_values( array_unique( $conditions ) ),
			'unresolved' => $unresolved,
		);
	}

	/**
	 * Accepts a condition as a string, as parts, or as a kit entry.
	 *
	 * @param mixed $item Value from a manifest.
	 * @return array|null
	 */
	private function normalize_entry( $item ) {
		if ( is_string( $item ) ) {
			$entry = $this->manager->parse_condition( $item );
		} elseif ( is_array( $item ) ) {
			$keys = array( 'type', 'name', 'sub_name', 'sub_id' );
			if ( isset( $item['type'] ) ) {
				$entry = array();
				foreach ( $keys as $key ) {
					$entry[ $key ] = isset( $item[ $key ] ) ? (string) $item[ $key ] : '';
				}
				if ( isset( $item['ref'] ) && is_array( $item['ref'] ) ) {
					$entry['ref'] = $item['ref'];
				}
			} else {
				// Parts without keys, as the premium add-on writes them.
				$entry = $this->manager->parse_condition( implode( '/', array_map( 'strval', array_filter( $item, 'is_scalar' ) ) ) );
			}
		} else {
			return null;
		}

		if ( ! in_array( $entry['type'], array( 'include', 'exclude' ), true ) ) {
			return null;
		}
		return $entry;
	}

	/**
	 * Kind of object a sub ID points at: post, term or author (empty when unknown).
	 *
	 * @param array $entry Parsed condition.
	 * @return string
	 */
	private function object_kind( array $entry ) {
		$name      = '' !== $entry['sub_name'] ? $entry['sub_name'] : $entry['name'];
		$condition = $this->manager->get_condition( $name );
		if ( $condition && '' !== $condition->get_id_object() ) {
			return $condition->get_id_object();
		}
		if ( post_type_exists( $name ) ) {
			return 'post';
		}
		if ( taxonomy_exists( $name ) ) {
			return 'term';
		}
		return '';
	}

	/**
	 * Slug based reference of the object a condition points at.
	 *
	 * @param array $entry Parsed condition.
	 * @return array
	 */
	private function build_ref( array $entry ) {
		$id   = (int) $entry['sub_id'];
		$kind = $this->object_kind( $entry );

		if ( 'post' === $kind ) {
			$post = get_post( $id );
			if ( $post ) {
				return array(
					'object' => 'post',
					'type'   => $post->post_type,
					'slug'   => $post->post_name,
					'path'   => is_post_type_hierarchical( $post->post_type ) ? get_page_uri( $post ) : $post->post_name,
				);
			}
		} elseif ( 'term' === $kind ) {
			$term = get_term( $id );
			if ( $term && ! is_wp_error( $term ) ) {
				return array(
					'object' => 'term',
					'type'   => $term->taxonomy,
					'slug'   => $term->slug,
				);
			}
		} elseif ( 'author' === $kind ) {
			$user = get_userdata( $id );
			if ( $user ) {
				return array(
					'object' => 'author',
					'slug'   => $user->user_nicename,
				);
			}
		}

		return array();
	}

	/**
	 * New ID for an entry's object on this site, or 0.
	 *
	 * @param array $entry    Kit entry.
	 * @param array $post_map Old => new post IDs.
	 * @param array $term_map Old => new term IDs.
	 * @return int
	 */
	private function resolve_id( array $entry, array $post_map, array $term_map ) {
		$old  = (int) $entry['sub_id'];
		$ref  = isset( $entry['ref'] ) && is_array( $entry['ref'] ) ? $entry['ref'] : array();
		$kind = isset( $ref['object'] ) ? (string) $ref['object'] : $this->object_kind( $entry );

		if ( 'post' === $kind ) {
			if ( isset( $post_map[ $old ] ) && get_post( (int) $post_map[ $old ] ) ) {
				return (int) $post_map[ $old ];
			}
			return $this->post_by_slug( $ref );
		}

		if ( 'term' === $kind ) {
			if ( isset( $term_map[ $old ] ) && get_term( (int) $term_map[ $old ] ) ) {
				return (int) $term_map[ $old ];
			}
			if ( ! empty( $ref['slug'] ) && ! empty( $ref['type'] ) ) {
				$term = get_term_by( 'slug', (string) $ref['slug'], (string) $ref['type'] );
				return $term ? (int) $term->term_id : 0;
			}
			return 0;
		}

		if ( 'author' === $kind && ! empty( $ref['slug'] ) ) {
			$user = get_user_by( 'slug', (string) $ref['slug'] );
			return $user ? (int) $user->ID : 0;
		}

		return 0;
	}

	/**
	 * Post ID from a reference.
	 *
	 * @param array $ref Reference with `type` and `slug`.
	 * @return int
	 */
	private function post_by_slug( array $ref ) {
		if ( empty( $ref['slug'] ) || empty( $ref['type'] ) || ! post_type_exists( (string) $ref['type'] ) ) {
			return 0;
		}
		$type = (string) $ref['type'];
		// Hierarchical types may reuse a slug under different parents: the full path decides.
		if ( ! empty( $ref['path'] ) && is_post_type_hierarchical( $type ) ) {
			$page = get_page_by_path( (string) $ref['path'], OBJECT, $type );
			return $page ? (int) $page->ID : 0;
		}
		$ids = get_posts(
			array(
				'post_type'        => $type,
				'name'             => sanitize_title( (string) $ref['slug'] ),
				'post_status'      => 'any',
				'numberposts'      => 2,
				'fields'           => 'ids',
				'suppress_filters' => true,
			)
		);
		// Two posts with the same slug and no path to tell them apart: do not guess.
		if ( count( $ids ) > 1 ) {
			return 0;
		}
		return $ids ? (int) $ids[0] : 0;
	}
}
