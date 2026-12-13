<?php
/**
 * Live results and submitted searches of the search widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Loop;

use Elementor\Utils;
use OpenBuilder\Widgets\Site\Query\Post_Query;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Answers the widget's live search requests and narrows the main search
 * query when the form is submitted (`e_search_props` = `{widget}-{post}`).
 */
class Search_Results {

	const ACTION = 'openbuilder_loop_search';

	/**
	 * Hooks.
	 */
	public function register() {
		add_action( 'wp_ajax_' . self::ACTION, array( $this, 'ajax_results' ) );
		add_action( 'wp_ajax_nopriv_' . self::ACTION, array( $this, 'ajax_results' ) );
		add_action( 'pre_get_posts', array( $this, 'narrow_main_search' ) );
	}

	/**
	 * Search widget saved in a published (or editable) document.
	 *
	 * @param int    $post_id   Document id.
	 * @param string $widget_id Widget id.
	 * @return Search|null
	 */
	public static function find_widget( $post_id, $widget_id ) {
		if ( ! $post_id || ! preg_match( '/^[a-zA-Z0-9]{7}$/', (string) $widget_id ) ) {
			return null;
		}

		$post = get_post( $post_id );
		if ( ! $post ) {
			return null;
		}

		$document = \Elementor\Plugin::$instance->documents->get( $post_id );
		if ( ! $document ) {
			return null;
		}

		if ( 'publish' !== $post->post_status && ! $document->is_editable_by_current_user() ) {
			return null;
		}

		$data = Utils::find_element_recursive( $document->get_elements_data(), $widget_id );
		if ( empty( $data ) || 'widget' !== $data['elType'] || 'search' !== $data['widgetType'] ) {
			return null;
		}

		$widget = \Elementor\Plugin::$instance->elements_manager->create_element_instance( $data );
		return $widget instanceof Search ? $widget : null;
	}

	/**
	 * AJAX: results and page links for a term.
	 */
	public function ajax_results() {
		if ( ! check_ajax_referer( \OpenBuilder\Support\Frontend::NONCE, 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => 'invalid_nonce' ), 403 );
		}

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Checked above.
		$post_id   = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
		$widget_id = isset( $_POST['widget_id'] ) ? sanitize_key( wp_unslash( $_POST['widget_id'] ) ) : '';
		$term      = isset( $_POST['search_term'] ) ? sanitize_text_field( wp_unslash( $_POST['search_term'] ) ) : '';
		$page      = isset( $_POST['page_number'] ) ? absint( $_POST['page_number'] ) : 1;
		$device    = isset( $_POST['breakpoint'] ) ? sanitize_key( wp_unslash( $_POST['breakpoint'] ) ) : '';
		// phpcs:enable

		$widget = self::find_widget( $post_id, $widget_id );
		if ( ! $widget ) {
			wp_send_json_error( array( 'message' => 'not_found' ), 404 );
		}

		$widget->set_search_term( $term );
		$widget->set_page_number( $page );
		$widget->set_breakpoint( $device );

		ob_start();
		$widget->render_results();
		$markup = ob_get_clean();

		$widget->set_search_term( '' );

		ob_start();
		$widget->render_pagination();
		$pagination = ob_get_clean();

		wp_send_json_success(
			array(
				'data'       => $markup,
				'pagination' => $pagination,
			)
		);
	}

	/**
	 * `pre_get_posts`: a submitted widget search uses the widget's query.
	 *
	 * @param \WP_Query $query Query.
	 */
	public function narrow_main_search( $query ) {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Public search URL.
		$props = isset( $_GET['e_search_props'] ) ? sanitize_text_field( wp_unslash( $_GET['e_search_props'] ) ) : '';
		if ( '' === $props || ! isset( $_GET['s'] ) || is_admin() || ! $query->is_main_query() ) {
			return;
		}
		// phpcs:enable

		$parts  = explode( '-', $props );
		$widget = 2 === count( $parts ) ? self::find_widget( (int) $parts[1], $parts[0] ) : null;

		if ( ! $widget ) {
			$query->set_404();
			status_header( 404 );
			return;
		}

		remove_action( 'pre_get_posts', array( $this, 'narrow_main_search' ) );
		$args = ( new Post_Query( $widget, 'search_query' ) )->build_args();
		add_action( 'pre_get_posts', array( $this, 'narrow_main_search' ) );

		/**
		 * Filters how many results one live-search request may load. The premium add-on loads every match;
		 * a public address should not be able to pull the whole site in one query. Return 0 for no limit.
		 *
		 * @param int                    $limit  Maximum number of posts.
		 * @param \Elementor\Widget_Base $widget Search widget of the request.
		 */
		$limit                  = (int) apply_filters( 'openbuilder/search/max_results', 100, $widget );
		$args['posts_per_page'] = $limit > 0 ? $limit : -1;
		foreach ( $args as $key => $value ) {
			$query->set( $key, $value );
		}
	}
}
