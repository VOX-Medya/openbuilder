<?php
/**
 * The loop query prop and its helpers.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Atomic\Loop;

use Elementor\Modules\AtomicWidgets\PropTypes\Primitives\Number_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Primitives\String_Prop_Type;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Schema, settings access, the page query var and item building.
 */
class Query {

	const DEFAULT_PER_PAGE = 3;
	const MIN_PER_PAGE     = 1;
	const MAX_PER_PAGE     = 100;
	const SETTINGS_KEY     = 'settings';
	const PAGE_KEY         = '__paged';
	const OFFSET_KEY       = '__offset';
	const PAGE_VAR_PREFIX  = 'e-page-';

	/**
	 * Clamped posts per page.
	 *
	 * @param mixed $value Saved value.
	 * @return int
	 */
	public static function per_page( $value ) {
		$value = (int) ( null === $value ? self::DEFAULT_PER_PAGE : $value );
		return min( self::MAX_PER_PAGE, max( self::MIN_PER_PAGE, $value ) );
	}

	/**
	 * Shape of the query prop: shared keys plus each template type's.
	 *
	 * @return array
	 */
	public static function schema() {
		$types  = Template_Types::instance();
		$schema = array(
			'template_type'  => String_Prop_Type::make()->enum( array_keys( $types->all() ) )->default( $types->default_id() ),
			'posts_per_page' => Number_Prop_Type::make()->default( self::DEFAULT_PER_PAGE ),
			'query_id'       => String_Prop_Type::make()->default( '' ),
		);
		foreach ( $types->all() as $type ) {
			$schema = array_merge( $schema, array_diff_key( $type->get_schema_fragment(), $schema ) );
		}
		return Non_Overridable::schema( $schema );
	}

	/**
	 * Settings stored by the transformer.
	 *
	 * @param mixed $resolved Resolved query prop.
	 * @return array
	 */
	public static function settings_of( $resolved ) {
		return is_array( $resolved ) && isset( $resolved[ self::SETTINGS_KEY ] ) && is_array( $resolved[ self::SETTINGS_KEY ] ) ? $resolved[ self::SETTINGS_KEY ] : array();
	}

	/**
	 * Query id.
	 *
	 * @param array $settings Settings.
	 * @return string
	 */
	public static function id_of( array $settings ) {
		return isset( $settings['query_id'] ) && is_string( $settings['query_id'] ) ? $settings['query_id'] : '';
	}

	/**
	 * Page set by the loop.
	 *
	 * @param array $settings Settings.
	 * @return int
	 */
	public static function page_of( array $settings ) {
		return (int) ( isset( $settings[ self::PAGE_KEY ] ) ? $settings[ self::PAGE_KEY ] : 0 );
	}

	/**
	 * Item offset set by the loop.
	 *
	 * @param array $settings Settings.
	 * @return int
	 */
	public static function offset_of( array $settings ) {
		return (int) ( isset( $settings[ self::OFFSET_KEY ] ) ? $settings[ self::OFFSET_KEY ] : 0 );
	}

	/**
	 * Query var of a loop's page.
	 *
	 * @param string $loop_id Loop element id.
	 * @return string
	 */
	public static function page_var( $loop_id ) {
		return self::PAGE_VAR_PREFIX . $loop_id;
	}

	/**
	 * Current page of a loop, from the URL.
	 *
	 * @param string $loop_id Loop element id.
	 * @return int
	 */
	public static function current_page( $loop_id ) {
		$key  = self::page_var( $loop_id );
		$page = isset( $_GET[ $key ] ) ? (int) sanitize_text_field( wp_unslash( $_GET[ $key ] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read only page number.
		return $page > 0 ? $page : 1;
	}

	/**
	 * Builds the items for the settings.
	 *
	 * @param array                        $settings Settings.
	 * @param \Elementor\Element_Base|null $element  Element.
	 * @return Items
	 */
	public static function items( array $settings, $element = null ) {
		$types = Template_Types::instance();
		$id    = isset( $settings['template_type'] ) && is_string( $settings['template_type'] ) && '' !== $settings['template_type'] ? $settings['template_type'] : $types->default_id();
		$type  = $types->get( $id );
		if ( null === $type ) {
			$type = $types->get( $types->default_id() );
		}
		return $type ? $type->build_items( $settings, $element ) : Items::posts( new \WP_Query() );
	}
}
