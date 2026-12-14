<?php
/**
 * Capability names of Notes.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Notes\Database;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The capability names the premium add-on saves in roles and users. They keep the
 * add-on's spelling, so permissions given there keep working here and the other
 * way round. The map_meta_cap rules that use them come with the permissions package.
 */
class Note_Capabilities {

	const CREATE_NOTES              = 'create_notes_elementor-pro';
	const EDIT_NOTES                = 'edit_notes_elementor-pro';
	const EDIT_OTHERS_NOTES         = 'edit_others_notes_elementor-pro';
	const DELETE_NOTES              = 'delete_notes_elementor-pro';
	const DELETE_OTHERS_NOTES       = 'delete_others_notes_elementor-pro';
	const READ_NOTES                = 'read_notes_elementor-pro';
	const READ_OTHERS_PRIVATE_NOTES = 'read_others_private_notes_elementor-pro';

	/**
	 * Every capability, including the administrator-only ones.
	 *
	 * @return string[]
	 */
	public static function all() {
		return array_merge(
			self::basic(),
			array(
				self::EDIT_OTHERS_NOTES,
				self::DELETE_OTHERS_NOTES,
				self::READ_OTHERS_PRIVATE_NOTES,
			)
		);
	}

	/**
	 * The capabilities of a regular Notes user.
	 *
	 * @return string[]
	 */
	public static function basic() {
		return array(
			self::CREATE_NOTES,
			self::EDIT_NOTES,
			self::DELETE_NOTES,
			self::READ_NOTES,
		);
	}
}
