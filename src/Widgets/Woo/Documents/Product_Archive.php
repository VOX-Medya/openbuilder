<?php
/**
 * Products archive template.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Woo\Documents;

use OpenBuilder\ThemeBuilder\Documents\Archive;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Theme template for the shop and product taxonomy pages.
 */
class Product_Archive extends Archive {

	/**
	 * {@inheritdoc}
	 */
	public static function get_properties() {
		$properties                   = parent::get_properties();
		$properties['location']       = 'archive';
		$properties['condition_type'] = 'product_archive';
		return $properties;
	}

	/**
	 * {@inheritdoc}
	 */
	public static function get_type() {
		return 'product-archive';
	}

	/**
	 * {@inheritdoc}
	 */
	public static function get_title() {
		return __( 'Products Archive', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public static function get_plural_title() {
		return __( 'Products Archives', 'openbuilder' );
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
	 * The editor preview is not a real store page: load the store script.
	 */
	public function enqueue_scripts() {
		if ( $this->get_post() && \Elementor\Plugin::$instance->preview->is_preview_mode( $this->get_main_id() ) ) {
			wp_enqueue_script( 'woocommerce' );
		}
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
	 * {@inheritdoc}
	 */
	public static function get_preview_as_default() {
		return 'post_type_archive/product';
	}

	/**
	 * {@inheritdoc}
	 */
	public static function get_preview_as_options() {
		$options = array( 'search' => __( 'Search Results', 'openbuilder' ) );

		$taxonomies = wp_filter_object_list(
			get_object_taxonomies( 'product', 'objects' ),
			array(
				'public'            => true,
				'show_in_nav_menus' => true,
			)
		);
		foreach ( $taxonomies as $slug => $object ) {
			/* translators: %s: taxonomy label. */
			$options[ 'taxonomy/' . $slug ] = sprintf( __( '%s Archive', 'openbuilder' ), $object->label );
		}

		$object = get_post_type_object( 'product' );
		if ( $object ) {
			/* translators: %s: post type label. */
			$options['post_type_archive/product'] = sprintf( __( '%s Archive', 'openbuilder' ), $object->label );
		}

		return array(
			'archive' => array(
				'label'   => __( 'Archive', 'openbuilder' ),
				'options' => $options,
			),
		);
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
		unset( $categories['theme-elements-archive'] );
		return $categories;
	}

	/**
	 * Previews the shop page by default.
	 */
	protected function register_controls() {
		parent::register_controls();
		$this->update_control( 'preview_type', array( 'default' => 'post_type_archive/product' ) );
	}
}
