<?php
/**
 * "Popups" in Elementor's sidebar menu.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Popups;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! interface_exists( '\Elementor\Core\Admin\EditorOneMenu\Interfaces\Menu_Item_Interface' ) ) {
	return;
}

/**
 * Templates group item that opens the popup list. With `$slug` set to the
 * free plugin's "Popups" upgrade item, it takes that item's place and hides it.
 */
class Menu_Item implements \Elementor\Core\Admin\EditorOneMenu\Interfaces\Menu_Item_Interface {

	/**
	 * Slug of the item this replaces, or empty for the real list item.
	 *
	 * @var string
	 */
	private $replaces;

	/**
	 * Constructor.
	 *
	 * @param string $replaces Slug of the item to hide.
	 */
	public function __construct( $replaces = '' ) {
		$this->replaces = (string) $replaces;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_capability(): string {
		return 'publish_posts';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_label(): string {
		return __( 'Popups', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_parent_slug(): string {
		return 'elementor';
	}

	/**
	 * {@inheritdoc}
	 */
	public function is_visible(): bool {
		return '' === $this->replaces;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_position(): int {
		return 70;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_slug(): string {
		return '' === $this->replaces ? Module::admin_url( true ) : $this->replaces;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_group_id(): string {
		return class_exists( '\Elementor\Modules\EditorOne\Classes\Menu_Config' ) ? \Elementor\Modules\EditorOne\Classes\Menu_Config::TEMPLATES_GROUP_ID : 'templates';
	}
}
