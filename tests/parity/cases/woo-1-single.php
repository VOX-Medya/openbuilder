<?php
// Single product widgets on Elementor-built products ("product-post" documents).
// Needs the WooCommerce stand-in (ob-wc-standin) and woo-fixtures.php.

if ( ! function_exists( 'ob_woo_product' ) ) {
	/**
	 * Case on a product post; copies data of a fixture product to it.
	 */
	function ob_woo_product( $elements, $from = 'alpha', $settings = null ) {
		$case = array(
			'type'     => 'product-post',
			'elements' => array( ob_c( $elements ) ),
			'after'    => function ( $id ) use ( $from ) {
				$ids = get_option( 'obwc_ids' );
				$src = $ids[ $from ];
				foreach ( get_post_meta( $src ) as $k => $v ) {
					if ( 0 === strpos( $k, '_elementor' ) || '_edit_lock' === $k ) {
						continue;
					}
					update_post_meta( $id, $k, maybe_unserialize( $v[0] ) );
				}
				wp_update_post( array( 'ID' => $id, 'post_excerpt' => get_post_field( 'post_excerpt', $src ) ) );
				wp_set_object_terms( $id, wp_get_post_terms( $src, 'product_cat', array( 'fields' => 'ids' ) ), 'product_cat' );
				wp_set_object_terms( $id, wp_get_post_terms( $src, 'product_tag', array( 'fields' => 'ids' ) ), 'product_tag' );
			},
		);
		if ( $settings ) {
			$case['settings'] = $settings;
		}
		return $case;
	}
}

return array(
	'woo-title'              => ob_woo_product( array( ob_w( 'woocommerce-product-title', array( '__dynamic__' => array( 'title' => ob_tag( 'woocommerce-product-title-tag', array( 'product_id' => false ) ) ) ) ) ) ),
	'woo-title-nodyn'        => ob_woo_product( array( ob_w( 'woocommerce-product-title' ) ) ),
	'woo-title-opts'         => ob_woo_product( array( ob_w( 'woocommerce-product-title', array( '__dynamic__' => array( 'title' => ob_tag( 'woocommerce-product-title-tag', array( 'before' => 'B: ' ) ) ), 'header_size' => 'h3', 'align' => 'center', 'title_color' => '#123456', 'typography_typography' => 'custom', 'typography_font_size' => array( 'unit' => 'px', 'size' => 30 ) ) ) ) ),
	'woo-price'              => ob_woo_product( array( ob_w( 'woocommerce-product-price' ) ) ),
	'woo-price-opts'         => ob_woo_product( array( ob_w( 'woocommerce-product-price', array( 'text_align' => 'center', 'price_color' => '#ff0000', 'sale_price_color' => '#00ff00', 'price_block' => 'yes', 'sale_price_spacing' => array( 'unit' => 'em', 'size' => 1 ), 'text_align_mobile' => 'end' ) ) ) ),
	'woo-price-beta'         => ob_woo_product( array( ob_w( 'woocommerce-product-price' ) ), 'beta' ),
	'woo-rating'             => ob_woo_product( array( ob_w( 'woocommerce-product-rating' ) ) ),
	'woo-rating-opts'        => ob_woo_product( array( ob_w( 'woocommerce-product-rating', array( 'star_color' => '#ffcc00', 'empty_star_color' => '#cccccc', 'link_color' => '#333333', 'star_size' => array( 'unit' => 'em', 'size' => 2 ), 'alignment' => 'center' ) ) ) ),
	'woo-rating-none'        => ob_woo_product( array( ob_w( 'woocommerce-product-rating' ) ), 'gamma' ),
	'woo-stock'              => ob_woo_product( array( ob_w( 'woocommerce-product-stock' ) ) ),
	'woo-stock-out'          => ob_woo_product( array( ob_w( 'woocommerce-product-stock', array( 'text_color' => '#aa0000' ) ) ), 'gamma' ),
	'woo-meta'               => ob_woo_product( array( ob_w( 'woocommerce-product-meta' ) ) ),
	'woo-meta-opts'          => ob_woo_product( array( ob_w( 'woocommerce-product-meta', array( 'view' => 'table', 'sku_caption' => 'Code', 'sku_missing_caption' => 'None', 'category_caption_single' => 'Cat', 'category_caption_plural' => 'Cats', 'tag_caption_single' => 'T', 'tag_caption_plural' => 'Ts', 'space_between' => array( 'unit' => 'px', 'size' => 20 ), 'divider' => '' ) ) ) ),
	'woo-meta-inline'        => ob_woo_product( array( ob_w( 'woocommerce-product-meta', array( 'view' => 'inline', 'divider_style' => 'dashed', 'divider_color' => '#00aa00' ) ) ), 'gamma' ),
	'woo-short-desc'         => ob_woo_product( array( ob_w( 'woocommerce-product-short-description', array( 'text_align' => 'center', 'text_color' => '#444444' ) ) ) ),
	'woo-content'            => ob_woo_product( array( ob_w( 'woocommerce-product-short-description' ), ob_w( 'woocommerce-product-content', array( 'align' => 'center' ) ) ) ),
	'woo-data-tabs'          => ob_woo_product( array( ob_w( 'woocommerce-product-data-tabs' ) ) ),
	'woo-data-tabs-opts'     => ob_woo_product( array( ob_w( 'woocommerce-product-data-tabs', array( 'tab_text_color' => '#111111', 'tab_active_text_color' => '#222222', 'tab_bg_color' => '#eeeeee', 'panel_border_width' => array( 'unit' => 'px', 'top' => '2', 'right' => '2', 'bottom' => '2', 'left' => '2', 'isLinked' => true ), 'panel_heading_color' => '#990000' ) ) ) ),
	'woo-additional-info'    => ob_woo_product( array( ob_w( 'woocommerce-product-additional-information' ), ob_w( 'woocommerce-product-additional-information', array( 'show_heading' => '', 'heading_color' => '#123123', 'content_color' => '#321321' ) ) ) ),
	'woo-images'             => ob_woo_product( array( ob_w( 'woocommerce-product-images' ) ) ),
	'woo-images-opts'        => ob_woo_product( array( ob_w( 'woocommerce-product-images', array( 'sale_flash' => '', 'image_border_border' => 'solid', 'image_border_width' => array( 'unit' => 'px', 'top' => '3', 'right' => '3', 'bottom' => '3', 'left' => '3', 'isLinked' => true ), 'spacing' => array( 'unit' => 'px', 'size' => 15 ), 'thumbs_spacing' => array( 'unit' => 'px', 'size' => 5 ) ) ) ) ),
	'woo-atc'                => ob_woo_product( array( ob_w( 'woocommerce-product-add-to-cart' ) ) ),
	'woo-atc-stacked'        => ob_woo_product( array( ob_w( 'woocommerce-product-add-to-cart', array( 'layout' => 'stacked', 'alignment' => 'center', 'button_text_color' => '#ffffff', 'button_bg_color' => '#000000', 'quantity_width' => array( 'unit' => 'px', 'size' => 80 ) ) ) ) ),
	'woo-atc-inline'         => ob_woo_product( array( ob_w( 'woocommerce-product-add-to-cart', array( 'layout' => 'inline', 'show_quantity' => '' ) ) ), 'delta' ),
	'woo-atc-outofstock'     => ob_woo_product( array( ob_w( 'woocommerce-product-add-to-cart' ) ), 'gamma' ),
	'woo-breadcrumb'         => ob_woo_product( array( ob_w( 'woocommerce-breadcrumb' ), ob_w( 'woocommerce-breadcrumb', array( 'text_color' => '#777777', 'link_color' => '#0000ff', 'alignment' => 'right' ) ) ) ),
	'woo-custom-atc'         => ob_woo_product( array( ob_w( 'wc-add-to-cart' ) ) ),
	'woo-custom-atc-qty'     => ob_woo_product( array( ob_w( 'wc-add-to-cart', array( 'show_quantity' => 'yes', 'layout' => 'stacked', 'text' => 'Buy <b>now</b>', 'align' => 'center' ) ) ) ),
);
