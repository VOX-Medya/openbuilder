<?php
/**
 * Editor panel categories.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the panel categories OpenBuilder widgets use.
 */
class Categories {

	/**
	 * Hooks into Elementor.
	 */
	public static function register() {
		add_action( 'elementor/elements/categories_registered', array( __CLASS__, 'add_categories' ) );
	}

	/**
	 * Adds the categories that do not exist yet.
	 *
	 * @param \Elementor\Elements_Manager $elements_manager Elements manager.
	 */
	public static function add_categories( $elements_manager ) {
		$categories = array(
			'openbuilder'            => __( 'OpenBuilder', 'openbuilder' ),
			'theme-elements'         => __( 'Site', 'openbuilder' ),
			'theme-elements-single'  => __( 'Single', 'openbuilder' ),
			'theme-elements-archive' => __( 'Archive', 'openbuilder' ),
		);
		if ( class_exists( 'WooCommerce' ) ) {
			$categories['woocommerce-elements'] = __( 'WooCommerce', 'openbuilder' );
		}
		// Elementor 4.0.0 registers the atomic form category only when Pro is installed; the form fields need it.
		if ( \OpenBuilder\Widgets\Forms\Atomic\Module::is_active() ) {
			$categories['atomic-form'] = __( 'Atomic Form', 'openbuilder' );
		}
		$existing = $elements_manager->get_categories();
		foreach ( $categories as $name => $title ) {
			if ( isset( $existing[ $name ] ) ) {
				continue;
			}
			$elements_manager->add_category(
				$name,
				array(
					'title'  => $title,
					'active' => false,
				)
			);
		}
	}
}
