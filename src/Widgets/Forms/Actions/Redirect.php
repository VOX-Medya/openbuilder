<?php
/**
 * Redirect action.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Forms\Actions;

use Elementor\Modules\DynamicTags\Module as TagsModule;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sends the visitor to a URL after a successful submission.
 */
class Redirect extends Action_Base {

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'redirect';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_label() {
		return esc_html__( 'Redirect', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function register_settings_section( $form ) {
		$this->start_section( $form, 'section_redirect', $this->get_label() );
		$this->text(
			$form,
			'redirect_to',
			esc_html__( 'Redirect to', 'openbuilder' ),
			array(
				'placeholder' => 'https://example.com',
				'dynamic'     => array(
					'active'     => true,
					'categories' => array( TagsModule::POST_META_CATEGORY, TagsModule::TEXT_CATEGORY, TagsModule::URL_CATEGORY ),
				),
				'label_block' => true,
				'render_type' => 'none',
				'classes'     => 'elementor-control-direction-ltr',
			)
		);
		$form->end_controls_section();
	}

	/**
	 * {@inheritdoc}
	 */
	public function on_export( $element ) {
		unset( $element['settings']['redirect_to'] );
		return $element;
	}

	/**
	 * {@inheritdoc}
	 */
	public function run( $record, $handler ) {
		$url = esc_url_raw( $record->replace_setting_shortcodes( (string) $record->get_form_settings( 'redirect_to' ), true ) );
		if ( ! empty( $url ) && filter_var( $url, FILTER_VALIDATE_URL ) ) {
			$handler->add_response_data( 'redirect_url', $url );
		}
	}
}
