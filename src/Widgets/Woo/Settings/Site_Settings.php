<?php
/**
 * Store tab of the site settings (kit): store pages and notice styles.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Woo\Settings;

use Elementor\Controls_Manager;
use Elementor\Core\Base\Document;
use Elementor\Core\Kits\Documents\Tabs\Tab_Base;
use Elementor\Group_Control_Background;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Text_Shadow;
use Elementor\Group_Control_Typography;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Setting keys and selectors follow the saved kit data, so kits keep
 * their notice styles.
 */
class Site_Settings extends Tab_Base {

	/**
	 * Kit setting => store option it mirrors.
	 */
	const PAGE_OPTIONS = array(
		'woocommerce_cart_page_id'             => 'woocommerce_cart_page_id',
		'woocommerce_checkout_page_id'         => 'woocommerce_checkout_page_id',
		'woocommerce_myaccount_page_id'        => 'woocommerce_myaccount_page_id',
		'woocommerce_terms_page_id'            => 'woocommerce_terms_page_id',
		'woocommerce_purchase_summary_page_id' => 'elementor_woocommerce_purchase_summary_page_id',
		'woocommerce_shop_page_id'             => 'woocommerce_shop_page_id',
	);

	/**
	 * Tab id.
	 *
	 * @return string
	 */
	public function get_id() {
		return 'settings-woocommerce';
	}

	/**
	 * Tab title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'WooCommerce', 'openbuilder' );
	}

	/**
	 * Tab icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-woo-settings';
	}

	/**
	 * Tab group.
	 *
	 * @return string
	 */
	public function get_group() {
		return 'settings';
	}

	/**
	 * No help link.
	 *
	 * @return string
	 */
	public function get_help_url() {
		return '';
	}

	/**
	 * Controls of the tab.
	 */
	protected function register_tab_controls() {
		$this->start_controls_section(
			'section_woocommerce_pages',
			array(
				'label' => __( 'Store pages', 'openbuilder' ),
				'tab'   => $this->get_id(),
			)
		);
		$this->add_page_controls();
		$this->end_controls_section();

		$this->start_controls_section(
			'section_woocommerce_notices',
			array(
				'label' => __( 'Notices', 'openbuilder' ),
				'tab'   => $this->get_id(),
			)
		);
		$this->add_control(
			'woocommerce_notices_intro',
			array(
				'raw'             => __( 'Pick the store notice types to style for your visitors.', 'openbuilder' ),
				'type'            => Controls_Manager::RAW_HTML,
				'content_classes' => 'elementor-descriptor',
			)
		);
		$this->add_control(
			'woocommerce_notices_elements',
			array(
				'label'              => __( 'Notice types', 'openbuilder' ),
				'type'               => Controls_Manager::SELECT2,
				'multiple'           => true,
				'options'            => array(
					'wc_error'   => __( 'Error notices', 'openbuilder' ),
					'wc_message' => __( 'Message notices', 'openbuilder' ),
					'wc_info'    => __( 'Info notices', 'openbuilder' ),
				),
				'render_type'        => 'ui',
				'label_block'        => true,
				'frontend_available' => true,
				'default'            => array(),
			)
		);
		$this->end_controls_section();

		// Error notices.
		$this->start_notice_section( 'error', __( 'Error notices', 'openbuilder' ) );
		$this->add_text_controls( 'error' );
		$this->add_control(
			'error_message_link_title',
			array(
				'type'  => Controls_Manager::HEADING,
				'label' => __( 'Link text', 'openbuilder' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'error_message_link_typography',
				'selector' => $this->selector( 'error', 'body', ' a.wc-backward' ),
			)
		);
		$this->add_link_color_tabs( 'error_message', $this->selector( 'error' ), $this->selector( 'error' ), 'error-message' );
		$this->add_box_controls( 'error' );
		$this->end_controls_section();

		// Message notices.
		$this->start_notice_section( 'message', __( 'Message notices', 'openbuilder' ) );
		$this->add_text_controls( 'message' );
		$this->add_control(
			'notice_message_link_title',
			array(
				'type'  => Controls_Manager::HEADING,
				'label' => __( 'Link text', 'openbuilder' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'notice_message_link_typography',
				'selector' => $this->selector( 'message', 'body', ' .restore-item' ) . ', ' . $this->selector( 'message', 'body', ' a:not([class])' ),
			)
		);
		$this->add_link_color_tabs(
			'notice_message',
			$this->selector( 'message', '', ' .restore-item' ) . ', ' . $this->selector( 'message', '', ' a:not([class])' ),
			$this->selector( 'message', '', ' .restore-item:hover' ) . ', ' . $this->selector( 'message', '', ' a:not([class]):hover' ),
			'notice-message'
		);
		$this->add_box_controls( 'message' );
		$this->add_button_controls( 'message' );
		$this->end_controls_section();

		// Info notices.
		$this->start_notice_section( 'info', __( 'Info notices', 'openbuilder' ) );
		$this->add_text_controls( 'info' );
		$this->add_box_controls( 'info' );
		$this->add_button_controls( 'info' );
		$this->end_controls_section();
	}

	/**
	 * Copies the page settings to the store options when the kit is published.
	 *
	 * @param array $data Saved data.
	 */
	public function on_save( $data ) {
		if ( ! isset( $data['settings']['post_status'] ) || Document::STATUS_PUBLISH !== $data['settings']['post_status'] || 0 === strpos( current_action(), 'update_option_' ) ) {
			return;
		}
		foreach ( self::PAGE_OPTIONS as $setting => $option ) {
			if ( array_key_exists( $setting, $data['settings'] ) ) {
				update_option( $option, $data['settings'][ $setting ] ? $data['settings'][ $setting ] : '' );
			}
		}
	}

	/**
	 * Page pickers, defaulting to the current store options.
	 */
	private function add_page_controls() {
		$this->add_control(
			'woocommerce_pages_intro',
			array(
				'raw'             => __( 'Choose the pages your store uses.', 'openbuilder' ),
				'type'            => Controls_Manager::RAW_HTML,
				'content_classes' => 'elementor-descriptor',
			)
		);

		$labels = array(
			'woocommerce_cart_page_id'             => __( 'Cart', 'openbuilder' ),
			'woocommerce_checkout_page_id'         => __( 'Checkout', 'openbuilder' ),
			'woocommerce_myaccount_page_id'        => __( 'My account', 'openbuilder' ),
			'woocommerce_terms_page_id'            => __( 'Terms and conditions', 'openbuilder' ),
			'woocommerce_purchase_summary_page_id' => __( 'Purchase summary', 'openbuilder' ),
			'woocommerce_shop_page_id'             => __( 'Shop', 'openbuilder' ),
		);
		foreach ( $labels as $setting => $label ) {
			$this->add_control(
				$setting,
				array(
					'label'          => $label,
					'type'           => 'query',
					'select2options' => array( 'placeholder' => __( 'Select a page', 'openbuilder' ) ),
					'autocomplete'   => array(
						'object' => 'post',
						'query'  => array( 'post_type' => array( 'page' ) ),
					),
					'default'        => get_option( self::PAGE_OPTIONS[ $setting ] ),
				)
			);
		}

		$this->add_control(
			'woocommerce_pages_notice',
			array(
				'type'       => Controls_Manager::ALERT,
				'alert_type' => 'info',
				'content'    => __( 'These choices also change the store settings in the dashboard.', 'openbuilder' ),
			)
		);
	}

	/**
	 * Opens the section of one notice type.
	 *
	 * @param string $type  Notice type.
	 * @param string $label Section label.
	 */
	private function start_notice_section( $type, $label ) {
		$this->start_controls_section(
			'woocommerce_' . $type . '_notices',
			array(
				'label'     => $label,
				'tab'       => $this->get_id(),
				'condition' => array( 'woocommerce_notices_elements' => 'wc_' . $type ),
			)
		);
	}

	/**
	 * Selector of a notice type, for classic and block notices.
	 *
	 * @param string $type   Notice type.
	 * @param string $prefix Before the selector.
	 * @param string $suffix After the selector.
	 * @return string
	 */
	private function selector( $type, $prefix = '', $suffix = '' ) {
		$block = 'message' === $type ? 'success' : $type;
		return $prefix . '.e-wc-' . $type . '-notice .woocommerce-' . $type . $suffix . ', ' . $prefix . '.e-wc-' . $type . '-notice .wc-block-components-notice-banner.is-' . $block . $suffix;
	}

	/**
	 * Notice text color, typography, shadow and icon color.
	 *
	 * @param string $type Notice type.
	 */
	private function add_text_controls( $type ) {
		$main = $this->selector( $type );
		$this->add_control(
			$type . '_message_text_title',
			array(
				'type'  => Controls_Manager::HEADING,
				'label' => __( 'Notice text', 'openbuilder' ),
			)
		);
		$this->add_control(
			$type . '_message_text_color',
			array(
				'label'     => __( 'Color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $main => '--' . $type . '-message-text-color: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => $type . '_message_text_typography',
				'selector' => $main,
			)
		);
		$this->add_group_control(
			Group_Control_Text_Shadow::get_type(),
			array(
				'name'     => $type . '_message_text_shadow',
				'selector' => $main,
			)
		);
		$this->add_control(
			$type . '_message_icon_title',
			array(
				'type'  => Controls_Manager::HEADING,
				'label' => __( 'Icon', 'openbuilder' ),
			)
		);
		$this->add_control(
			$type . '_message_icon_color',
			array(
				'label'     => __( 'Color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $main => '--' . $type . '-message-icon-color: {{VALUE}};' ),
			)
		);
	}

	/**
	 * Normal / hover link colors.
	 *
	 * @param string $prefix   Control id prefix.
	 * @param string $normal   Selector for the normal color.
	 * @param string $hover    Selector for the hover color.
	 * @param string $variable CSS variable stem.
	 */
	private function add_link_color_tabs( $prefix, $normal, $hover, $variable ) {
		$this->start_controls_tabs( $prefix . '_links' );
		foreach ( array(
			'normal' => __( 'Normal', 'openbuilder' ),
			'hover'  => __( 'Hover', 'openbuilder' ),
		) as $state => $label ) {
			$this->start_controls_tab( $prefix . '_' . $state . '_links', array( 'label' => $label ) );
			$this->add_control(
				$prefix . '_' . $state . '_links_color',
				array(
					'label'     => __( 'Color', 'openbuilder' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( ( 'normal' === $state ? $normal : $hover ) => '--' . $variable . '-' . $state . '-links-color: {{VALUE}};' ),
				)
			);
			$this->end_controls_tab();
		}
		$this->end_controls_tabs();
	}

	/**
	 * Notice box background, shadow, border and radius.
	 *
	 * @param string $type Notice type.
	 */
	private function add_box_controls( $type ) {
		$this->add_control(
			$type . '_notice_box_title',
			array(
				'type'      => Controls_Manager::HEADING,
				'label'     => __( 'Notice box', 'openbuilder' ),
				'separator' => 'before',
			)
		);
		$this->add_group_control(
			Group_Control_Background::get_type(),
			array(
				'name'     => $type . '_notice_box_background',
				'selector' => $this->selector( $type, 'body' ),
			)
		);
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => $type . '_notice_box_box_shadow',
				'selector' => $this->selector( $type ),
			)
		);
		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => $type . '_notice_box_border',
				'selector' => $this->selector( $type, 'body' ),
			)
		);
		$this->add_responsive_control(
			$type . '_notice_box_border_radius',
			array(
				'label'      => __( 'Border radius', 'openbuilder' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
				'selectors'  => array( $this->selector( $type ) => '--' . $type . '-box-border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
	}

	/**
	 * Background field selectors of the notice buttons (they override the store's own button styles).
	 *
	 * @return array
	 */
	private function button_background_fields() {
		$rules  = array(
			'image'             => 'background-image: url("{{URL}}") !important;',
			'color'             => 'background-color: {{VALUE}} !important; background-image: none !important',
			'gradient_angle'    => 'background-color: transparent !important; background-image: linear-gradient({{SIZE}}{{UNIT}}, {{color.VALUE}} {{color_stop.SIZE}}{{color_stop.UNIT}}, {{color_b.VALUE}} {{color_b_stop.SIZE}}{{color_b_stop.UNIT}}) !important',
			'gradient_position' => 'background-color: transparent !important; background-image: radial-gradient(at {{VALUE}}, {{color.VALUE}} {{color_stop.SIZE}}{{color_stop.UNIT}}, {{color_b.VALUE}} {{color_b_stop.SIZE}}{{color_b_stop.UNIT}}) !important',
			'position'          => 'background-position: {{VALUE}} !important;',
			'xpos'              => 'background-position: {{SIZE}}{{UNIT}} {{ypos.SIZE}}{{ypos.UNIT}} !important',
			'ypos'              => 'background-position: {{xpos.SIZE}}{{xpos.UNIT}} {{SIZE}}{{UNIT}} !important',
			'repeat'            => 'background-repeat: {{VALUE}} !important;',
			'size'              => 'background-size: {{VALUE}} !important;',
			'bg_width'          => 'background-size: {{SIZE}}{{UNIT}} auto !important',
		);
		$fields = array();
		foreach ( $rules as $field => $rule ) {
			$fields[ $field ] = array( 'selectors' => array( '{{SELECTOR}}' => $rule ) );
		}
		return $fields;
	}

	/**
	 * Notice button styles.
	 *
	 * @param string $type Notice type.
	 */
	private function add_button_controls( $type ) {
		$main   = $this->selector( $type );
		$button = $this->selector( $type, 'body', ' .button' );
		$hover  = $this->selector( $type, 'body', ' .button:hover' );
		if ( 'info' === $type ) {
			// Beats the My Account widget's own button styles.
			$hover .= ', body.e-wc-info-notice .e-my-account-tab:not(.e-my-account-tab__dashboard--custom) .woocommerce .woocommerce-info .woocommerce-Button:hover';
			$hover .= ', body.e-wc-info-notice .e-my-account-tab:not(.e-my-account-tab__dashboard--custom) .woocommerce .wc-block-components-notice-banner.is-info .woocommerce-Button:hover';
		}
		$box  = 'px';
		$dims = '{{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};';

		$this->add_control(
			$type . '_button_title',
			array(
				'type'  => Controls_Manager::HEADING,
				'label' => __( 'Button', 'openbuilder' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => $type . '_button_typography',
				'selector' => $button,
			)
		);
		$this->add_group_control(
			Group_Control_Text_Shadow::get_type(),
			array(
				'name'     => $type . '_button_text_shadow',
				'selector' => $button,
			)
		);

		$this->start_controls_tabs( $type . '_buttons_styles' );

		$this->start_controls_tab( $type . '_buttons_normal_styles', array( 'label' => __( 'Normal', 'openbuilder' ) ) );
		$this->add_control(
			$type . '_buttons_normal_text_color',
			array(
				'label'     => __( 'Text color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $main => '--' . $type . '-buttons-normal-text-color: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Background::get_type(),
			array(
				'name'           => $type . '_buttons_normal_background',
				'selector'       => $button,
				'fields_options' => $this->button_background_fields(),
			)
		);
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => $type . '_buttons_normal_box_shadow',
				'selector' => $this->selector( $type, '', ' .button' ),
			)
		);
		$this->end_controls_tab();

		$this->start_controls_tab( $type . '_buttons_hover_styles', array( 'label' => __( 'Hover', 'openbuilder' ) ) );
		$this->add_control(
			$type . '_buttons_hover_text_color',
			array(
				'label'     => __( 'Text color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $main => '--' . $type . '-buttons-hover-text-color: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Background::get_type(),
			array(
				'name'           => $type . '_buttons_hover_background',
				'selector'       => $hover,
				'fields_options' => $this->button_background_fields(),
			)
		);
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => $type . '_buttons_focus_box_shadow',
				'selector' => $this->selector( $type, '', ' .button:hover' ),
			)
		);
		$this->add_control(
			$type . '_buttons_hover_border_color',
			array(
				'label'     => __( 'Border color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $main => '--' . $type . '-buttons-hover-border-color: {{VALUE}};' ),
				'condition' => array( $type . '_buttons_border_type!' => 'none' ),
			)
		);
		$this->add_control(
			$type . '_buttons_hover_transition_duration',
			array(
				'label'     => __( 'Transition duration (ms)', 'openbuilder' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array(
					$box => array(
						'min'  => 0,
						'max'  => 3000,
						'step' => 100,
					),
				),
				'selectors' => array( $main => '--' . $type . '-buttons-hover-transition-duration: {{SIZE}}ms;' ),
			)
		);
		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_control(
			$type . '_buttons_border_type',
			array(
				'label'     => __( 'Border type', 'openbuilder' ),
				'type'      => Controls_Manager::SELECT,
				'options'   => array(
					'none'   => __( 'None', 'openbuilder' ),
					'solid'  => __( 'Solid', 'openbuilder' ),
					'double' => __( 'Double', 'openbuilder' ),
					'dotted' => __( 'Dotted', 'openbuilder' ),
					'dashed' => __( 'Dashed', 'openbuilder' ),
					'groove' => __( 'Groove', 'openbuilder' ),
				),
				'selectors' => array( $main => '--' . $type . '-border-type: {{VALUE}};' ),
				'separator' => 'before',
			)
		);
		$this->add_responsive_control(
			$type . '_buttons_border_width',
			array(
				'label'      => __( 'Width', 'openbuilder' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
				'selectors'  => array( $button => 'border-width: ' . $dims ),
				'condition'  => array( $type . '_buttons_border_type!' => 'none' ),
			)
		);
		$this->add_control(
			$type . '_buttons_border_color',
			array(
				'label'     => __( 'Color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $main => '--' . $type . '-border-color: {{VALUE}};' ),
				'condition' => array( $type . '_buttons_border_type!' => 'none' ),
			)
		);
		$this->add_responsive_control(
			$type . '_buttons_border_radius',
			array(
				'label'      => __( 'Border radius', 'openbuilder' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
				'selectors'  => array( $main => '--' . $type . '-buttons-border-radius: ' . $dims ),
			)
		);
		$this->add_responsive_control(
			$type . '_buttons_padding',
			array(
				'label'      => __( 'Padding', 'openbuilder' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
				'selectors'  => array( $main => '--' . $type . '-buttons-padding: ' . $dims ),
			)
		);
	}
}
