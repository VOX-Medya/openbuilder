<?php
/**
 * Template picker control.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Loop;

use OpenBuilder\Widgets\Site\Query\Query_Control;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * An AJAX searched select (like the `query` control) for library templates,
 * with buttons that create a new template or edit the chosen one. Saves the
 * template id.
 */
class Template_Query_Control extends Query_Control {

	const TYPE = 'template_query';

	/**
	 * {@inheritdoc}
	 */
	public function get_type() {
		return self::TYPE;
	}

	/**
	 * {@inheritdoc}
	 */
	public function content_template() {
		parent::content_template();
		?>
		<div class="elementor-template-query-control-actions">
			<# if ( data.actions && data.actions.new && data.actions.new.visible ) { #>
				<button type="button" class="elementor-button" data-action="new" data-after-action="{{ data.actions.new.after_action }}">{{ data.actions.new.label }}</button>
			<# } #>
			<# if ( data.actions && data.actions.edit && data.actions.edit.visible ) { #>
				<button type="button" class="elementor-button" data-action="edit" data-after-action="{{ data.actions.edit.after_action }}">{{ data.actions.edit.label }}</button>
			<# } #>
		</div>
		<?php
	}

	/**
	 * {@inheritdoc}
	 */
	protected function get_default_settings() {
		return array_replace_recursive(
			parent::get_default_settings(),
			array(
				'actions' => array(
					'new'  => array(
						'visible'         => false,
						'label'           => __( 'Create template', 'openbuilder' ),
						'document_config' => array( 'type' => null ),
						'after_action'    => 'switch_document',
					),
					'edit' => array(
						'visible'      => false,
						'label'        => __( 'Edit template', 'openbuilder' ),
						'after_action' => 'switch_document',
					),
				),
			)
		);
	}
}
