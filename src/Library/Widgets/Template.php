<?php
/**
 * Template widget: shows a saved template inside a page.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Library\Widgets;

use Elementor\Controls_Manager;
use Elementor\Widget_Base;
use OpenBuilder\Library\Access;
use OpenBuilder\Library\Module;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Same name (`template`) and setting (`template_id`) as the widget it replaces.
 */
class Template extends Widget_Base {

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'template';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return esc_html__( 'Template', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_icon() {
		return 'eicon-document-file';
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
	public function get_keywords() {
		return array( 'template', 'library', 'block', 'page', 'saved' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function is_reload_preview_required() {
		return false;
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section(
			'section_template',
			array( 'label' => esc_html__( 'Template', 'openbuilder' ) )
		);

		$this->add_control(
			'template_id',
			array(
				'label'       => esc_html__( 'Choose Template', 'openbuilder' ),
				'type'        => Controls_Manager::SELECT2,
				'label_block' => true,
				'options'     => is_admin() || \Elementor\Plugin::$instance->editor->is_edit_mode() ? Module::template_options() : array(),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Front end output.
	 */
	protected function render() {
		$template_id = $this->get_settings( 'template_id' );

		if ( empty( $template_id ) || ! Access::is_public( $template_id ) ) {
			return;
		}

		?>
		<div class="elementor-template">
			<?php
			echo \Elementor\Plugin::$instance->frontend->get_builder_content_for_display( $template_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Builder output.
			?>
		</div>
		<?php
	}

	/**
	 * {@inheritdoc}
	 */
	public function render_plain_content() {}
}
