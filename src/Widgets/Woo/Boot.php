<?php
/**
 * WooCommerce family hooks.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Woo;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Dynamic tags, documents, conditions, site settings and store hooks.
 */
class Boot {

	/**
	 * Dynamic tags of this family.
	 */
	const TAGS = array(
		Tags\Product_Gallery::class,
		Tags\Product_Image::class,
		Tags\Product_Price::class,
		Tags\Product_Rating::class,
		Tags\Product_Sale::class,
		Tags\Product_Content::class,
		Tags\Product_Short_Description::class,
		Tags\Product_SKU::class,
		Tags\Product_Stock::class,
		Tags\Product_Terms::class,
		Tags\Product_Title::class,
		Tags\Category_Image::class,
		Tags\Add_To_Cart_URL::class,
	);

	/**
	 * Hooks in.
	 */
	public function register() {
		add_action( 'elementor/dynamic_tags/register', array( $this, 'register_tags' ), 20 );
		add_action( 'elementor/documents/register', array( $this, 'register_documents' ) );
		add_action( 'elementor/controls/register', array( $this, 'register_controls' ) );
		add_action( 'openbuilder/theme/register_conditions', array( $this, 'register_conditions' ) );
		add_filter( 'elementor/theme/need_override_location', array( $this, 'override_single_location' ), 10, 2 );
	}

	/**
	 * Registers the older "posts" group control when nothing else did.
	 *
	 * @param \Elementor\Controls_Manager $manager Controls manager.
	 */
	public function register_controls( $manager ) {
		if ( ! $manager->get_control_groups( Controls\Group_Control_Posts::get_type() ) ) {
			$manager->add_group_control( Controls\Group_Control_Posts::get_type(), new Controls\Group_Control_Posts() );
		}
	}

	/**
	 * Registers the product document types.
	 *
	 * @param \Elementor\Core\Documents_Manager $manager Documents manager.
	 */
	public function register_documents( $manager ) {
		$manager->register_document_type( 'product-post', Documents\Product_Post::class );
		$manager->register_document_type( 'product', Documents\Product::class );
		$manager->register_document_type( 'product-archive', Documents\Product_Archive::class );
	}

	/**
	 * Adds the "WooCommerce" condition under "Entire Site".
	 *
	 * @param \OpenBuilder\ThemeBuilder\Conditions\ConditionsManager $manager Conditions manager.
	 */
	public function register_conditions( $manager ) {
		$general = $manager->get_condition( 'general' );
		if ( ! $general ) {
			return;
		}
		// The general condition has no public way to take a child; use its own method.
		$add = \Closure::bind(
			function ( $condition ) {
				$this->add_sub_condition( $condition );
			},
			$general,
			get_class( $general )
		);
		$add( new Conditions\Woocommerce() );
	}

	/**
	 * Single product pages always go through the single location.
	 *
	 * @param bool   $need_override Whether to override.
	 * @param string $location      Location.
	 * @return bool
	 */
	public function override_single_location( $need_override, $location ) {
		if ( 'single' === $location && is_product() ) {
			return true;
		}
		return $need_override;
	}

	/**
	 * Registers the WooCommerce tag group and tags.
	 *
	 * @param \Elementor\Core\DynamicTags\Manager $manager Tags manager.
	 */
	public function register_tags( $manager ) {
		$manager->register_group( 'woocommerce', array( 'title' => __( 'WooCommerce', 'openbuilder' ) ) );
		foreach ( self::TAGS as $class ) {
			$manager->register( new $class() );
		}
	}
}
