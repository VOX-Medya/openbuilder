<?php
/**
 * "Code" in Elementor's sidebar menu.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Effects;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! interface_exists( '\Elementor\Core\Admin\EditorOneMenu\Interfaces\Menu_Item_Interface' ) ) {
	return;
}

/**
 * Custom elements group item that opens the snippet list. With `$replaces` set
 * to the free plugin's "Code" upgrade item, it takes that item's place and hides it.
 */
class Custom_Code_Menu_Item implements \Elementor\Core\Admin\EditorOneMenu\Interfaces\Menu_Item_Interface {

	/**
	 * Slug of the free plugin's upgrade item.
	 */
	const PROMOTION_SLUG = 'elementor_custom_code';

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
		return Custom_Code::CAPABILITY;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_label(): string {
		return __( 'Code', 'openbuilder' );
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
		return 30;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_slug(): string {
		return '' === $this->replaces ? 'edit.php?post_type=' . Custom_Code::CPT : $this->replaces;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_group_id(): string {
		return class_exists( '\Elementor\Modules\EditorOne\Classes\Menu_Config' ) ? \Elementor\Modules\EditorOne\Classes\Menu_Config::CUSTOM_ELEMENTS_GROUP_ID : 'custom-elements';
	}
}
