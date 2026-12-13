<?php
/**
 * Products in the loop widgets.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Woo;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds the products and product taxonomy skins to the loop widgets and turns
 * the products skin's query settings into a store product query.
 */
class Loop_Products {

	/**
	 * Loop widgets that take the skins.
	 */
	const WIDGETS = array( 'loop-grid', 'loop-carousel' );

	/**
	 * Hooks in.
	 */
	public function register() {
		foreach ( self::WIDGETS as $widget ) {
			add_action( 'elementor/widget/' . $widget . '/skins_init', array( $this, 'add_product_skin' ) );
			add_action( 'elementor/widget/' . $widget . '/skins_init', array( $this, 'add_taxonomy_skin' ), 13 );
		}
		add_filter( 'elementor/query/query_args', array( $this, 'query_args' ), 10, 2 );

		// "Products" and "Product taxonomy" as loop item sources (new template dialog and the item's settings).
		add_action( 'elementor/template-library/create_new_dialog_fields', array( $this, 'add_dialog_product_source' ), 11 );
		add_action( 'elementor/template-library/create_new_dialog_fields', array( $this, 'add_dialog_taxonomy_source' ), 13 );
		add_action( 'elementor-pro/modules/loop-builder/documents/loop/query_settings', array( $this, 'add_document_product_source' ), 11 );
		add_action( 'elementor-pro/modules/loop-builder/documents/loop/query_settings', array( $this, 'add_document_taxonomy_source' ), 13 );
	}

	/**
	 * Adds a source option to a select control of a form or document.
	 *
	 * @param \Elementor\Controls_Stack $form    Form or document.
	 * @param string                    $control Control id.
	 * @param string                    $key     Option key.
	 * @param string                    $label   Option label.
	 */
	private function add_source_option( $form, $control, $key, $label ) {
		if ( empty( $form ) || ! method_exists( $form, 'get_controls' ) ) {
			return;
		}
		$settings = $form->get_controls( $control );
		if ( ! $settings || ! isset( $settings['options'] ) ) {
			return;
		}
		$options         = $settings['options'];
		$options[ $key ] = $label;
		$form->update_control( $control, array( 'options' => $options ) );
	}

	/**
	 * Adds the products option to the new template dialog.
	 *
	 * @param \Elementor\Controls_Stack $form New template dialog form.
	 */
	public function add_dialog_product_source( $form ) {
		$this->add_source_option( $form, '_elementor_source', 'product', __( 'Products', 'openbuilder' ) );
	}

	/**
	 * Adds the product taxonomy option to the new template dialog.
	 *
	 * @param \Elementor\Controls_Stack $form New template dialog form.
	 */
	public function add_dialog_taxonomy_source( $form ) {
		$this->add_source_option( $form, '_elementor_source', 'product_taxonomy', __( 'Product taxonomy', 'openbuilder' ) );
	}

	/**
	 * Adds the products option to the loop item document settings.
	 *
	 * @param \Elementor\Controls_Stack $document Loop item document.
	 */
	public function add_document_product_source( $document ) {
		$this->add_source_option( $document, 'source', 'product', __( 'Products', 'openbuilder' ) );
	}

	/**
	 * Adds the product taxonomy option to the loop item document settings.
	 *
	 * @param \Elementor\Controls_Stack $document Loop item document.
	 */
	public function add_document_taxonomy_source( $document ) {
		$this->add_source_option( $document, 'source', 'product_taxonomy', __( 'Product taxonomy', 'openbuilder' ) );
	}

	/**
	 * Products skin.
	 *
	 * @param \Elementor\Widget_Base $widget Loop widget.
	 */
	public function add_product_skin( $widget ) {
		// Elementor's promotion placeholder uses the same widget name: skins on it would register
		// their query controls a second time on the real widget's stack.
		if ( $widget instanceof \OpenBuilder\Widgets\Loop\Loop_Base && class_exists( '\OpenBuilder\Widgets\Loop\Skins\Skin_Loop_Base' ) ) {
			$widget->add_skin( new Skins\Skin_Loop_Product( $widget ) );
		}
	}

	/**
	 * Product taxonomy skin.
	 *
	 * @param \Elementor\Widget_Base $widget Loop widget.
	 */
	public function add_taxonomy_skin( $widget ) {
		if ( $widget instanceof \OpenBuilder\Widgets\Loop\Loop_Base && class_exists( '\OpenBuilder\Widgets\Loop\Skins\Skin_Loop_Taxonomy_Base' ) ) {
			$widget->add_skin( new Skins\Skin_Loop_Product_Taxonomy( $widget ) );
		}
	}

	/**
	 * Query of a loop widget using the products skin.
	 *
	 * @param array                  $query_args Query arguments.
	 * @param \Elementor\Widget_Base $widget     Widget.
	 * @return array
	 */
	public function query_args( $query_args, $widget ) {
		if ( ! $widget instanceof \Elementor\Widget_Base || ! method_exists( $widget, 'get_current_skin_id' ) ) {
			return $query_args;
		}
		$config = $widget->get_config();
		if ( empty( $config['is_loop'] ) || 'product' !== $widget->get_current_skin_id() ) {
			return $query_args;
		}

		global $wp_query;
		$settings = $this->renderer_settings( $widget );

		if ( ! isset( $GLOBALS['post'] ) ) {
			$GLOBALS['post'] = null; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- the renderer reads it.
		}

		$args = Products::get_shortcode_object( $settings )->parse_query_args();
		if ( empty( $wp_query->include_field_ids_arg ) ) {
			unset( $args['fields'] );
		}

		$keep = array_intersect_key( $query_args, array_flip( array( 'posts_per_page', 'offset', 'paged' ) ) );
		return wp_parse_args( $keep, $args );
	}

	/**
	 * Widget settings in the shape the products renderer reads.
	 *
	 * @param \Elementor\Widget_Base $widget Widget.
	 * @return array
	 */
	private function renderer_settings( $widget ) {
		$settings = $widget->get_settings_for_display();
		$name     = $widget->get_query_name();

		foreach ( $settings as $key => $value ) {
			if ( 0 === strpos( $key, $name ) ) {
				$settings[ 'query' . substr( $key, strlen( $name ) ) ] = $value;
			}
		}

		if ( isset( $settings['posts_per_page'] ) && ! empty( $settings['columns'] ) ) {
			$settings['rows'] = ceil( $settings['posts_per_page'] / $settings['columns'] );
		}
		$settings['paginate']          = 'yes';
		$settings['allow_order']       = 'no';
		$settings['show_result_count'] = 'no';
		$settings['query_fields']      = false;

		return $settings;
	}
}
