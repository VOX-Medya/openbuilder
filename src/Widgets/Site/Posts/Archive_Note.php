<?php
/**
 * Note shown in archive templates next to the query source.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Site\Posts;

use Elementor\Controls_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Tells editors that the current query follows the reading settings.
 */
class Archive_Note {

	/**
	 * Whether the edited document is an archive template.
	 *
	 * @return bool
	 */
	public static function is_editing_archive_template() {
		$id = get_the_ID();
		if ( \Elementor\Plugin::$instance->documents->get_current() ) {
			$id = \Elementor\Plugin::$instance->documents->get_current()->get_main_id();
		}
		return $id && 'archive' === get_post_meta( $id, '_elementor_template_type', true );
	}

	/**
	 * Adds the note before a control.
	 *
	 * @param \Elementor\Widget_Base $widget    Widget.
	 * @param string                 $before    Control id.
	 * @param string                 $source_id Source control id.
	 */
	public static function add( $widget, $before, $source_id ) {
		$widget->start_injection(
			array(
				'of' => $before,
				'at' => 'before',
			)
		);
		$widget->add_control(
			'archive_query_note',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => sprintf(
					/* translators: %s: link to the reading settings. */
					esc_html__( 'Archives show the number of posts set in the WordPress reading settings. %s', 'openbuilder' ),
					'<a target="_blank" href="' . esc_url( admin_url( 'options-reading.php' ) ) . '">' . esc_html__( 'Open reading settings', 'openbuilder' ) . '</a>'
				),
				'content_classes' => 'elementor-descriptor',
				'condition'       => array( $source_id => 'current_query' ),
			)
		);
		$widget->end_injection();
	}
}
