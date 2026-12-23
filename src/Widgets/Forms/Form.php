<?php
/**
 * Form widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Forms;

use Elementor\Controls_Manager;
use Elementor\Core\Kits\Documents\Tabs\Global_Colors;
use Elementor\Core\Kits\Documents\Tabs\Global_Typography;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Typography;
use Elementor\Icons_Manager;
use Elementor\Repeater;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders saved `form` widgets: fields, steps, buttons and the settings the
 * submit handler reads.
 */
class Form extends Form_Widget_Base {

	const NAME = 'form';

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return self::NAME;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return esc_html__( 'Form', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_icon() {
		return 'eicon-form-horizontal';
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
		return array( 'form', 'forms', 'field', 'button', 'contact', 'webhook', 'recaptcha', 'slack', 'discord' );
	}

	/**
	 * The markup is the same for every visitor, so Elementor may cache it.
	 *
	 * @return bool
	 */
	protected function is_dynamic_content(): bool {
		return false;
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
		return array( 'widget-form' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_script_depends(): array {
		return array( 'ob-forms' );
	}

	/**
	 * Column width choices.
	 *
	 * @return array
	 */
	private static function width_options() {
		$options = array( '' => esc_html__( 'Default', 'openbuilder' ) );
		foreach ( array( '100', '80', '75', '70', '66', '60', '50', '40', '33', '30', '25', '20' ) as $width ) {
			$options[ $width ] = $width . '%';
		}
		return $options;
	}

	/**
	 * Ranges shared by most size sliders.
	 *
	 * @param int $px Maximum in pixels.
	 * @return array
	 */
	private static function range( $px ) {
		$em = $px / 10;
		return array(
			'px'  => array( 'max' => $px ),
			'em'  => array( 'max' => $em ),
			'rem' => array( 'max' => $em ),
		);
	}

	/**
	 * Condition on the field type of a repeater item.
	 *
	 * @param string   $operator `in`, `!in` or `==`.
	 * @param string[] $types    Field types.
	 * @param array    $more     Extra terms.
	 * @return array
	 */
	private static function type_terms( $operator, $types, $more = array() ) {
		$term = array(
			'name'  => 'field_type',
			'value' => $types,
		);
		if ( '==' !== $operator ) {
			$term['operator'] = $operator;
		}
		return array( 'terms' => array_merge( array( $term ), $more ) );
	}

	/**
	 * Field types offered in the editor.
	 *
	 * @return array
	 */
	private function field_types() {
		$types = array(
			'text'       => esc_html__( 'Text', 'openbuilder' ),
			'email'      => esc_html__( 'Email', 'openbuilder' ),
			'textarea'   => esc_html__( 'Textarea', 'openbuilder' ),
			'url'        => esc_html__( 'URL', 'openbuilder' ),
			'tel'        => esc_html__( 'Phone', 'openbuilder' ),
			'radio'      => esc_html__( 'Radio', 'openbuilder' ),
			'select'     => esc_html__( 'Select', 'openbuilder' ),
			'checkbox'   => esc_html__( 'Checkbox', 'openbuilder' ),
			'acceptance' => esc_html__( 'Acceptance', 'openbuilder' ),
			'number'     => esc_html__( 'Number', 'openbuilder' ),
			'date'       => esc_html__( 'Date', 'openbuilder' ),
			'time'       => esc_html__( 'Time', 'openbuilder' ),
			'upload'     => esc_html__( 'File upload', 'openbuilder' ),
			'password'   => esc_html__( 'Password', 'openbuilder' ),
			'html'       => esc_html__( 'HTML', 'openbuilder' ),
			'hidden'     => esc_html__( 'Hidden', 'openbuilder' ),
			'step'       => esc_html__( 'Step', 'openbuilder' ),
			'recaptcha'  => esc_html__( 'reCAPTCHA', 'openbuilder' ),
			'recaptcha_v3' => esc_html__( 'reCAPTCHA v3', 'openbuilder' ),
			'honeypot'   => esc_html__( 'Honeypot', 'openbuilder' ),
		);

		/** Lets field types of add-ons join the list while the pro-hooks module is active. */
		return \OpenBuilder\Compat\ProHooks::filter( 'elementor_pro/forms/field_types', $types );
	}

	/**
	 * Repeater item controls.
	 *
	 * @return array
	 */
	private function field_controls() {
		$r          = new Repeater();
		$in_content = array();
		$not_trap   = array(
			'name'     => 'field_type',
			'operator' => '!in',
			'value'    => array( 'honeypot' ),
		);

		$r->start_controls_tabs( 'form_fields_tabs' );
		$r->start_controls_tab( 'form_fields_content_tab', array( 'label' => esc_html__( 'Content', 'openbuilder' ) ) );

		$r->add_control(
			'field_type',
			array(
				'label'   => esc_html__( 'Type', 'openbuilder' ),
				'type'    => Controls_Manager::SELECT,
				'options' => $this->field_types(),
				'default' => 'text',
			)
		);
		$r->add_control(
			'field_label',
			array(
				'label'   => esc_html__( 'Label', 'openbuilder' ),
				'type'    => Controls_Manager::TEXT,
				'default' => '',
				'dynamic' => array( 'active' => true ),
			)
		);
		$r->add_control(
			'placeholder',
			array(
				'label'      => esc_html__( 'Placeholder', 'openbuilder' ),
				'type'       => Controls_Manager::TEXT,
				'default'    => '',
				'conditions' => self::type_terms( 'in', array( 'tel', 'text', 'email', 'textarea', 'number', 'url', 'password', 'time', 'date' ) ),
				'dynamic'    => array( 'active' => true ),
			)
		);
		$r->add_control(
			'required',
			array(
				'label'        => esc_html__( 'Required', 'openbuilder' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'true',
				'default'      => '',
				'conditions'   => self::type_terms( '!in', array( 'checkbox', 'recaptcha', 'recaptcha_v3', 'hidden', 'html', 'step' ), array( $not_trap ) ),
			)
		);

		// Step fields.
		$r->add_control(
			'previous_button',
			array(
				'label'     => esc_html__( 'Previous button', 'openbuilder' ),
				'type'      => Controls_Manager::TEXT,
				'dynamic'   => array( 'active' => true ),
				'ai'        => array( 'active' => false ),
				'condition' => array( 'field_type' => 'step' ),
			)
		);
		$r->add_control(
			'next_button',
			array(
				'label'     => esc_html__( 'Next button', 'openbuilder' ),
				'type'      => Controls_Manager::TEXT,
				'dynamic'   => array( 'active' => true ),
				'ai'        => array( 'active' => false ),
				'condition' => array( 'field_type' => 'step' ),
			)
		);
		$r->add_control(
			'selected_icon',
			array(
				'label'            => esc_html__( 'Icon', 'openbuilder' ),
				'type'             => Controls_Manager::ICONS,
				'fa4compatibility' => 'icon',
				'description'      => esc_html__( 'Shown when the step indicator type includes an icon.', 'openbuilder' ),
				'default'          => array(
					'value'   => 'fas fa-star',
					'library' => 'fa-solid',
				),
				'skin'             => 'inline',
				'label_block'      => false,
				'condition'        => array( 'field_type' => 'step' ),
			)
		);

		// Upload fields.
		$r->add_control(
			'attachment_type',
			array(
				'label'     => esc_html__( 'Send files', 'openbuilder' ),
				'type'      => Controls_Manager::SELECT,
				'condition' => array( 'field_type' => 'upload' ),
				'options'   => array(
					Fields\Upload::MODE_LINK   => esc_html__( 'As a link in the email', 'openbuilder' ),
					Fields\Upload::MODE_ATTACH => esc_html__( 'As an email attachment', 'openbuilder' ),
					Fields\Upload::MODE_BOTH   => esc_html__( 'Both', 'openbuilder' ),
				),
				'default'   => Fields\Upload::MODE_LINK,
			)
		);
		$r->add_control(
			'file_sizes',
			array(
				'label'       => esc_html__( 'Max. file size (MB)', 'openbuilder' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 1,
				'max'         => wp_max_upload_size() / pow( 1024, 2 ),
				'condition'   => array( 'field_type' => 'upload' ),
			)
		);
		$r->add_control(
			'file_types',
			array(
				'label'       => esc_html__( 'Allowed file types', 'openbuilder' ),
				'type'        => Controls_Manager::TEXT,
				'ai'          => array( 'active' => false ),
				'condition'   => array( 'field_type' => 'upload' ),
				'description' => esc_html__( 'Comma separated extensions, e.g. jpg, pdf.', 'openbuilder' ),
			)
		);
		$r->add_control(
			'allow_multiple_upload',
			array(
				'label'     => esc_html__( 'Multiple files', 'openbuilder' ),
				'type'      => Controls_Manager::SWITCHER,
				'condition' => array( 'field_type' => 'upload' ),
			)
		);
		$r->add_control(
			'max_files',
			array(
				'label'     => esc_html__( 'Max. files', 'openbuilder' ),
				'type'      => Controls_Manager::NUMBER,
				'condition' => array(
					'field_type'            => 'upload',
					'allow_multiple_upload' => 'yes',
				),
			)
		);

		// Acceptance fields.
		$r->add_control(
			'acceptance_text',
			array(
				'label'     => esc_html__( 'Acceptance text', 'openbuilder' ),
				'type'      => Controls_Manager::TEXTAREA,
				'condition' => array( 'field_type' => 'acceptance' ),
			)
		);
		$r->add_control(
			'checked_by_default',
			array(
				'label'     => esc_html__( 'Checked by default', 'openbuilder' ),
				'type'      => Controls_Manager::SWITCHER,
				'condition' => array( 'field_type' => 'acceptance' ),
			)
		);

		// Number fields.
		foreach ( array( 'field_min' => __( 'Min. value', 'openbuilder' ), 'field_max' => __( 'Max. value', 'openbuilder' ) ) as $id => $label ) {
			$r->add_control(
				$id,
				array(
					'label'     => esc_html( $label ),
					'type'      => Controls_Manager::NUMBER,
					'condition' => array( 'field_type' => 'number' ),
				)
			);
		}

		// Date fields.
		foreach ( array( 'min_date' => __( 'Min. date', 'openbuilder' ), 'max_date' => __( 'Max. date', 'openbuilder' ) ) as $id => $label ) {
			$r->add_control(
				$id,
				array(
					'label'          => esc_html( $label ),
					'type'           => Controls_Manager::DATE_TIME,
					'condition'      => array( 'field_type' => 'date' ),
					'label_block'    => false,
					'picker_options' => array( 'enableTime' => false ),
				)
			);
		}
		$r->add_control(
			'use_native_date',
			array(
				'label'     => esc_html__( 'Native browser picker', 'openbuilder' ),
				'type'      => Controls_Manager::SWITCHER,
				'condition' => array( 'field_type' => 'date' ),
			)
		);

		// Time fields.
		$r->add_control(
			'use_native_time',
			array(
				'label'     => esc_html__( 'Native browser picker', 'openbuilder' ),
				'type'      => Controls_Manager::SWITCHER,
				'condition' => array( 'field_type' => 'time' ),
			)
		);

		$r->add_control(
			'field_options',
			array(
				'label'       => esc_html__( 'Options', 'openbuilder' ),
				'type'        => Controls_Manager::TEXTAREA,
				'default'     => '',
				'description' => esc_html__( 'One option per line. Use "Label|value" to store a different value.', 'openbuilder' ),
				'conditions'  => self::type_terms( 'in', array( 'select', 'checkbox', 'radio' ) ),
			)
		);
		$r->add_control(
			'allow_multiple',
			array(
				'label'        => esc_html__( 'Multiple selection', 'openbuilder' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'true',
				'conditions'   => self::type_terms( '==', 'select' ),
			)
		);
		$r->add_control(
			'select_size',
			array(
				'label'      => esc_html__( 'Rows', 'openbuilder' ),
				'type'       => Controls_Manager::NUMBER,
				'min'        => 2,
				'step'       => 1,
				'conditions' => self::type_terms(
					'==',
					'select',
					array(
						array(
							'name'  => 'allow_multiple',
							'value' => 'true',
						),
					)
				),
			)
		);
		$r->add_control(
			'inline_list',
			array(
				'label'        => esc_html__( 'Inline list', 'openbuilder' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'elementor-subgroup-inline',
				'default'      => '',
				'conditions'   => self::type_terms( 'in', array( 'checkbox', 'radio' ) ),
			)
		);
		$r->add_control(
			'field_html',
			array(
				'label'      => esc_html__( 'HTML', 'openbuilder' ),
				'type'       => Controls_Manager::TEXTAREA,
				'dynamic'    => array( 'active' => true ),
				'conditions' => self::type_terms( '==', 'html' ),
			)
		);
		$r->add_responsive_control(
			'width',
			array(
				'label'      => esc_html__( 'Column width', 'openbuilder' ),
				'type'       => Controls_Manager::SELECT,
				'options'    => self::width_options(),
				'default'    => '100',
				'conditions' => self::type_terms( '!in', array( 'hidden', 'recaptcha', 'recaptcha_v3', 'step' ), array( $not_trap ) ),
			)
		);
		$r->add_control(
			'rows',
			array(
				'label'      => esc_html__( 'Rows', 'openbuilder' ),
				'type'       => Controls_Manager::NUMBER,
				'default'    => 4,
				'conditions' => self::type_terms( '==', 'textarea' ),
			)
		);
		$r->add_control(
			'recaptcha_size',
			array(
				'label'      => esc_html__( 'Size', 'openbuilder' ),
				'type'       => Controls_Manager::SELECT,
				'default'    => 'normal',
				'options'    => array(
					'normal'  => esc_html__( 'Normal', 'openbuilder' ),
					'compact' => esc_html__( 'Compact', 'openbuilder' ),
				),
				'conditions' => self::type_terms( '==', 'recaptcha' ),
			)
		);
		$r->add_control(
			'recaptcha_style',
			array(
				'label'      => esc_html__( 'Style', 'openbuilder' ),
				'type'       => Controls_Manager::SELECT,
				'default'    => 'light',
				'options'    => array(
					'light' => esc_html__( 'Light', 'openbuilder' ),
					'dark'  => esc_html__( 'Dark', 'openbuilder' ),
				),
				'conditions' => self::type_terms( '==', 'recaptcha' ),
			)
		);
		$r->add_control(
			'recaptcha_badge',
			array(
				'label'      => esc_html__( 'Badge', 'openbuilder' ),
				'type'       => Controls_Manager::SELECT,
				'default'    => 'bottomright',
				'options'    => array(
					'bottomright' => esc_html__( 'Bottom right', 'openbuilder' ),
					'bottomleft'  => esc_html__( 'Bottom left', 'openbuilder' ),
					'inline'      => esc_html__( 'Inline', 'openbuilder' ),
				),
				'conditions' => self::type_terms( '==', 'recaptcha_v3' ),
			)
		);
		$r->add_control(
			'css_classes',
			array(
				'label'   => esc_html__( 'CSS classes', 'openbuilder' ),
				'type'    => Controls_Manager::HIDDEN,
				'default' => '',
			)
		);

		$r->end_controls_tab();
		$r->start_controls_tab(
			'form_fields_advanced_tab',
			array(
				'label'     => esc_html__( 'Advanced', 'openbuilder' ),
				'condition' => array( 'field_type!' => 'html' ),
			)
		);

		$r->add_control(
			'field_value',
			array(
				'label'      => esc_html__( 'Default value', 'openbuilder' ),
				'type'       => Controls_Manager::TEXT,
				'default'    => '',
				'dynamic'    => array( 'active' => true ),
				'ai'         => array( 'active' => false ),
				'conditions' => self::type_terms( 'in', array( 'text', 'email', 'textarea', 'url', 'tel', 'radio', 'select', 'number', 'date', 'time', 'hidden' ) ),
			)
		);
		$r->add_control(
			'custom_id',
			array(
				'label'       => esc_html__( 'ID', 'openbuilder' ),
				'type'        => Controls_Manager::TEXT,
				'description' => esc_html__( 'Unique on the page. Letters, numbers and underscores only.', 'openbuilder' ),
				'render_type' => 'none',
				'required'    => true,
				'dynamic'     => array( 'active' => true ),
				'ai'          => array( 'active' => false ),
			)
		);
		$r->add_control(
			'shortcode',
			array(
				'label'   => esc_html__( 'Shortcode', 'openbuilder' ),
				'type'    => Controls_Manager::RAW_HTML,
				'classes' => 'forms-field-shortcode',
				'raw'     => '<input class="elementor-form-field-shortcode" value=\'[field id="{{ view.container.settings.get( \'custom_id\' ) }}"]\' readonly />',
			)
		);

		$r->end_controls_tab();
		$r->end_controls_tabs();

		unset( $in_content );
		return $r->get_controls();
	}

	/**
	 * {@inheritdoc}
	 */
	protected function register_controls() {
		$this->register_fields_section();
		$this->register_buttons_section();
		$this->register_actions_sections();
		$this->register_steps_settings_section();
		$this->register_options_section();
		$this->register_form_style_section();
		$this->register_field_style_section();
		$this->register_button_style_section();
		$this->register_messages_style_section();
		$this->register_steps_style_section();
	}

	/**
	 * Fields section.
	 */
	private function register_fields_section() {
		$this->start_controls_section( 'section_form_fields', array( 'label' => esc_html__( 'Form fields', 'openbuilder' ) ) );

		$this->add_control(
			'form_name',
			array(
				'label'   => esc_html__( 'Form name', 'openbuilder' ),
				'type'    => Controls_Manager::TEXT,
				'default' => esc_html__( 'New Form', 'openbuilder' ),
				'dynamic' => array( 'active' => true ),
			)
		);

		$this->add_control(
			'form_fields',
			array(
				'type'        => Module::FIELDS_REPEATER,
				'fields'      => $this->field_controls(),
				'default'     => array(
					array(
						'custom_id'   => 'name',
						'field_type'  => 'text',
						'field_label' => esc_html__( 'Name', 'openbuilder' ),
						'placeholder' => esc_html__( 'Name', 'openbuilder' ),
						'width'       => '100',
						'dynamic'     => array( 'active' => true ),
					),
					array(
						'custom_id'   => 'email',
						'field_type'  => 'email',
						'required'    => 'true',
						'field_label' => esc_html__( 'Email', 'openbuilder' ),
						'placeholder' => esc_html__( 'Email', 'openbuilder' ),
						'width'       => '100',
					),
					array(
						'custom_id'   => 'message',
						'field_type'  => 'textarea',
						'field_label' => esc_html__( 'Message', 'openbuilder' ),
						'placeholder' => esc_html__( 'Message', 'openbuilder' ),
						'width'       => '100',
					),
				),
				'title_field' => '{{{ field_label }}}',
			)
		);

		$this->add_control(
			'input_size',
			array(
				'label'     => esc_html__( 'Input size', 'openbuilder' ),
				'type'      => Controls_Manager::SELECT,
				'options'   => self::get_button_sizes(),
				'default'   => 'sm',
				'separator' => 'before',
			)
		);
		$this->add_control(
			'show_labels',
			array(
				'label'        => esc_html__( 'Label', 'openbuilder' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Show', 'openbuilder' ),
				'label_off'    => esc_html__( 'Hide', 'openbuilder' ),
				'return_value' => 'true',
				'default'      => 'true',
				'separator'    => 'before',
			)
		);
		$this->add_control(
			'mark_required',
			array(
				'label'     => esc_html__( 'Required mark', 'openbuilder' ),
				'type'      => Controls_Manager::SWITCHER,
				'label_on'  => esc_html__( 'Show', 'openbuilder' ),
				'label_off' => esc_html__( 'Hide', 'openbuilder' ),
				'default'   => '',
				'condition' => array( 'show_labels!' => '' ),
			)
		);
		$this->add_control(
			'label_position',
			array(
				'label'     => esc_html__( 'Label position', 'openbuilder' ),
				'type'      => Controls_Manager::HIDDEN,
				'options'   => array(
					'above'  => esc_html__( 'Above', 'openbuilder' ),
					'inline' => esc_html__( 'Inline', 'openbuilder' ),
				),
				'default'   => 'above',
				'condition' => array( 'show_labels!' => '' ),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Buttons section.
	 */
	private function register_buttons_section() {
		$this->start_controls_section( 'section_buttons', array( 'label' => esc_html__( 'Buttons', 'openbuilder' ) ) );

		$this->add_control(
			'button_size',
			array(
				'label'   => esc_html__( 'Size', 'openbuilder' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'sm',
				'options' => self::get_button_sizes(),
			)
		);
		$this->add_responsive_control(
			'button_width',
			array(
				'label'              => esc_html__( 'Column width', 'openbuilder' ),
				'type'               => Controls_Manager::SELECT,
				'options'            => self::width_options(),
				'default'            => '100',
				'frontend_available' => true,
			)
		);
		$this->add_control(
			'heading_steps_buttons',
			array(
				'label'     => esc_html__( 'Step buttons', 'openbuilder' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);
		foreach ( array( 'step_next_label' => __( 'Next', 'openbuilder' ), 'step_previous_label' => __( 'Previous', 'openbuilder' ) ) as $id => $label ) {
			$this->add_control(
				$id,
				array(
					'label'              => esc_html( $label ),
					'type'               => Controls_Manager::TEXT,
					'dynamic'            => array( 'active' => true ),
					'ai'                 => array( 'active' => false ),
					'frontend_available' => true,
					'render_type'        => 'none',
					'default'            => 'step_next_label' === $id ? esc_html__( 'Next', 'openbuilder' ) : esc_html__( 'Previous', 'openbuilder' ),
					'placeholder'        => esc_html( $label ),
				)
			);
		}
		$this->add_control(
			'heading_submit_button',
			array(
				'label' => esc_html__( 'Submit button', 'openbuilder' ),
				'type'  => Controls_Manager::HEADING,
			)
		);
		$this->add_control(
			'button_text',
			array(
				'label'       => esc_html__( 'Submit', 'openbuilder' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => esc_html__( 'Send', 'openbuilder' ),
				'placeholder' => esc_html__( 'Send', 'openbuilder' ),
				'dynamic'     => array( 'active' => true ),
				'ai'          => array( 'active' => false ),
			)
		);
		$this->add_control(
			'selected_button_icon',
			array(
				'label'       => esc_html__( 'Icon', 'openbuilder' ),
				'type'        => Controls_Manager::ICONS,
				'skin'        => 'inline',
				'label_block' => false,
			)
		);

		$start = is_rtl() ? 'right' : 'left';
		$end   = is_rtl() ? 'left' : 'right';
		$this->add_control(
			'button_icon_align',
			array(
				'label'                => esc_html__( 'Icon position', 'openbuilder' ),
				'type'                 => Controls_Manager::CHOOSE,
				'default'              => is_rtl() ? 'row-reverse' : 'row',
				'options'              => array(
					'row'         => array(
						'title' => esc_html__( 'Start', 'openbuilder' ),
						'icon'  => "eicon-h-align-{$start}",
					),
					'row-reverse' => array(
						'title' => esc_html__( 'End', 'openbuilder' ),
						'icon'  => "eicon-h-align-{$end}",
					),
				),
				'selectors_dictionary' => array(
					'left'  => is_rtl() ? 'row-reverse' : 'row',
					'right' => is_rtl() ? 'row' : 'row-reverse',
				),
				'selectors'            => array(
					'{{WRAPPER}} .elementor-button-content-wrapper' => 'flex-direction: {{VALUE}};',
				),
				'condition'            => array(
					'button_text!'                 => '',
					'selected_button_icon[value]!' => '',
				),
			)
		);
		$this->add_control(
			'button_icon_indent',
			array(
				'label'      => esc_html__( 'Icon spacing', 'openbuilder' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', 'rem', 'custom' ),
				'range'      => self::range( 100 ),
				'condition'  => array(
					'button_text!'                 => '',
					'selected_button_icon[value]!' => '',
				),
				'selectors'  => array(
					'{{WRAPPER}} .elementor-button span' => 'gap: {{SIZE}}{{UNIT}};',
				),
			)
		);
		$this->add_control(
			'button_css_id',
			array(
				'label'       => esc_html__( 'Button ID', 'openbuilder' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '',
				'ai'          => array( 'active' => false ),
				'description' => esc_html__( 'Unique on the page. Letters, numbers and underscores only.', 'openbuilder' ),
				'separator'   => 'before',
				'dynamic'     => array( 'active' => true ),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * "Actions after submit" and one section per action.
	 */
	private function register_actions_sections() {
		$this->start_controls_section( 'section_integration', array( 'label' => esc_html__( 'Actions after submit', 'openbuilder' ) ) );

		$actions = Module::instance()->actions()->all();
		$options = array();
		foreach ( $actions as $action ) {
			$options[ $action->get_name() ] = $action->get_label();
		}

		$this->add_control(
			'submit_actions',
			array(
				'label'       => esc_html__( 'Add action', 'openbuilder' ),
				'type'        => Controls_Manager::SELECT2,
				'multiple'    => true,
				'options'     => $options,
				'render_type' => 'none',
				'label_block' => true,
				'default'     => Module::instance()->default_submit_actions(),
				'description' => esc_html__( 'What happens after a visitor sends the form. Each action adds its settings below.', 'openbuilder' ),
			)
		);

		$this->end_controls_section();

		foreach ( $actions as $action ) {
			$action->register_settings_section( $this );
		}
	}

	/**
	 * Steps settings section.
	 */
	private function register_steps_settings_section() {
		$this->start_controls_section(
			'section_steps_settings',
			array(
				'label' => esc_html__( 'Steps', 'openbuilder' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'step_type',
			array(
				'label'              => esc_html__( 'Indicator', 'openbuilder' ),
				'type'               => Controls_Manager::SELECT,
				'frontend_available' => true,
				'render_type'        => 'none',
				'options'            => array(
					'none'         => esc_html__( 'None', 'openbuilder' ),
					'text'         => esc_html__( 'Text', 'openbuilder' ),
					'icon'         => esc_html__( 'Icon', 'openbuilder' ),
					'number'       => esc_html__( 'Number', 'openbuilder' ),
					'progress_bar' => esc_html__( 'Progress bar', 'openbuilder' ),
					'number_text'  => esc_html__( 'Number and text', 'openbuilder' ),
					'icon_text'    => esc_html__( 'Icon and text', 'openbuilder' ),
				),
				'default'            => 'number_text',
			)
		);
		$this->add_control(
			'step_icon_shape',
			array(
				'label'              => esc_html__( 'Shape', 'openbuilder' ),
				'type'               => Controls_Manager::SELECT,
				'frontend_available' => true,
				'render_type'        => 'none',
				'options'            => array(
					'circle'  => esc_html__( 'Circle', 'openbuilder' ),
					'square'  => esc_html__( 'Square', 'openbuilder' ),
					'rounded' => esc_html__( 'Rounded', 'openbuilder' ),
					'none'    => esc_html__( 'None', 'openbuilder' ),
				),
				'default'            => 'circle',
				'conditions'         => array(
					'terms' => array(
						array(
							'name'     => 'step_type',
							'operator' => '!in',
							'value'    => array( 'progress_bar', 'text' ),
						),
					),
				),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Additional options section.
	 */
	private function register_options_section() {
		$this->start_controls_section(
			'section_form_options',
			array(
				'label' => esc_html__( 'Additional options', 'openbuilder' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'form_id',
			array(
				'label'       => esc_html__( 'Form ID', 'openbuilder' ),
				'type'        => Controls_Manager::TEXT,
				'ai'          => array( 'active' => false ),
				'placeholder' => 'new_form_id',
				'description' => esc_html__( 'Unique on the page. Letters, numbers and underscores only.', 'openbuilder' ),
				'separator'   => 'after',
				'dynamic'     => array( 'active' => true ),
			)
		);
		$this->add_control(
			'form_validation',
			array(
				'label'   => esc_html__( 'Validation', 'openbuilder' ),
				'type'    => Controls_Manager::SELECT,
				'options' => array(
					''       => esc_html__( 'Browser default', 'openbuilder' ),
					'custom' => esc_html__( 'Custom', 'openbuilder' ),
				),
				'default' => '',
			)
		);
		$this->add_control(
			'custom_messages',
			array(
				'label'       => esc_html__( 'Custom messages', 'openbuilder' ),
				'type'        => Controls_Manager::SWITCHER,
				'default'     => '',
				'separator'   => 'before',
				'render_type' => 'none',
			)
		);

		$messages = Ajax_Handler::get_default_messages();
		$labels   = array(
			'success_message'        => array( Ajax_Handler::SUCCESS, __( 'Success message', 'openbuilder' ) ),
			'error_message'          => array( Ajax_Handler::ERROR, __( 'Form error', 'openbuilder' ) ),
			'server_message'         => array( Ajax_Handler::SERVER_ERROR, __( 'Server error', 'openbuilder' ) ),
			'invalid_message'        => array( Ajax_Handler::INVALID_FORM, __( 'Invalid form', 'openbuilder' ) ),
			'required_field_message' => array( Ajax_Handler::FIELD_REQUIRED, __( 'Required field', 'openbuilder' ) ),
		);
		foreach ( $labels as $id => $info ) {
			$condition = array( 'custom_messages!' => '' );
			if ( 'required_field_message' === $id ) {
				$condition['form_validation'] = 'custom';
			}
			$this->add_control(
				$id,
				array(
					'label'       => esc_html( $info[1] ),
					'type'        => Controls_Manager::TEXT,
					'default'     => $messages[ $info[0] ],
					'placeholder' => $messages[ $info[0] ],
					'label_block' => true,
					'condition'   => $condition,
					'render_type' => 'none',
					'dynamic'     => array( 'active' => true ),
				)
			);
		}

		$this->end_controls_section();
	}

	/**
	 * Form style section.
	 */
	private function register_form_style_section() {
		$this->start_controls_section(
			'section_form_style',
			array(
				'label' => esc_html__( 'Form', 'openbuilder' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'column_gap',
			array(
				'label'      => esc_html__( 'Columns gap', 'openbuilder' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', 'rem', 'custom' ),
				'default'    => array( 'size' => 10 ),
				'range'      => self::range( 60 ),
				'selectors'  => array(
					'{{WRAPPER}} .elementor-field-group'         => 'padding-right: calc( {{SIZE}}{{UNIT}}/2 ); padding-left: calc( {{SIZE}}{{UNIT}}/2 );',
					'{{WRAPPER}} .elementor-form-fields-wrapper' => 'margin-left: calc( -{{SIZE}}{{UNIT}}/2 ); margin-right: calc( -{{SIZE}}{{UNIT}}/2 );',
				),
			)
		);
		$this->add_control(
			'row_gap',
			array(
				'label'      => esc_html__( 'Rows gap', 'openbuilder' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', 'rem', 'custom' ),
				'default'    => array( 'size' => 10 ),
				'range'      => self::range( 60 ),
				'selectors'  => array(
					'{{WRAPPER}} .elementor-field-group' => 'margin-bottom: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .elementor-field-group.recaptcha_v3-bottomleft, {{WRAPPER}} .elementor-field-group.recaptcha_v3-bottomright' => 'margin-bottom: 0;',
					'{{WRAPPER}} .elementor-form-fields-wrapper' => 'margin-bottom: -{{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'heading_label',
			array(
				'label'     => esc_html__( 'Label', 'openbuilder' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);
		$this->add_control(
			'label_spacing',
			array(
				'label'      => esc_html__( 'Spacing', 'openbuilder' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', 'rem', 'custom' ),
				'default'    => array( 'size' => 0 ),
				'range'      => self::range( 60 ),
				'selectors'  => array(
					'body.rtl {{WRAPPER}} .elementor-labels-inline .elementor-field-group > label' => 'padding-left: {{SIZE}}{{UNIT}};',
					'body:not(.rtl) {{WRAPPER}} .elementor-labels-inline .elementor-field-group > label' => 'padding-right: {{SIZE}}{{UNIT}};',
					'body {{WRAPPER}} .elementor-labels-above .elementor-field-group > label' => 'padding-bottom: {{SIZE}}{{UNIT}};',
				),
			)
		);
		$this->add_control(
			'label_color',
			array(
				'label'     => esc_html__( 'Text color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .elementor-field-group > label, {{WRAPPER}} .elementor-field-subgroup label' => 'color: {{VALUE}};',
				),
				'global'    => array( 'default' => Global_Colors::COLOR_TEXT ),
			)
		);
		$this->add_control(
			'mark_required_color',
			array(
				'label'     => esc_html__( 'Mark color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => array(
					'{{WRAPPER}} .elementor-mark-required .elementor-field-label:after' => 'color: {{COLOR}};',
				),
				'condition' => array( 'mark_required' => 'yes' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'label_typography',
				'selector' => '{{WRAPPER}} .elementor-field-group > label',
				'global'   => array( 'default' => Global_Typography::TYPOGRAPHY_TEXT ),
			)
		);

		$this->add_control(
			'heading_html',
			array(
				'label'     => esc_html__( 'HTML field', 'openbuilder' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);
		$this->add_control(
			'html_spacing',
			array(
				'label'      => esc_html__( 'Spacing', 'openbuilder' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', 'rem', 'custom' ),
				'default'    => array( 'size' => 0 ),
				'range'      => self::range( 60 ),
				'selectors'  => array(
					'{{WRAPPER}} .elementor-field-type-html' => 'padding-bottom: {{SIZE}}{{UNIT}};',
				),
			)
		);
		$this->add_control(
			'html_color',
			array(
				'label'     => esc_html__( 'Color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .elementor-field-type-html' => 'color: {{VALUE}};',
				),
				'global'    => array( 'default' => Global_Colors::COLOR_TEXT ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'html_typography',
				'selector' => '{{WRAPPER}} .elementor-field-type-html',
				'global'   => array( 'default' => Global_Typography::TYPOGRAPHY_TEXT ),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Field style section. Shared with the login widget.
	 *
	 * @param Widget_Base $widget Widget.
	 */
	public static function add_field_style_controls( $widget ) {
		$field     = '{{WRAPPER}} .elementor-field-group .elementor-field:not(.elementor-select-wrapper)';
		$select    = '{{WRAPPER}} .elementor-field-group .elementor-select-wrapper select';
		$dimension = '{{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};';

		$widget->add_control(
			'field_text_color',
			array(
				'label'     => esc_html__( 'Text color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .elementor-field-group .elementor-field' => 'color: {{VALUE}};',
				),
				'global'    => array( 'default' => Global_Colors::COLOR_TEXT ),
			)
		);
		$widget->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'field_typography',
				'selector' => '{{WRAPPER}} .elementor-field-group .elementor-field, {{WRAPPER}} .elementor-field-subgroup label',
				'global'   => array( 'default' => Global_Typography::TYPOGRAPHY_TEXT ),
			)
		);
		$widget->add_control(
			'field_background_color',
			array(
				'label'     => esc_html__( 'Background color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array(
					$field  => 'background-color: {{VALUE}};',
					$select => 'background-color: {{VALUE}};',
				),
				'separator' => 'before',
			)
		);
		$widget->add_control(
			'field_border_color',
			array(
				'label'     => esc_html__( 'Border color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					$field  => 'border-color: {{VALUE}};',
					$select => 'border-color: {{VALUE}};',
					'{{WRAPPER}} .elementor-field-group .elementor-select-wrapper::before' => 'color: {{VALUE}};',
				),
				'separator' => 'before',
			)
		);
		$widget->add_control(
			'field_border_width',
			array(
				'label'       => esc_html__( 'Border width', 'openbuilder' ),
				'type'        => Controls_Manager::DIMENSIONS,
				'placeholder' => '1',
				'size_units'  => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
				'selectors'   => array(
					$field  => 'border-width: ' . $dimension,
					$select => 'border-width: ' . $dimension,
				),
			)
		);
		$widget->add_control(
			'field_border_radius',
			array(
				'label'      => esc_html__( 'Border radius', 'openbuilder' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
				'selectors'  => array(
					$field  => 'border-radius: ' . $dimension,
					$select => 'border-radius: ' . $dimension,
				),
			)
		);
	}

	/**
	 * Field style section.
	 */
	private function register_field_style_section() {
		$this->start_controls_section(
			'section_field_style',
			array(
				'label' => esc_html__( 'Field', 'openbuilder' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		self::add_field_style_controls( $this );
		$this->end_controls_section();
	}

	/**
	 * Adds a color control.
	 *
	 * @param string $id        Control ID.
	 * @param string $label     Label.
	 * @param array  $selectors Selectors.
	 * @param array  $extra     Extra arguments.
	 */
	private function color( $id, $label, $selectors, $extra = array() ) {
		$this->add_control(
			$id,
			array_merge(
				array(
					'label'     => $label,
					'type'      => Controls_Manager::COLOR,
					'selectors' => $selectors,
				),
				$extra
			)
		);
	}

	/**
	 * Button style section.
	 */
	private function register_button_style_section() {
		$this->start_controls_section(
			'section_button_style',
			array(
				'label' => esc_html__( 'Buttons', 'openbuilder' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$start = is_rtl() ? 'right' : 'left';
		$end   = is_rtl() ? 'left' : 'right';

		$this->add_responsive_control(
			'button_align',
			array(
				'label'        => esc_html__( 'Position', 'openbuilder' ),
				'type'         => Controls_Manager::CHOOSE,
				'options'      => array(
					'start'   => array(
						'title' => esc_html__( 'Left', 'openbuilder' ),
						'icon'  => 'eicon-h-align-left',
					),
					'center'  => array(
						'title' => esc_html__( 'Center', 'openbuilder' ),
						'icon'  => 'eicon-h-align-center',
					),
					'end'     => array(
						'title' => esc_html__( 'Right', 'openbuilder' ),
						'icon'  => 'eicon-h-align-right',
					),
					'stretch' => array(
						'title' => esc_html__( 'Stretch', 'openbuilder' ),
						'icon'  => 'eicon-h-align-stretch',
					),
				),
				'default'      => 'stretch',
				'prefix_class' => 'elementor%s-button-align-',
			)
		);
		$this->add_responsive_control(
			'button_content_align',
			array(
				'label'     => esc_html__( 'Alignment', 'openbuilder' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'start'         => array(
						'title' => esc_html__( 'Start', 'openbuilder' ),
						'icon'  => "eicon-text-align-{$start}",
					),
					'center'        => array(
						'title' => esc_html__( 'Center', 'openbuilder' ),
						'icon'  => 'eicon-text-align-center',
					),
					'end'           => array(
						'title' => esc_html__( 'End', 'openbuilder' ),
						'icon'  => "eicon-text-align-{$end}",
					),
					'space-between' => array(
						'title' => esc_html__( 'Space between', 'openbuilder' ),
						'icon'  => 'eicon-text-align-justify',
					),
				),
				'default'   => '',
				'selectors' => array(
					'{{WRAPPER}} .elementor-button span' => 'justify-content: {{VALUE}};',
				),
				'condition' => array( 'button_align' => 'stretch' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'button_typography',
				'global'   => array( 'default' => Global_Typography::TYPOGRAPHY_ACCENT ),
				'selector' => '{{WRAPPER}} .elementor-button',
			)
		);
		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'button_border',
				'selector' => '{{WRAPPER}} .elementor-button',
				'exclude'  => array( 'color' ),
			)
		);

		$next     = '{{WRAPPER}} .e-form__buttons__wrapper__button-next';
		$submit   = '{{WRAPPER}} .elementor-button[type="submit"]';
		$previous = '{{WRAPPER}} .e-form__buttons__wrapper__button-previous';
		$border   = array( 'button_border_border!' => '' );

		$this->start_controls_tabs( 'tabs_button_style' );

		$this->start_controls_tab( 'tab_button_normal', array( 'label' => esc_html__( 'Normal', 'openbuilder' ) ) );
		$this->add_control(
			'heading_next_submit_button',
			array(
				'label' => esc_html__( 'Next and submit buttons', 'openbuilder' ),
				'type'  => Controls_Manager::HEADING,
			)
		);
		$this->color(
			'button_background_color',
			esc_html__( 'Background color', 'openbuilder' ),
			array(
				$next   => 'background-color: {{VALUE}};',
				$submit => 'background-color: {{VALUE}};',
			),
			array( 'global' => array( 'default' => Global_Colors::COLOR_ACCENT ) )
		);
		$this->color(
			'button_text_color',
			esc_html__( 'Text color', 'openbuilder' ),
			array(
				$next              => 'color: {{VALUE}};',
				$submit            => 'color: {{VALUE}};',
				$submit . ' svg *' => 'fill: {{VALUE}};',
			),
			array( 'default' => '#ffffff' )
		);
		$this->color(
			'button_border_color',
			esc_html__( 'Border color', 'openbuilder' ),
			array(
				$next   => 'border-color: {{VALUE}};',
				$submit => 'border-color: {{VALUE}};',
			),
			array(
				'default'   => '',
				'condition' => $border,
			)
		);
		$this->add_control(
			'heading_previous_button',
			array(
				'label' => esc_html__( 'Previous button', 'openbuilder' ),
				'type'  => Controls_Manager::HEADING,
			)
		);
		$this->color(
			'previous_button_background_color',
			esc_html__( 'Background color', 'openbuilder' ),
			array( $previous => 'background-color: {{VALUE}};' ),
			array( 'global' => array( 'default' => Global_Colors::COLOR_ACCENT ) )
		);
		$this->color( 'previous_button_text_color', esc_html__( 'Text color', 'openbuilder' ), array( $previous => 'color: {{VALUE}};' ), array( 'default' => '#ffffff' ) );
		$this->color(
			'previous_button_border_color',
			esc_html__( 'Border color', 'openbuilder' ),
			array( $previous => 'border-color: {{VALUE}};' ),
			array(
				'default'   => '',
				'condition' => $border,
			)
		);
		$this->end_controls_tab();

		$this->start_controls_tab( 'tab_button_hover', array( 'label' => esc_html__( 'Hover', 'openbuilder' ) ) );
		$this->add_control(
			'heading_next_submit_button_hover',
			array(
				'label' => esc_html__( 'Next and submit buttons', 'openbuilder' ),
				'type'  => Controls_Manager::HEADING,
			)
		);
		$this->color(
			'button_background_hover_color',
			esc_html__( 'Background color', 'openbuilder' ),
			array(
				$next . ':hover'   => 'background-color: {{VALUE}};',
				$submit . ':hover' => 'background-color: {{VALUE}};',
			),
			array( 'default' => '' )
		);
		$this->color(
			'button_hover_color',
			esc_html__( 'Text color', 'openbuilder' ),
			array(
				$next . ':hover'         => 'color: {{VALUE}};',
				$submit . ':hover'       => 'color: {{VALUE}};',
				$submit . ':hover svg *' => 'fill: {{VALUE}};',
			),
			array( 'default' => '#ffffff' )
		);
		$this->color(
			'button_hover_border_color',
			esc_html__( 'Border color', 'openbuilder' ),
			array(
				$next . ':hover'   => 'border-color: {{VALUE}};',
				$submit . ':hover' => 'border-color: {{VALUE}};',
			),
			array(
				'default'   => '',
				'condition' => $border,
			)
		);
		$this->add_control(
			'heading_previous_button_hover',
			array(
				'label' => esc_html__( 'Previous button', 'openbuilder' ),
				'type'  => Controls_Manager::HEADING,
			)
		);
		$this->color( 'previous_button_background_color_hover', esc_html__( 'Background color', 'openbuilder' ), array( $previous . ':hover' => 'background-color: {{VALUE}};' ), array( 'default' => '' ) );
		$this->color( 'previous_button_text_color_hover', esc_html__( 'Text color', 'openbuilder' ), array( $previous . ':hover' => 'color: {{VALUE}};' ), array( 'default' => '#ffffff' ) );
		$this->color(
			'previous_button_border_color_hover',
			esc_html__( 'Border color', 'openbuilder' ),
			array( $previous . ':hover' => 'border-color: {{VALUE}};' ),
			array(
				'default'   => '',
				'condition' => $border,
			)
		);
		$this->add_control(
			'hover_transition_duration',
			array(
				'label'      => esc_html__( 'Transition duration', 'openbuilder' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 's', 'ms', 'custom' ),
				'default'    => array( 'unit' => 'ms' ),
				'selectors'  => array(
					$previous          => 'transition-duration: {{SIZE}}{{UNIT}};',
					$next              => 'transition-duration: {{SIZE}}{{UNIT}};',
					$submit . ' svg *' => 'transition-duration: {{SIZE}}{{UNIT}};',
					$submit            => 'transition-duration: {{SIZE}}{{UNIT}};',
				),
			)
		);
		$this->add_control(
			'button_hover_animation',
			array(
				'label' => esc_html__( 'Animation', 'openbuilder' ),
				'type'  => Controls_Manager::HOVER_ANIMATION,
			)
		);
		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_control(
			'button_border_radius',
			array(
				'label'      => esc_html__( 'Border radius', 'openbuilder' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
				'selectors'  => array(
					'{{WRAPPER}} .elementor-button' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
				'separator'  => 'before',
			)
		);
		$this->add_control(
			'button_text_padding',
			array(
				'label'      => esc_html__( 'Text padding', 'openbuilder' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
				'selectors'  => array(
					'{{WRAPPER}} .elementor-button' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Messages style section.
	 */
	private function register_messages_style_section() {
		$this->start_controls_section(
			'section_messages_style',
			array(
				'label' => esc_html__( 'Messages', 'openbuilder' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'message_typography',
				'global'   => array( 'default' => Global_Typography::TYPOGRAPHY_TEXT ),
				'selector' => '{{WRAPPER}} .elementor-message',
			)
		);
		$this->color( 'success_message_color', esc_html__( 'Success message color', 'openbuilder' ), array( '{{WRAPPER}} .elementor-message.elementor-message-success' => 'color: {{COLOR}};' ) );
		$this->color( 'error_message_color', esc_html__( 'Error message color', 'openbuilder' ), array( '{{WRAPPER}} .elementor-message.elementor-message-danger' => 'color: {{COLOR}};' ) );
		$this->color( 'inline_message_color', esc_html__( 'Inline message color', 'openbuilder' ), array( '{{WRAPPER}} .elementor-message.elementor-help-inline' => 'color: {{COLOR}};' ) );

		$this->end_controls_section();
	}

	/**
	 * Adds a slider bound to a CSS variable on the wrapper.
	 *
	 * @param string $id       Control ID.
	 * @param string $label    Label.
	 * @param string $variable CSS custom property.
	 * @param array  $units    Size units.
	 * @param int    $default  Default size.
	 * @param array  $extra    Extra arguments.
	 */
	private function variable_slider( $id, $label, $variable, $units, $default, $extra = array() ) {
		$this->add_responsive_control(
			$id,
			array_merge(
				array(
					'label'      => $label,
					'type'       => Controls_Manager::SLIDER,
					'size_units' => $units,
					'default'    => array( 'size' => $default ),
					'range'      => self::range( 100 ),
					'selectors'  => array(
						'{{WRAPPER}}' => $variable . ': {{SIZE}}{{UNIT}}',
					),
				),
				$extra
			)
		);
	}

	/**
	 * Steps style section.
	 */
	private function register_steps_style_section() {
		$this->start_controls_section(
			'section_steps_style',
			array(
				'label' => esc_html__( 'Steps', 'openbuilder' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'       => 'steps_typography',
				'global'     => array( 'default' => Global_Typography::TYPOGRAPHY_ACCENT ),
				'selector'   => '{{WRAPPER}} .e-form__indicators__indicator, {{WRAPPER}} .e-form__indicators__indicator__label',
				'conditions' => array(
					'terms' => array(
						array(
							'name'     => 'step_type',
							'operator' => '!in',
							'value'    => array( 'icon', 'progress_bar' ),
						),
					),
				),
			)
		);

		$this->variable_slider( 'steps_gap', esc_html__( 'Spacing', 'openbuilder' ), '--e-form-steps-indicators-spacing', array( 'px', 'em', 'rem', 'custom' ), 20 );
		$this->variable_slider(
			'steps_icon_size',
			esc_html__( 'Icon size', 'openbuilder' ),
			'--e-form-steps-indicator-icon-size',
			array( 'px', 'em', 'rem', 'custom' ),
			15,
			array(
				'conditions' => array(
					'terms' => array(
						array(
							'name'     => 'step_type',
							'operator' => 'in',
							'value'    => array( 'icon', 'icon_text' ),
						),
					),
				),
			)
		);
		$this->variable_slider(
			'steps_padding',
			esc_html__( 'Padding', 'openbuilder' ),
			'--e-form-steps-indicator-padding',
			array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			30,
			array(
				'conditions' => array(
					'terms' => array(
						array(
							'name'     => 'step_type',
							'operator' => '!in',
							'value'    => array( 'text', 'progress_bar' ),
						),
					),
				),
			)
		);

		$this->start_controls_tabs( 'steps_state', array( 'condition' => array( 'step_type!' => 'progress_bar' ) ) );
		$states = array(
			'inactive'  => array( __( 'Inactive', 'openbuilder' ), Global_Colors::COLOR_TEXT ),
			'active'    => array( __( 'Active', 'openbuilder' ), Global_Colors::COLOR_ACCENT ),
			'completed' => array( __( 'Completed', 'openbuilder' ), Global_Colors::COLOR_ACCENT ),
		);
		foreach ( $states as $state => $info ) {
			$this->start_controls_tab( 'tab_steps_state_' . $state, array( 'label' => esc_html( $info[0] ) ) );
			$this->color(
				'step_' . $state . '_primary_color',
				esc_html__( 'Primary color', 'openbuilder' ),
				array( '{{WRAPPER}}' => '--e-form-steps-indicator-' . $state . '-primary-color: {{VALUE}};' ),
				array( 'global' => array( 'default' => $info[1] ) )
			);
			$extra = array( 'default' => '#ffffff' );
			if ( 'completed' === $state ) {
				$extra['condition'] = array( 'step_icon_shape!' => 'none' );
			}
			$this->color(
				'step_' . $state . '_secondary_color',
				esc_html__( 'Secondary color', 'openbuilder' ),
				array( '{{WRAPPER}}' => '--e-form-steps-indicator-' . $state . '-secondary-color: {{VALUE}};' ),
				$extra
			);
			$this->end_controls_tab();
		}
		$this->end_controls_tabs();

		$not_bar = array( 'step_type!' => 'progress_bar' );
		$is_bar  = array( 'step_type' => 'progress_bar' );

		$this->variable_slider(
			'step_divider_width',
			esc_html__( 'Divider width', 'openbuilder' ),
			'--e-form-steps-divider-width',
			array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			1,
			array(
				'separator' => 'before',
				'condition' => $not_bar,
			)
		);
		$this->variable_slider( 'step_divider_gap', esc_html__( 'Divider gap', 'openbuilder' ), '--e-form-steps-divider-gap', array( 'px', '%', 'em', 'rem', 'custom' ), 10, array( 'condition' => $not_bar ) );

		$this->color(
			'step_progress_bar_color',
			esc_html__( 'Color', 'openbuilder' ),
			array( '{{WRAPPER}}' => '--e-form-steps-indicator-progress-color: {{VALUE}};' ),
			array(
				'global'    => array( 'default' => Global_Colors::COLOR_ACCENT ),
				'condition' => $is_bar,
			)
		);
		$this->color(
			'step_progress_bar_background_color',
			esc_html__( 'Background color', 'openbuilder' ),
			array( '{{WRAPPER}}' => '--e-form-steps-indicator-progress-background-color: {{VALUE}};' ),
			array(
				'global'    => array( 'default' => Global_Colors::COLOR_TEXT ),
				'condition' => $is_bar,
			)
		);
		$this->variable_slider( 'step_progress_bar_height', esc_html__( 'Height', 'openbuilder' ), '--e-form-steps-indicator-progress-height', array( 'px', 'em', 'rem', 'vh', 'custom' ), 20, array( 'condition' => $is_bar ) );
		$this->add_control(
			'step_progress_bar_border_radius',
			array(
				'label'      => esc_html__( 'Border radius', 'openbuilder' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
				'default'    => array( 'size' => 0 ),
				'range'      => self::range( 100 ),
				'condition'  => $is_bar,
				'selectors'  => array(
					'{{WRAPPER}}' => '--e-form-steps-indicator-progress-border-radius: {{SIZE}}{{UNIT}}',
				),
			)
		);
		$this->add_control(
			'step_progress_bar_percentage_heading',
			array(
				'label'     => esc_html__( 'Percentage', 'openbuilder' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
				'condition' => $is_bar,
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'      => 'step_progress_bar_percentage__typography',
				'global'    => array( 'default' => Global_Typography::TYPOGRAPHY_ACCENT ),
				'selector'  => '{{WRAPPER}} .e-form__indicators__indicator__progress__meter',
				'condition' => $is_bar,
			)
		);
		$this->color(
			'step_progress_bar_percentage_color',
			esc_html__( 'Color', 'openbuilder' ),
			array( '{{WRAPPER}}' => '--e-form-steps-indicator-progress-meter-color: {{VALUE}};' ),
			array(
				'global'    => array( 'default' => Global_Colors::COLOR_TEXT ),
				'condition' => $is_bar,
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Prints the submit button icon, with the Font Awesome 4 fallback.
	 *
	 * @param array $settings Settings.
	 */
	private function render_button_icon( $settings ) {
		$migrated = isset( $settings['__fa4_migrated']['selected_button_icon'] );
		$is_new   = empty( $settings['button_icon'] ) && Icons_Manager::is_migration_allowed();

		if ( $is_new || $migrated ) {
			Icons_Manager::render_icon( $settings['selected_button_icon'], array( 'aria-hidden' => 'true' ) );
		} else {
			echo '<i class="' . esc_attr( $settings['button_icon'] ) . '" aria-hidden="true"></i>';
		}
	}

	/**
	 * Title of the current page, sent with the form.
	 *
	 * @return string
	 */
	private static function referer_title() {
		$title = trim( wp_title( '', false ) );
		if ( ! $title && is_home() ) {
			$title = get_option( 'blogname' );
		}
		return $title;
	}

	/**
	 * {@inheritdoc}
	 */
	protected function render() {
		$settings = $this->get_settings_for_display();

		if ( ! \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
			/** Fires before a form renders on the front end. */
			do_action( 'openbuilder/forms/pre_render', $settings, $this );
		}

		$this->add_render_attribute(
			array(
				'wrapper'                => array( 'class' => array( 'elementor-form-fields-wrapper', 'elementor-labels-' . $settings['label_position'] ) ),
				'submit-group'           => array( 'class' => array( 'elementor-field-group', 'elementor-column', 'elementor-field-type-submit' ) ),
				'button'                 => array(
					'class' => 'elementor-button',
					'type'  => 'submit',
				),
				'button-content-wrapper' => array( 'class' => 'elementor-button-content-wrapper' ),
				'button-icon'            => array( 'class' => 'elementor-button-icon' ),
				'button-text'            => array( 'class' => 'elementor-button-text' ),
			)
		);

		$button_width = empty( $settings['button_width'] ) ? '100' : $settings['button_width'];
		$this->add_render_attribute( 'submit-group', 'class', 'elementor-col-' . $button_width . ' e-form__buttons' );
		if ( ! empty( $settings['button_width_tablet'] ) ) {
			$this->add_render_attribute( 'submit-group', 'class', 'elementor-md-' . $settings['button_width_tablet'] );
		}
		if ( ! empty( $settings['button_width_mobile'] ) ) {
			$this->add_render_attribute( 'submit-group', 'class', 'elementor-sm-' . $settings['button_width_mobile'] );
		}
		if ( ! empty( $settings['button_size'] ) ) {
			$this->add_render_attribute( 'button', 'class', 'elementor-size-' . $settings['button_size'] );
		}
		if ( ! empty( $settings['button_type'] ) ) {
			$this->add_render_attribute( 'button', 'class', 'elementor-button-' . $settings['button_type'] );
		}
		if ( $settings['button_hover_animation'] ) {
			$this->add_render_attribute( 'button', 'class', 'elementor-animation-' . $settings['button_hover_animation'] );
		}
		if ( ! empty( $settings['form_id'] ) ) {
			$this->add_render_attribute( 'form', 'id', $settings['form_id'] );
		}
		if ( ! empty( $settings['form_name'] ) ) {
			$this->add_render_attribute( 'form', 'name', $settings['form_name'] );
			$this->add_render_attribute( 'form', 'aria-label', $settings['form_name'] );
		}
		if ( 'custom' === $settings['form_validation'] ) {
			$this->add_render_attribute( 'form', 'novalidate' );
		}
		if ( ! empty( $settings['button_css_id'] ) ) {
			$this->add_render_attribute( 'button', 'id', $settings['button_css_id'] );
		}

		$post_id = Module::current_post_id();
		?>
		<form class="elementor-form" method="post" <?php $this->print_render_attribute_string( 'form' ); ?>>
			<input type="hidden" name="post_id" value="<?php echo (int) $post_id; ?>"/>
			<input type="hidden" name="form_id" value="<?php echo esc_attr( $this->get_id() ); ?>"/>
			<input type="hidden" name="referer_title" value="<?php echo esc_attr( self::referer_title() ); ?>" />

			<?php if ( is_singular() ) { ?>
				<input type="hidden" name="queried_id" value="<?php echo (int) get_the_ID(); ?>"/>
			<?php } ?>

			<div <?php $this->print_render_attribute_string( 'wrapper' ); ?>>
				<?php
				foreach ( $settings['form_fields'] as $index => $item ) :
					$item['input_size'] = $settings['input_size'];
					$this->form_fields_render_attributes( $index, $settings, $item );

					$type = $item['field_type'];
					foreach ( Module::instance()->fields() as $handler ) {
						$item = $handler->filter_item( $item, $index, $this );
					}
					/** Lets add-ons adjust a field before it renders. */
					$item = apply_filters( 'openbuilder/forms/render/item', $item, $index, $this );
					$item = apply_filters( "openbuilder/forms/render/item/{$type}", $item, $index, $this );
					$item = \OpenBuilder\Compat\ProHooks::filter( "elementor_pro/forms/render/item/{$type}", $item, $index, $this );

					$print_label = ! in_array( $item['field_type'], array( 'hidden', 'html', 'step' ), true );
					?>
				<div <?php $this->print_render_attribute_string( 'field-group' . $index ); ?>>
					<?php
					if ( $print_label && $item['field_label'] ) {
						?>
							<label <?php $this->print_render_attribute_string( 'label' . $index ); ?>>
								<?php echo $item['field_label']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- label HTML is allowed, like the saved behaviour. ?>
							</label>
						<?php
					}

					$this->render_field( $item, $index );
					?>
				</div>
				<?php endforeach; ?>
				<div <?php $this->print_render_attribute_string( 'submit-group' ); ?>>
					<button <?php $this->print_render_attribute_string( 'button' ); ?>>
						<span <?php $this->print_render_attribute_string( 'button-content-wrapper' ); ?>>
							<?php if ( ! empty( $settings['button_icon'] ) || ! empty( $settings['selected_button_icon']['value'] ) ) : ?>
								<span <?php $this->print_render_attribute_string( 'button-icon' ); ?>>
									<?php $this->render_button_icon( $settings ); ?>
									<?php if ( empty( $settings['button_text'] ) ) : ?>
										<span class="elementor-screen-only"><?php echo esc_html__( 'Submit', 'openbuilder' ); ?></span>
									<?php endif; ?>
								</span>
							<?php endif; ?>
							<?php if ( ! empty( $settings['button_text'] ) ) : ?>
								<span <?php $this->print_render_attribute_string( 'button-text' ); ?>><?php echo wp_kses_post( $settings['button_text'] ); ?></span>
							<?php endif; ?>
						</span>
					</button>
				</div>
			</div>
		</form>
		<?php
	}

	/**
	 * Prints the control of one field.
	 *
	 * @param array $item  Field.
	 * @param int   $index Field index.
	 */
	private function render_field( $item, $index ) {
		// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- builders escape attributes.
		switch ( $item['field_type'] ) {
			case 'html':
				echo do_shortcode( $item['field_html'] );
				break;
			case 'textarea':
				echo $this->make_textarea_field( $item, $index );
				break;
			case 'select':
				echo $this->make_select_field( $item, $index );
				break;
			case 'radio':
			case 'checkbox':
				echo $this->make_radio_checkbox_field( $item, $index, $item['field_type'] );
				break;
			case 'text':
			case 'email':
			case 'url':
			case 'password':
			case 'hidden':
			case 'search':
				$this->add_render_attribute( 'input' . $index, 'class', 'elementor-field-textual' );
				echo "\n\t\t\t\t\t\t\t\t<input size=\"1\" " . $this->get_render_attribute_string( 'input' . $index ) . ">\n\t\t\t\t\t\t\t";
				break;
			default:
				$type    = $item['field_type'];
				$handler = Module::instance()->field( $type );
				if ( $handler ) {
					$handler->enqueue_assets();
					$handler->render( $item, $index, $this );
				}
				/** Lets add-ons render their own field types. */
				do_action( "openbuilder/forms/render_field/{$type}", $item, $index, $this );
				\OpenBuilder\Compat\ProHooks::fire( "elementor_pro/forms/render_field/{$type}", $item, $index, $this );
		}
		// phpcs:enable
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_group_name() {
		return 'forms';
	}
}
