<?php
/**
 * Off-Canvas widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Loop;

use Elementor\Modules\NestedElements\Base\Widget_Nested_Base;
use Elementor\Utils;
use OpenBuilder\Widgets\Creative\Controls;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A hidden panel holding one container. Links using the "Off-Canvas" dynamic
 * tag open, close or toggle it.
 */
class Off_Canvas extends Widget_Nested_Base {

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'off-canvas';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Off-Canvas', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_icon() {
		return 'eicon-off-canvas';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_keywords() {
		return array( 'off', 'canvas' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_categories() {
		return array( 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function show_in_panel() {
		return \Elementor\Plugin::$instance->experiments->is_feature_active( 'container' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function has_widget_inner_wrapper(): bool {
		return ! \Elementor\Plugin::$instance->experiments->is_feature_active( 'e_optimized_markup' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_style_depends(): array {
		return array( 'widget-off-canvas' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_script_depends() {
		return array( 'ob-loop-off-canvas' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function get_default_children_elements() {
		return array(
			array(
				'elType'   => 'container',
				'settings' => array( 'content_width' => 'full' ),
			),
		);
	}

	/**
	 * {@inheritdoc}
	 */
	protected function get_default_repeater_title_setting_key() {
		return '';
	}

	/**
	 * {@inheritdoc}
	 */
	protected function get_default_children_placeholder_selector() {
		return '.e-off-canvas__content';
	}

	/**
	 * {@inheritdoc}
	 */
	protected function register_controls() {
		Controls::apply( $this, Spec::load( 'off-canvas' ) );
	}

	/**
	 * Inside loop items each item has its own panel, so the output is not cached.
	 *
	 * @return bool
	 */
	protected function is_dynamic_content(): bool {
		global $wp_query;
		return isset( $wp_query->is_loop_widget );
	}

	/**
	 * Off-canvas id after filters, for the panel and for the links that open it.
	 *
	 * @param string $id Widget id.
	 * @return string
	 */
	public static function filter_id( $id ) {
		// Premium callbacks run first, so one that replaces the id cannot drop the part that tells loop items apart.
		$id = \OpenBuilder\Compat\ProHooks::filter( 'elementor-pro/off-canvas/id', $id );

		/**
		 * Filters the off-canvas id. Loop items use it to give every item its own panel.
		 *
		 * @param string $id Widget id.
		 */
		return apply_filters( 'openbuilder/off_canvas/id', $id );
	}

	/**
	 * Id of the panel; loop items add their own prefix.
	 *
	 * @return string
	 */
	private function panel_id() {
		return 'off-canvas-' . self::filter_id( $this->get_id() );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function render() {
		$this->add_render_attribute(
			'off-canvas__wrapper',
			array(
				'id'                        => $this->panel_id(),
				'class'                     => 'e-off-canvas',
				'role'                      => 'dialog',
				'aria-hidden'               => 'true',
				'aria-label'                => $this->get_settings_for_display( 'off_canvas_name' ),
				'aria-modal'                => 'true',
				'inert'                     => '',
				'data-delay-child-handlers' => 'true',
			)
		);
		$this->add_render_attribute( 'off-canvas__overlay', array( 'class' => 'e-off-canvas__overlay' ) );

		$tag = Utils::validate_html_tag( $this->get_settings_for_display( 'wrapper_html_tag' ) );
		?>
		<<?php Utils::print_validated_html_tag( $tag ); ?> <?php $this->print_render_attribute_string( 'off-canvas__wrapper' ); ?>>
			<div <?php $this->print_render_attribute_string( 'off-canvas__overlay' ); ?>></div>
			<div class="e-off-canvas__main">
				<div class="e-off-canvas__content">
					<?php
					foreach ( (array) $this->get_children() as $child ) {
						$child->print_element();
					}
					?>
				</div>
			</div>
		</<?php Utils::print_validated_html_tag( $tag ); ?>>
		<?php
	}

	/**
	 * Editor template.
	 */
	protected function content_template() {
		?>
		<#
		var tag = elementor.helpers.validateHTMLTag( settings.wrapper_html_tag ),
			closed = elementor.previewView.isBuffering || 'yes' !== settings.editing_mode;

		view.addRenderAttribute( 'wrapper', {
			'class': [ 'e-off-canvas' ],
			'id': 'off-canvas-' + view.getID(),
			'role': 'dialog',
			'aria-hidden': closed,
			'aria-label': settings.off_canvas_name,
			'aria-modal': 'true',
		} );
		if ( closed ) {
			view.addRenderAttribute( 'wrapper', { 'inert': '', 'data-delay-child-handlers': 'true' } );
		}
		#>
		<div class="elementor-element elementor-widget-empty">
			<i class="elementor-widget-empty-icon eicon-off-canvas"></i>
		</div>
		<{{{ tag }}} {{{ view.getRenderAttributeString( 'wrapper' ) }}}>
			<div class="e-off-canvas__overlay"></div>
			<div class="e-off-canvas__main">
				<div class="e-off-canvas__content"></div>
			</div>
		</{{{ tag }}}>
		<?php
	}
}
