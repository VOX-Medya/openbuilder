<?php
/**
 * Single product template.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Woo\Documents;

use Elementor\Controls_Manager;
use OpenBuilder\ThemeBuilder\Documents\Single_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Theme template for single product pages.
 */
class Product extends Single_Base {

	use Gallery_Assets;

	/**
	 * {@inheritdoc}
	 */
	public static function get_properties() {
		$properties                   = parent::get_properties();
		$properties['location']       = 'single';
		$properties['condition_type'] = 'product';
		$properties['export_group']   = 'theme';
		return $properties;
	}

	/**
	 * {@inheritdoc}
	 */
	public static function get_type() {
		return 'product';
	}

	/**
	 * {@inheritdoc}
	 */
	public static function get_title() {
		return __( 'Single Product', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public static function get_plural_title() {
		return __( 'Single Products', 'openbuilder' );
	}

	/**
	 * Constructor.
	 *
	 * @param array $data Document data.
	 */
	public function __construct( array $data = array() ) {
		if ( $data ) {
			add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_scripts' ), 11 );
		}
		parent::__construct( $data );
	}

	/**
	 * In the editor preview the page is not a real product page: load the
	 * gallery assets here.
	 */
	public function enqueue_scripts() {
		if ( ! $this->get_post() || ! \Elementor\Plugin::$instance->preview->is_preview_mode( $this->get_main_id() ) ) {
			return;
		}
		global $product;
		if ( is_singular( 'product' ) ) {
			$product = wc_get_product(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited,WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- WooCommerce template global, set on purpose.
		}
		$this->enqueue_gallery_assets();
	}

	/**
	 * {@inheritdoc}
	 */
	public static function get_editor_panel_config() {
		$config = parent::get_editor_panel_config();
		$config['widgets_settings']['woocommerce-product-content'] = array( 'show_in_panel' => true );
		return $config;
	}

	/**
	 * {@inheritdoc}
	 */
	protected static function get_editor_panel_categories() {
		$categories  = array(
			'woocommerce-elements' => array(
				'title'  => __( 'WooCommerce', 'openbuilder' ),
				'active' => true,
			),
		);
		$categories += parent::get_editor_panel_categories();
		unset( $categories['theme-elements-single'] );
		return $categories;
	}

	/**
	 * The data tabs widget loads the store's single product scripts.
	 *
	 * @return \Elementor\Widget_Base|null
	 */
	public function get_depended_widget() {
		return \Elementor\Plugin::$instance->widgets_manager->get_widget_types( 'woocommerce-product-data-tabs' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_container_attributes() {
		$attributes           = parent::get_container_attributes();
		$attributes['class'] .= ' product';
		return $attributes;
	}

	/**
	 * Adds `woocommerce` to the body classes on the template's own page.
	 *
	 * @param array $body_classes Classes.
	 * @return array
	 */
	public function filter_body_classes( $body_classes ) {
		$body_classes = parent::filter_body_classes( $body_classes );
		if ( get_the_ID() === $this->get_main_id() || \Elementor\Plugin::$instance->preview->is_preview_mode( $this->get_main_id() ) ) {
			$body_classes[] = 'woocommerce';
		}
		return $body_classes;
	}

	/**
	 * Sets up the global product and fires the store's single product hook.
	 */
	public function before_get_content() {
		parent::before_get_content();
		global $product;
		if ( ! is_object( $product ) ) {
			$product = wc_get_product( get_the_ID() ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited,WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- WooCommerce template global, set on purpose.
		}
		do_action( 'woocommerce_before_single_product' );
	}

	/**
	 * Fires the store's after single product hook.
	 */
	public function after_get_content() {
		parent::after_get_content();
		do_action( 'woocommerce_after_single_product' );
	}

	/**
	 * Password protected products show the password form.
	 */
	public function print_content() {
		if ( post_password_required() ) {
			echo get_the_password_form(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core form.
			return;
		}
		parent::print_content();
	}

	/**
	 * Previews the latest product.
	 */
	protected function register_controls() {
		parent::register_controls();

		$this->update_control(
			'preview_type',
			array(
				'type'    => Controls_Manager::HIDDEN,
				'default' => 'single/product',
			)
		);

		$latest = get_posts(
			array(
				'posts_per_page' => 1,
				'post_type'      => 'product',
			)
		);
		if ( $latest ) {
			$this->update_control( 'preview_id', array( 'default' => $latest[0]->ID ) );
		}
	}
}
