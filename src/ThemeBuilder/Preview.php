<?php
/**
 * Swaps the query while a theme template renders in the editor.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\ThemeBuilder;

use OpenBuilder\ThemeBuilder\Documents\Theme_Document;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * When a single template is edited, its dynamic content previews a chosen post.
 */
class Preview {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_filter( 'elementor/query/get_query_args/current_query', array( $this, 'filter_query_control_args' ) );
		add_action( 'elementor/template-library/before_get_source_data', array( $this, 'switch_to_preview_query' ) );
		add_action( 'elementor/template-library/after_get_source_data', array( $this, 'restore_current_query' ) );
		add_action( 'elementor/dynamic_tags/before_render', array( $this, 'switch_to_preview_query' ) );
		add_action( 'elementor/dynamic_tags/after_render', array( $this, 'restore_current_query' ) );
	}

	/**
	 * Uses the preview query for "current query" widgets inside a template.
	 *
	 * @param array $query_vars Query vars.
	 * @return array
	 */
	public function filter_query_control_args( $query_vars ) {
		$document = \Elementor\Plugin::$instance->documents->get_doc_or_auto_save( get_the_ID() );
		if ( $document instanceof Theme_Document ) {
			$query_vars = $document->get_preview_as_query_args();
		}
		return $query_vars;
	}

	/**
	 * Switches to the preview query when the current post is a theme template.
	 */
	public function switch_to_preview_query() {
		$current_post_id = get_the_ID();
		$document        = $current_post_id ? \Elementor\Plugin::$instance->documents->get_doc_or_auto_save( $current_post_id ) : null;

		if ( ! $document instanceof Theme_Document ) {
			return;
		}

		\Elementor\Plugin::$instance->db->switch_to_query( $document->get_preview_as_query_args(), true );
		$document->after_preview_switch_to_query();
	}

	/**
	 * Restores the main query.
	 */
	public function restore_current_query() {
		\Elementor\Plugin::$instance->db->restore_current_query();
	}
}
