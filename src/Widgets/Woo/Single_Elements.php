<?php
/**
 * Single product element widget (older).
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Woo;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Prints one part of the single product page. Kept for older pages.
 */
class Single_Elements extends Base {

	/**
	 * Keeps `.elementor-widget-container`.
	 *
	 * @var bool
	 */
	protected $keeps_inner_wrapper = true;

	/**
	 * Store template functions this widget may call.
	 */
	const ELEMENTS = array(
		'woocommerce_output_product_data_tabs',
		'woocommerce_template_single_title',
		'woocommerce_template_single_rating',
		'woocommerce_template_single_price',
		'woocommerce_template_single_excerpt',
		'woocommerce_template_single_meta',
		'woocommerce_template_single_sharing',
		'woocommerce_show_product_sale_flash',
		'woocommerce_product_additional_information_tab',
		'woocommerce_upsell_display',
		'wc_get_stock_html',
	);

	/**
	 * Saved widget name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'wc-single-elements';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Single Product Element (old)', 'openbuilder' );
	}

	/**
	 * Hidden from the panel.
	 *
	 * @return bool
	 */
	public function show_in_panel() {
		return false;
	}

	/**
	 * Removes the description tab.
	 *
	 * @param array $tabs Tabs.
	 * @return array
	 */
	public function remove_description_tab( $tabs ) {
		unset( $tabs['description'] );
		return $tabs;
	}

	/**
	 * Output of the chosen element.
	 *
	 * @return string
	 */
	private function get_element() {
		global $product;
		$product = $this->get_product(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited,WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- WooCommerce template global, set on purpose.

		$element = $this->get_settings( 'element' );
		$html    = '';
		$editing = \Elementor\Plugin::$instance->editor->is_edit_mode();

		switch ( $element ) {
			case '':
				break;

			case 'wc_get_stock_html':
				$html = wc_get_stock_html( $product );
				break;

			case 'woocommerce_output_product_data_tabs':
				add_filter( 'woocommerce_product_tabs', array( $this, 'remove_description_tab' ), 11 );
				ob_start();
				woocommerce_output_product_data_tabs();
				$html = '<div class="product">' . ob_get_clean() . '</div>';
				remove_filter( 'woocommerce_product_tabs', array( $this, 'remove_description_tab' ), 11 );
				break;

			case 'woocommerce_template_single_rating':
				if ( 'no' === get_option( 'woocommerce_enable_review_rating' ) ) {
					if ( $editing ) {
						$html = esc_html__( 'Admin Notice:', 'openbuilder' ) . ' ' . esc_html__( 'Please enable the Review Rating', 'openbuilder' );
					}
					break;
				}
				ob_start();
				woocommerce_template_single_rating();
				$html = ob_get_clean();
				if ( '' === $html && $editing ) {
					$html = esc_html__( 'Admin Notice:', 'openbuilder' ) . ' ' . esc_html__( 'No Rating Reviews', 'openbuilder' );
				}
				break;

			default:
				// These template functions print their markup themselves.
				if ( in_array( $element, self::ELEMENTS, true ) && is_callable( $element ) ) {
					$html = call_user_func( $element );
				}
		}

		return (string) $html;
	}

	/**
	 * Element select.
	 */
	protected function register_controls() {
		parent::register_controls();
		$this->update_control(
			'element',
			array(
				'options' => array(
					''                                     => '— ' . __( 'Select', 'openbuilder' ) . ' —',
					'woocommerce_output_product_data_tabs' => __( 'Data Tabs', 'openbuilder' ),
					'woocommerce_template_single_title'    => __( 'Title', 'openbuilder' ),
					'woocommerce_template_single_rating'   => __( 'Rating', 'openbuilder' ),
					'woocommerce_template_single_price'    => __( 'Price', 'openbuilder' ),
					'woocommerce_template_single_excerpt'  => __( 'Excerpt', 'openbuilder' ),
					'woocommerce_template_single_meta'     => __( 'Meta', 'openbuilder' ),
					'woocommerce_template_single_sharing'  => __( 'Sharing', 'openbuilder' ),
					'woocommerce_show_product_sale_flash'  => __( 'Sale Flash', 'openbuilder' ),
					'woocommerce_product_additional_information_tab' => __( 'Additional Information Tab', 'openbuilder' ),
					'woocommerce_upsell_display'           => __( 'Upsell', 'openbuilder' ),
					'wc_get_stock_html'                    => __( 'Stock Status', 'openbuilder' ),
				),
			)
		);
	}

	/**
	 * Prints the element.
	 */
	protected function render() {
		echo $this->get_element(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Store markup.
	}
}
