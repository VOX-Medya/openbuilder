<?php
/**
 * Mailchimp chip, section and editor data of the atomic form.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Forms\Atomic;

use Elementor\Modules\AtomicWidgets\Controls\Section;
use Elementor\Modules\AtomicWidgets\Controls\Types\Chips_Control;
use Elementor\Modules\AtomicWidgets\Controls\Types\Select_Control;
use Elementor\Modules\AtomicWidgets\Controls\Types\Switch_Control;
use Elementor\Modules\AtomicWidgets\Controls\Types\Text_Control;
use OpenBuilder\Widgets\Forms\Actions\Mailing_Services;
use OpenBuilder\Widgets\Forms\Atomic\Controls\Mailchimp_Api_Key_Notice_Control;
use OpenBuilder\Widgets\Forms\Atomic\Controls\Mailchimp_Control;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Makes the Mailchimp action configurable in the atomic form editor: the "Mailchimp" chip, the
 * section (API key source, custom key, audience, groups, tags, double opt-in, field mapping) and
 * the `openbuilder_atomic_mailchimp_data` editor request that fills the audience, group and field
 * pickers. The subscription itself is `Submit_Handler::action_mailchimp()`.
 */
class Mailchimp_Controls {

	const ACTIONS_PROP        = 'actions-after-submit';
	const ACTION_NAME         = 'mailchimp';
	const AJAX_ACTION         = 'openbuilder_atomic_mailchimp_data';
	const RESOURCE_KEY_STATUS = 'api-key-status';
	const OPTION              = 'elementor_pro_mailchimp_api_key';

	/**
	 * Whether this site adds the controls: not when Elementor Pro does.
	 *
	 * @return bool
	 */
	public static function is_available() {
		return ! defined( 'ELEMENTOR_PRO_VERSION' ) && ! Mailchimp_Properties::pro_registers_props() && Mailchimp_Properties::elementor_supports();
	}

	/**
	 * The site-wide key, trimmed.
	 *
	 * @return string
	 */
	public static function global_api_key() {
		return trim( (string) get_option( self::OPTION, '' ) );
	}

	/**
	 * Hooks the controls, the editor request and the editor script.
	 */
	public function register() {
		if ( ! self::is_available() ) {
			return;
		}
		add_filter( 'elementor/atomic-widgets/controls', array( $this, 'register_controls' ), 10, 2 );
		add_action( 'elementor/ajax/register_actions', array( $this, 'register_ajax_actions' ) );
		add_action( 'elementor/editor/after_enqueue_scripts', array( $this, 'enqueue_editor_script' ) );
	}

	/**
	 * Registers the editor request.
	 *
	 * @param \Elementor\Core\Common\Modules\Ajax\Module $ajax Elementor's AJAX manager.
	 */
	public function register_ajax_actions( $ajax ) {
		$ajax->register_ajax_action( self::AJAX_ACTION, array( $this, 'get_mailchimp_data' ) );
	}

	/**
	 * Loads the script that draws the audience, groups and mapping controls.
	 */
	public function enqueue_editor_script() {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return;
		}
		wp_enqueue_script(
			'openbuilder-atomic-mailchimp',
			\OpenBuilder\Support\Assets::src( 'assets/js/editor/atomic-mailchimp.js' ),
			array(
				'react',
				'wp-i18n',
				'elementor-v2-editor-controls',
				'elementor-v2-editor-editing-panel',
				'elementor-v2-editor-props',
				'elementor-v2-editor-elements',
				'elementor-v2-editor-documents',
				'elementor-v2-editor-v1-adapters',
				'elementor-v2-editor-ui',
				'elementor-v2-query',
				'elementor-v2-ui',
			),
			OPENBUILDER_VERSION,
			true
		);
	}

	/**
	 * Answers the editor's request for the key status, audiences, groups and merge fields.
	 *
	 * @param array $data Request values: editor_post_id, resource, mailchimp-api-key-source,
	 *                    mailchimp-api-key and mailchimp-audience.
	 * @return array
	 * @throws \Exception When the document is not editable, a value is missing or Mailchimp refuses.
	 */
	public function get_mailchimp_data( array $data ) {
		Mailing_Services::document_for_edit( isset( $data['editor_post_id'] ) ? $data['editor_post_id'] : 0 );

		$text     = static function ( $key ) use ( $data ) {
			return isset( $data[ $key ] ) && is_string( $data[ $key ] ) ? trim( $data[ $key ] ) : '';
		};
		$resource = $text( 'resource' );

		if ( self::RESOURCE_KEY_STATUS === $resource ) {
			return array( 'has_global_key' => '' !== self::global_api_key() );
		}

		$custom = 'custom' === $text( 'mailchimp-api-key-source' );
		$key    = $custom ? $text( 'mailchimp-api-key' ) : self::global_api_key();
		if ( '' === $key ) {
			throw new \Exception( '`api_key` is required.', 400 );
		}

		if ( ! in_array( $resource, array( Mailchimp_Control::AUDIENCE, Mailchimp_Control::GROUPS, Mailchimp_Control::FIELDS_MAP ), true ) ) {
			throw new \Exception( 'Invalid resource.', 400 );
		}

		$audience = $text( Mailchimp_Control::AUDIENCE );
		if ( Mailchimp_Control::AUDIENCE !== $resource && ! preg_match( '/^[A-Za-z0-9]+$/', $audience ) ) {
			throw new \Exception( '`mailchimp-audience` is required.', 400 );
		}

		// The key is passed as a custom one even for the site key, so the answer never depends on the form's own prop names.
		$out = Mailing_Services::editor_data(
			'mailchimp',
			array(
				Mailing_Services::SETTINGS['mailchimp']['source'] => 'custom',
				Mailing_Services::SETTINGS['mailchimp']['key'] => $key,
				'list' => Mailchimp_Control::AUDIENCE === $resource ? '' : $audience,
			)
		);

		switch ( $resource ) {
			case Mailchimp_Control::AUDIENCE:
				return self::options( $out['lists'] );
			case Mailchimp_Control::GROUPS:
				return self::options( $out['groups'] );
			default:
				return array_values( $out['fields'] );
		}
	}

	/**
	 * Select options from an id => label list, without the empty choice.
	 *
	 * @param array $items Items.
	 * @return array
	 */
	private static function options( array $items ) {
		$options = array();
		foreach ( $items as $value => $label ) {
			if ( '' === (string) $value ) {
				continue;
			}
			$options[] = array(
				'value' => (string) $value,
				'label' => (string) $label,
			);
		}
		return $options;
	}

	/**
	 * Adds the chip and the section to the form element's controls.
	 *
	 * @param array $controls Controls.
	 * @param mixed $element  Element.
	 * @return array
	 */
	public function register_controls( $controls, $element ) {
		if ( ! is_array( $controls ) || ! is_object( $element ) || ! method_exists( $element, 'get_name' ) || 'e-form' !== $element->get_name() ) {
			return $controls;
		}
		$this->add_chip( $controls );
		array_splice( $controls, $this->settings_position( $controls ), 0, array( $this->section() ) );
		return $controls;
	}

	/**
	 * Adds the "Mailchimp" chip to the actions control.
	 *
	 * @param array $controls Controls.
	 */
	private function add_chip( array $controls ) {
		foreach ( $controls as $control ) {
			if ( ! ( $control instanceof Section ) ) {
				continue;
			}
			foreach ( $control->get_items() as $item ) {
				if ( ! ( $item instanceof Chips_Control ) || self::ACTIONS_PROP !== $item->get_bind() ) {
					continue;
				}
				$options = isset( $item->get_props()['options'] ) ? $item->get_props()['options'] : array();
				foreach ( $options as $option ) {
					if ( isset( $option['value'] ) && self::ACTION_NAME === $option['value'] ) {
						return;
					}
				}
				$options[] = array(
					'label' => __( 'Mailchimp', 'openbuilder' ),
					'value' => self::ACTION_NAME,
				);
				$item->set_options( $options );
				return;
			}
		}
	}

	/**
	 * Position of the Settings section: the Mailchimp section goes before it.
	 *
	 * @param array $controls Controls.
	 * @return int
	 */
	private function settings_position( array $controls ) {
		foreach ( $controls as $index => $control ) {
			if ( $control instanceof Section && 'settings' === $control->get_id() ) {
				return $index;
			}
		}
		return count( $controls );
	}

	/**
	 * The Mailchimp section.
	 *
	 * @return Section
	 */
	private function section() {
		return Section::make()
			->set_label( __( 'Mailchimp', 'openbuilder' ) )
			->set_items(
				array(
					Mailchimp_Api_Key_Notice_Control::bind_to( Mailchimp_Properties::API_KEY_NOTICE_PROP )
						->set_has_global_api_key( '' !== self::global_api_key() )
						->set_notice_type( 'info' )
						->set_heading( __( 'Connect an API key', 'openbuilder' ) )
						->set_content( __( 'To use Mailchimp, add your Mailchimp API key in the Integrations settings.', 'openbuilder' ) )
						->set_button_text( __( 'Set up', 'openbuilder' ) )
						->set_button_url( \Elementor\Settings::get_settings_tab_url( 'integrations' ) ),
					Select_Control::bind_to( Mailchimp_Properties::API_KEY_SOURCE_PROP )
						->set_options(
							array(
								array(
									'value' => Mailchimp_Properties::SOURCE_DEFAULT,
									'label' => __( 'Default', 'openbuilder' ),
								),
								array(
									'value' => Mailchimp_Properties::SOURCE_CUSTOM,
									'label' => __( 'Custom', 'openbuilder' ),
								),
							)
						)
						->set_label( __( 'API key', 'openbuilder' ) ),
					Text_Control::bind_to( Mailchimp_Properties::CUSTOM_API_KEY_PROP )
						->set_label( __( 'Custom API key', 'openbuilder' ) ),
					Mailchimp_Control::bind_to( Mailchimp_Control::AUDIENCE )
						->set_label( __( 'Audience', 'openbuilder' ) ),
					Mailchimp_Control::bind_to( Mailchimp_Control::GROUPS )
						->set_label( __( 'Groups', 'openbuilder' ) ),
					Text_Control::bind_to( Mailchimp_Properties::TAGS_PROP )
						->set_description( __( 'Add comma separated tags', 'openbuilder' ) )
						->set_label( __( 'Tags', 'openbuilder' ) ),
					Switch_Control::bind_to( Mailchimp_Properties::DOUBLE_OPT_IN_PROP )
						->set_label( __( 'Double Opt-In', 'openbuilder' ) ),
					Mailchimp_Control::bind_to( Mailchimp_Control::FIELDS_MAP )
						->set_label( __( 'Field mapping', 'openbuilder' ) ),
				)
			);
	}
}
