<?php
/**
 * Atomic loop.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Atomic\Loop;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the `e-collection-loop` element family in place of Elementor's
 * upgrade placeholder, the query transformer and the template types.
 */
class Module {

	/**
	 * Element classes.
	 *
	 * @return string[]
	 */
	public static function element_classes() {
		return array(
			Collection_Loop::class,
			Layout::class,
			Item::class,
			Pagination::class,
			Pagination_Prev::class,
			Pagination_Next::class,
			Empty_State::class,
		);
	}

	/**
	 * Hooks into Elementor.
	 */
	public function register() {
		if ( version_compare( ELEMENTOR_VERSION, '4.2', '<' ) || ! trait_exists( '\Elementor\Modules\AtomicWidgets\Elements\Base\Has_Element_Template' ) ) {
			return;
		}
		$experiments = \Elementor\Plugin::$instance->experiments;
		if ( $experiments && $experiments->get_features( 'e_pro_collection_loop' ) && ! $experiments->is_feature_active( 'e_pro_collection_loop' ) ) {
			return;
		}
		// Like Elementor Pro: the Loop element needs the Atomic Widgets experiment too.
		if ( $experiments && ! $experiments->is_feature_active( 'e_atomic_elements' ) ) {
			return;
		}

		if ( did_action( 'init' ) ) {
			$this->init_types();
		} else {
			add_action( 'init', array( $this, 'init_types' ) );
		}
		add_action( 'elementor/elements/elements_registered', array( $this, 'register_elements' ), 20 );
		add_action( 'elementor/atomic-widgets/settings/transformers/register', array( $this, 'register_transformer' ) );
	}

	/**
	 * Template types.
	 */
	public function init_types() {
		$types = Template_Types::instance();
		if ( ! $types->get( Taxonomy_Type::ID ) ) {
			$types->register( new Taxonomy_Type() );
			do_action( Template_Types::REGISTER_ACTION, $types ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound -- Action name is a class constant that matches Elementor's.
		}
	}

	/**
	 * Replaces the placeholder with the real elements.
	 *
	 * @param \Elementor\Elements_Manager $elements Elements manager.
	 */
	public function register_elements( $elements ) {
		if ( $elements->get_element_types( Collection_Loop::ELEMENT_TYPE ) ) {
			$elements->unregister_element_type( Collection_Loop::ELEMENT_TYPE );
		}
		foreach ( self::element_classes() as $class ) {
			$elements->register_element_type( new $class() );
		}
	}

	/**
	 * Query transformer.
	 *
	 * @param \Elementor\Modules\AtomicWidgets\PropsResolver\Transformers_Registry $registry Registry.
	 */
	public function register_transformer( $registry ) {
		$registry->register( Query_Prop_Type::get_key(), new Query_Transformer() );
	}
}
