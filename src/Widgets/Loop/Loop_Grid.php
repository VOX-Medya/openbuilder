<?php
/**
 * Loop Grid widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Loop;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A grid of loop items with masonry, equal heights, alternate templates and
 * pagination (links, AJAX, load more, infinite scroll).
 */
class Loop_Grid extends Loop_Base {

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'loop-grid';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Loop Grid', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_icon() {
		return 'eicon-loop-builder';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_keywords() {
		return array( 'loop', 'dynamic', 'listing', 'archive', 'blog', 'repeater', 'grid', 'products', 'posts', 'portfolio', 'cpt', 'query', 'custom post type' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_style_depends(): array {
		return array( 'widget-loop-grid' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_script_depends() {
		return array( 'imagesloaded', 'ob-loop-grid' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function has_widget_inner_wrapper(): bool {
		return true;
	}

	/**
	 * Maps the template ids of imported pages.
	 *
	 * @param array      $element_config Element data.
	 * @param array      $data           Import data with `post_ids`.
	 * @param array|null $controls       Controls.
	 * @return array
	 */
	public static function on_import_update_dynamic_content( array $element_config, array $data, $controls = null ): array {
		if ( isset( $element_config['settings']['template_id'], $data['post_ids'] ) ) {
			$old                                       = $element_config['settings']['template_id'];
			$element_config['settings']['template_id'] = isset( $data['post_ids'][ $old ] ) ? $data['post_ids'][ $old ] : 0;
		}
		return $element_config;
	}
}
