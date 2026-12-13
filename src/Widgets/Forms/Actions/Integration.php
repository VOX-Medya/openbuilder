<?php
/**
 * Mailing list integrations that need a third-party API account.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Forms\Actions;

use Elementor\Controls_Manager;
use Elementor\Repeater;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings of these actions, under the control IDs saved forms already use, so their
 * values stay. The call to the service is made by Mailing_Services. A failure is
 * shown to editors and recorded in the submissions log, like any other action.
 */
class Integration extends Action_Base {

	/**
	 * Action name.
	 *
	 * @var string
	 */
	private $name;

	/**
	 * Definition: label and control list.
	 *
	 * @var array
	 */
	private $definition;

	/**
	 * Constructor.
	 *
	 * @param string $name       Action name.
	 * @param array  $definition Definition.
	 */
	public function __construct( $name, $definition ) {
		$this->name       = $name;
		$this->definition = $definition;
	}

	/**
	 * Common "API key source" controls.
	 *
	 * @param string $prefix  Control prefix.
	 * @param string $source  Source control ID.
	 * @param array  $secrets Secret control IDs => labels.
	 * @return array
	 */
	private static function credentials( $prefix, $source, $secrets ) {
		$controls = array(
			$prefix . '_api_key_msg' => array(
				'type'       => Controls_Manager::ALERT,
				'alert_type' => 'info',
				'content'    => esc_html__( '"Default" uses the site-wide key from Elementor > Settings > Integrations. Choose "Custom" to give this form its own key.', 'openbuilder' ),
				'condition'  => array( $source => 'default' ),
			),
			$source                  => array(
				'label'       => esc_html__( 'API key', 'openbuilder' ),
				'type'        => Controls_Manager::SELECT,
				'label_block' => false,
				'options'     => array(
					'default' => esc_html__( 'Default', 'openbuilder' ),
					'custom'  => esc_html__( 'Custom', 'openbuilder' ),
				),
				'default'     => 'default',
			),
		);
		foreach ( $secrets as $id => $label ) {
			$controls[ $id ] = array(
				'label'     => $label,
				'type'      => Controls_Manager::TEXT,
				'condition' => array( $source => 'custom' ),
				'ai'        => array( 'active' => false ),
			);
		}
		return $controls;
	}

	/**
	 * List picker shown once credentials exist.
	 *
	 * @param string $key    Custom key control ID.
	 * @param string $source Source control ID.
	 * @param string $label  Label.
	 * @return array
	 */
	private static function list_picker( $key, $source, $label ) {
		return array(
			'label'       => $label,
			'type'        => Controls_Manager::SELECT,
			'options'     => array(),
			'render_type' => 'none',
			'conditions'  => array(
				'relation' => 'or',
				'terms'    => array(
					array(
						'name'     => $key,
						'operator' => '!==',
						'value'    => '',
					),
					array(
						'name'     => $source,
						'operator' => '=',
						'value'    => 'default',
					),
				),
			),
		);
	}

	/**
	 * Field mapping control.
	 *
	 * @param array $extra Extra arguments.
	 * @return array
	 */
	private static function fields_map( $extra ) {
		$repeater = new Repeater();
		$repeater->add_control(
			'remote_id',
			array(
				'label'       => esc_html__( 'Field in the service', 'openbuilder' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'ai'          => array( 'active' => false ),
			)
		);
		$repeater->add_control(
			'local_id',
			array(
				'label'       => esc_html__( 'Form field ID', 'openbuilder' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'description' => esc_html__( 'The ID of the form field (Form Fields > a field > Advanced > ID), for example email.', 'openbuilder' ),
				'ai'          => array( 'active' => false ),
			)
		);

		return array_merge(
			array(
				'label'       => esc_html__( 'Field mapping', 'openbuilder' ),
				'type'        => \OpenBuilder\Widgets\Forms\Fields_Map_Control::TYPE,
				'separator'   => 'before',
				'fields'      => $repeater->get_controls(),
				'title_field' => '{{{ remote_id }}} &larr; {{{ local_id }}}',
			),
			$extra
		);
	}

	/**
	 * Built-in integrations, in their registration order.
	 *
	 * @return array
	 */
	public static function definitions() {
		$text = function ( $label, $condition ) {
			return array(
				'label'       => $label,
				'type'        => Controls_Manager::TEXT,
				'render_type' => 'none',
				'condition'   => $condition,
				'ai'          => array( 'active' => false ),
			);
		};

		return array(
			'mailchimp'      => array(
				'label'    => 'MailChimp',
				'controls' => self::credentials( 'mailchimp', 'mailchimp_api_key_source', array( 'mailchimp_api_key' => esc_html__( 'Custom API key', 'openbuilder' ) ) ) + array(
					'mailchimp_list'          => self::list_picker( 'mailchimp_api_key', 'mailchimp_api_key_source', esc_html__( 'Audience', 'openbuilder' ) ),
					'mailchimp_groups'        => array(
						'label'       => esc_html__( 'Groups', 'openbuilder' ),
						'type'        => Controls_Manager::SELECT2,
						'options'     => array(),
						'label_block' => true,
						'multiple'    => true,
						'render_type' => 'none',
						'condition'   => array( 'mailchimp_list!' => '' ),
					),
					'mailchimp_tags'          => $text( esc_html__( 'Tags', 'openbuilder' ), array( 'mailchimp_list!' => '' ) ),
					'mailchimp_double_opt_in' => array(
						'label'     => esc_html__( 'Double opt-in', 'openbuilder' ),
						'type'      => Controls_Manager::SWITCHER,
						'default'   => '',
						'condition' => array( 'mailchimp_list!' => '' ),
					),
					'mailchimp_fields_map'    => self::fields_map( array( 'condition' => array( 'mailchimp_list!' => '' ) ) ),
				),
			),
			'drip'           => array(
				'label'    => 'Drip',
				'controls' => self::credentials( 'drip', 'drip_api_token_source', array( 'drip_custom_api_token' => esc_html__( 'Custom API token', 'openbuilder' ) ) ) + array(
					'drip_account'              => self::list_picker( 'drip_custom_api_token', 'drip_api_token_source', esc_html__( 'Account', 'openbuilder' ) ),
					'drip_fields_map'           => self::fields_map( array( 'condition' => array( 'drip_account!' => '' ) ) ),
					'drip_custom_field_heading' => array(
						'label'     => esc_html__( 'Custom fields', 'openbuilder' ),
						'type'      => Controls_Manager::HEADING,
						'condition' => array( 'drip_account!' => '' ),
					),
					'drip_custom_fields'        => array(
						'label'     => esc_html__( 'Send all fields', 'openbuilder' ),
						'type'      => Controls_Manager::SWITCHER,
						'default'   => 'no',
						'condition' => array( 'drip_account!' => '' ),
					),
					'tags'                      => array(
						'label'     => esc_html__( 'Tags', 'openbuilder' ),
						'type'      => Controls_Manager::TEXT,
						'condition' => array( 'drip_account!' => '' ),
						'ai'        => array( 'active' => false ),
					),
				),
			),
			'activecampaign' => array(
				'label'    => 'ActiveCampaign',
				'controls' => self::credentials(
					'activecampaign',
					'activecampaign_api_credentials_source',
					array(
						'activecampaign_api_key' => esc_html__( 'Custom API key', 'openbuilder' ),
						'activecampaign_api_url' => esc_html__( 'API URL', 'openbuilder' ),
					)
				) + array(
					'activecampaign_list'       => array(
						'label'       => esc_html__( 'List', 'openbuilder' ),
						'type'        => Controls_Manager::SELECT,
						'options'     => array(),
						'render_type' => 'none',
						'conditions'  => array(
							'relation' => 'or',
							'terms'    => array(
								array(
									'name'     => 'activecampaign_api_credentials_source',
									'operator' => '=',
									'value'    => 'default',
								),
								array(
									'relation' => 'and',
									'terms'    => array(
										array(
											'name'     => 'activecampaign_api_url',
											'operator' => '!==',
											'value'    => '',
										),
										array(
											'name'     => 'activecampaign_api_key',
											'operator' => '!==',
											'value'    => '',
										),
									),
								),
							),
						),
					),
					'activecampaign_fields_map' => self::fields_map( array( 'condition' => array( 'activecampaign_list!' => '' ) ) ),
					'activecampaign_tags'       => array(
						'label'     => esc_html__( 'Tags', 'openbuilder' ),
						'type'      => Controls_Manager::TEXT,
						'condition' => array( 'activecampaign_list!' => '' ),
						'ai'        => array( 'active' => false ),
					),
				),
			),
			'getresponse'    => array(
				'label'    => 'GetResponse',
				'controls' => self::credentials( 'getresponse', 'getresponse_api_key_source', array( 'getresponse_custom_api_key' => esc_html__( 'Custom API key', 'openbuilder' ) ) ) + array(
					'getresponse_list'       => self::list_picker( 'getresponse_custom_api_key', 'getresponse_api_key_source', esc_html__( 'List', 'openbuilder' ) ),
					'getresponse_dayofcycle' => array(
						'label'     => esc_html__( 'Day of cycle', 'openbuilder' ),
						'type'      => Controls_Manager::NUMBER,
						'min'       => 0,
						'condition' => array( 'getresponse_list!' => '' ),
					),
					'getresponse_fields_map' => self::fields_map( array( 'condition' => array( 'getresponse_list!' => '' ) ) ),
				),
			),
			'convertkit'     => array(
				'label'    => 'ConvertKit',
				'controls' => self::credentials( 'convertkit', 'convertkit_api_key_source', array( 'convertkit_custom_api_key' => esc_html__( 'Custom API key', 'openbuilder' ) ) ) + array(
					'convertkit_form'       => self::list_picker( 'convertkit_custom_api_key', 'convertkit_api_key_source', esc_html__( 'Form', 'openbuilder' ) ),
					'convertkit_fields_map' => self::fields_map( array( 'condition' => array( 'convertkit_form!' => '' ) ) ),
					'convertkit_tags'       => array(
						'label'       => esc_html__( 'Tags', 'openbuilder' ),
						'type'        => Controls_Manager::SELECT2,
						'options'     => array(),
						'multiple'    => true,
						'render_type' => 'none',
						'label_block' => true,
						'condition'   => array( 'convertkit_form!' => '' ),
					),
				),
			),
			'mailerlite'     => array(
				'label'    => 'MailerLite',
				'controls' => self::credentials( 'mailerlite', 'mailerlite_api_key_source', array( 'mailerlite_custom_api_key' => esc_html__( 'Custom API key', 'openbuilder' ) ) ) + array(
					'mailerlite_group'      => self::list_picker( 'mailerlite_custom_api_key', 'mailerlite_api_key_source', esc_html__( 'Group', 'openbuilder' ) ),
					'mailerlite_fields_map' => self::fields_map( array( 'condition' => array( 'mailerlite_group!' => '' ) ) ),
					'allow_resubscribe'     => array(
						'label'     => esc_html__( 'Allow resubscribe', 'openbuilder' ),
						'type'      => Controls_Manager::SWITCHER,
						'condition' => array( 'mailerlite_group!' => '' ),
					),
				),
			),
		);
	}

	/**
	 * MailPoet (2 or 3) definition.
	 *
	 * @param string $name `mailpoet` or `mailpoet3`.
	 * @return array
	 */
	public static function mailpoet_definition( $name ) {
		$first = 'mailpoet' === $name ? 'firstname' : 'first_name';
		$last  = 'mailpoet' === $name ? 'lastname' : 'last_name';
		return array(
			'label'    => 'mailpoet' === $name ? 'MailPoet' : 'MailPoet 3',
			'controls' => array(
				$name . '_lists'      => array(
					'label'       => esc_html__( 'List', 'openbuilder' ),
					'type'        => Controls_Manager::SELECT2,
					'label_block' => true,
					'options'     => array(),
					'render_type' => 'none',
				),
				$name . '_fields_map' => self::fields_map(
					array(
						'default'   => array(
							array(
								'remote_id'    => $first,
								'remote_label' => esc_html__( 'First name', 'openbuilder' ),
								'remote_type'  => 'text',
							),
							array(
								'remote_id'    => $last,
								'remote_label' => esc_html__( 'Last name', 'openbuilder' ),
								'remote_type'  => 'text',
							),
							array(
								'remote_id'       => 'email',
								'remote_label'    => esc_html__( 'Email', 'openbuilder' ),
								'remote_type'     => 'email',
								'remote_required' => true,
							),
						),
						'condition' => array( $name . '_lists!' => '' ),
					)
				),
			),
		);
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return $this->name;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_label() {
		return $this->definition['label'];
	}

	/**
	 * {@inheritdoc}
	 */
	public function register_settings_section( $form ) {
		$this->start_section( $form, 'section_' . $this->name, $this->get_label() );
		foreach ( $this->definition['controls'] as $id => $args ) {
			$form->add_control( $id, $args );
		}
		$form->end_controls_section();
	}

	/**
	 * Removes API secrets from exports.
	 *
	 * {@inheritdoc}
	 *
	 * @param mixed $element Element.
	 * @return mixed
	 */
	public function on_export( $element ) {
		foreach ( array_keys( $this->definition['controls'] ) as $id ) {
			if ( preg_match( '/_(api_key|api_url|api_token|custom_api_key|custom_api_token|list|lists|account|group|form|groups|tags)$/', $id ) ) {
				unset( $element['settings'][ $id ] );
			}
		}
		return $element;
	}

	/**
	 * Sends the submission to the service.
	 *
	 * {@inheritdoc}
	 *
	 * @param mixed $record  Record.
	 * @param mixed $handler Handler.
	 */
	public function run( $record, $handler ) {
		Mailing_Services::send( $this->name, $record );
	}
}
