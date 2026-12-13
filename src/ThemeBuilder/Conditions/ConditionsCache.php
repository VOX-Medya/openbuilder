<?php
/**
 * Stored index of which template applies where.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\ThemeBuilder\Conditions;

use OpenBuilder\ThemeBuilder\Documents\Theme_Document;
use OpenBuilder\ThemeBuilder\Module;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Keeps the per-location list of templates and their condition strings in one option.
 *
 * The option name and its shape ( location => [ template_id => [ conditions ] ] )
 * are shared with existing sites, so an index built earlier is read as is and
 * an index built here stays readable for other tools.
 */
class ConditionsCache {

	const OPTION_NAME = 'elementor_pro_theme_builder_conditions';

	/**
	 * Index data.
	 *
	 * @var array
	 */
	protected $conditions = array();

	/**
	 * Theme builder module.
	 *
	 * @var Module
	 */
	protected $module;

	/**
	 * Constructor.
	 *
	 * @param Module $module Theme builder module.
	 */
	public function __construct( Module $module ) {
		$this->module = $module;
		$this->refresh();
	}

	/**
	 * Adds a template to its location.
	 *
	 * @param Theme_Document $document   Template.
	 * @param array          $conditions Condition strings.
	 * @return $this
	 */
	public function add( Theme_Document $document, array $conditions ) {
		$location = $document->get_location();
		if ( $location ) {
			if ( ! isset( $this->conditions[ $location ] ) ) {
				$this->conditions[ $location ] = array();
			}
			$this->conditions[ $location ][ $document->get_main_id() ] = $conditions;
		}
		return $this;
	}

	/**
	 * Removes a template from every location.
	 *
	 * @param int $post_id Template ID.
	 * @return $this
	 */
	public function remove( $post_id ) {
		$post_id = absint( $post_id );
		foreach ( $this->conditions as $location => $templates ) {
			foreach ( array_keys( $templates ) as $id ) {
				if ( (int) $id === $post_id ) {
					unset( $this->conditions[ $location ][ $id ] );
				}
			}
		}
		return $this;
	}

	/**
	 * Replaces a template's entry.
	 *
	 * @param Theme_Document $document   Template.
	 * @param array          $conditions Condition strings.
	 * @return $this
	 */
	public function update( Theme_Document $document, array $conditions ) {
		return $this->remove( $document->get_main_id() )->add( $document, $conditions );
	}

	/**
	 * Persists the index.
	 *
	 * @return bool
	 */
	public function save() {
		return update_option( self::OPTION_NAME, $this->conditions );
	}

	/**
	 * Reloads the index from the database.
	 *
	 * @return $this
	 */
	public function refresh() {
		$stored           = get_option( self::OPTION_NAME, array() );
		$this->conditions = is_array( $stored ) ? $stored : array();
		return $this;
	}

	/**
	 * Empties the in-memory index.
	 *
	 * @return $this
	 */
	public function clear() {
		$this->conditions = array();
		return $this;
	}

	/**
	 * Templates and conditions for one location.
	 *
	 * @param string $location Location name.
	 * @return array
	 */
	public function get_by_location( $location ) {
		return isset( $this->conditions[ $location ] ) && is_array( $this->conditions[ $location ] ) ? $this->conditions[ $location ] : array();
	}

	/**
	 * Whole index.
	 *
	 * @return array
	 */
	public function all() {
		return $this->conditions;
	}

	/**
	 * Rebuilds the index from the `_elementor_conditions` meta of every template.
	 *
	 * @return $this
	 */
	public function regenerate() {
		$this->clear();

		$post_types = array( \Elementor\TemplateLibrary\Source_Local::CPT );
		foreach ( \Elementor\Plugin::$instance->documents->get_document_types() as $document_type ) {
			if ( $document_type::get_property( 'support_conditions' ) && $document_type::get_property( 'cpt' ) ) {
				$post_types = array_merge( $post_types, (array) $document_type::get_property( 'cpt' ) );
			}
		}

		$query_args = array(
			'posts_per_page' => -1,
			'post_type'      => array_values( array_unique( $post_types ) ),
			'post_status'    => array( 'publish', 'draft' ),
			'fields'         => 'ids',
			'meta_key'       => '_elementor_conditions', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_query_meta_key
		);

		/** This filter is documented by the existing theme builder ecosystem. */
		$query_args = apply_filters( 'elementor/theme/conditions/cache/regenerate/query_args', $query_args );

		$query = new \WP_Query( $query_args );

		foreach ( $query->posts as $post_id ) {
			$document = $this->module->get_document( $post_id );
			if ( $document ) {
				$conditions = $document->get_meta( '_elementor_conditions' );
				$this->add( $document, is_array( $conditions ) ? $conditions : array() );
			}
		}

		$this->save();

		return $this;
	}
}
