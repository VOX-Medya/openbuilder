<?php
/**
 * Base for heading-style title widgets.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\ThemeBuilder\Widgets;

use Elementor\Widget_Heading;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Heading widget whose text comes from a dynamic tag.
 *
 * Built on Elementor's own Heading widget, so the markup and CSS are the same
 * as any heading on the site.
 */
abstract class Title_Widget_Base extends Widget_Heading {

	use Widget_Trait;

	/**
	 * Dynamic tag that fills the title by default.
	 *
	 * @return string
	 */
	abstract protected function get_dynamic_tag_name();

	/**
	 * Respects the "Hide title" page setting.
	 *
	 * @return bool
	 */
	protected function should_show_page_title() {
		$current_doc = \Elementor\Plugin::$instance->documents->get( get_the_ID() );
		return ! ( $current_doc && 'yes' === $current_doc->get_settings( 'hide_title' ) );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function register_controls() {
		parent::register_controls();

		$this->update_control(
			'title',
			array(
				'dynamic' => array(
					'default' => \Elementor\Plugin::$instance->dynamic_tags->tag_data_to_tag_text( null, $this->get_dynamic_tag_name() ),
				),
			),
			array( 'recursive' => true )
		);

		$this->update_control( 'header_size', array( 'default' => 'h1' ) );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function get_html_wrapper_class() {
		return parent::get_html_wrapper_class() . ' elementor-page-title elementor-widget-' . parent::get_name();
	}

	/**
	 * {@inheritdoc}
	 */
	public function render() {
		if ( $this->should_show_page_title() ) {
			parent::render();
		}
	}
}
