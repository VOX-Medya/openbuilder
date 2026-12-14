<?php
/**
 * Contract of one kit component.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\ThemeBuilder\Kit\Components;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A part of a site that can travel in a kit next to the theme templates: ordinary saved templates, global
 * widgets, custom code, custom fonts, custom icon packs.
 *
 * One class implements it for both kit modules (the current one and the legacy one that `wp elementor kit`
 * uses): the runners in this folder call it. A component never talks to Elementor's processes itself.
 *
 * Rules every component follows:
 *
 * - Nothing in a kit is executed. Read kit files with Safe_Input (JSON only, paths confined to the
 *   extracted folder) and validate every value before it is stored.
 * - Validate in validate_import() before anything is written; write only through the Session so that
 *   every resource it creates is recorded and can be taken away again.
 * - Mark only resources the import created. A reused post, attachment or file is never tracked, because
 *   a revert deletes what is tracked.
 */
interface Component_Interface {

	/**
	 * Export side of a selection.
	 */
	const CONTEXT_EXPORT = 'export';

	/**
	 * Import side of a selection.
	 */
	const CONTEXT_IMPORT = 'import';

	/**
	 * Unique slug: lower case letters, digits and dashes. Pro's names where one exists (`custom-code`).
	 *
	 * @return string
	 */
	public function get_name(): string;

	/**
	 * Name shown in the selection screen.
	 *
	 * @return string
	 */
	public function get_label(): string;

	/**
	 * One sentence under the name in the selection screen.
	 *
	 * @return string
	 */
	public function get_description(): string;

	/**
	 * Part of the kit the component belongs to: `settings` or `templates`. It is the `include` entry the
	 * process must carry and the key of the `customization` object that holds the flag.
	 *
	 * @return string
	 */
	public function get_group(): string;

	/**
	 * Key of the flag inside the group, Pro's spelling: `customCode` in `settings`, `siteTemplates` in `templates`.
	 *
	 * @return string
	 */
	public function get_flag(): string;

	/**
	 * Whether the component can run here (its module switch is on, its storage exists).
	 *
	 * @return bool
	 */
	public function is_available(): bool;

	/**
	 * Whether the component is selected when nobody chose.
	 *
	 * @param string $context CONTEXT_EXPORT or CONTEXT_IMPORT.
	 * @return bool
	 */
	public function default_selected( string $context ): bool;

	/**
	 * Whether only an explicit choice of the user switches the component on.
	 *
	 * True for parts that run on the site's pages once imported (custom code). The stock screens send no
	 * flag for it, so they never switch it on; a request flag of OpenBuilder's own or the choice saved in
	 * the selection screen does.
	 *
	 * @param string $context CONTEXT_EXPORT or CONTEXT_IMPORT.
	 * @return bool
	 */
	public function requires_explicit_selection( string $context ): bool;

	/**
	 * Capability the user needs besides `manage_options` (for example `unfiltered_html`).
	 *
	 * @return string
	 */
	public function get_capability(): string;

	/**
	 * Manifest keys whose presence shows that a kit carries the component.
	 *
	 * @return string[]
	 */
	public function get_manifest_keys(): array;

	/**
	 * Exports the component.
	 *
	 * @param array $data Runner data (`include`, `customization`, ...).
	 * @return array{files:array,manifest:array} Same shape as an Elementor export runner. A `templates` key in
	 *                                           a manifest entry is merged with the theme templates'.
	 * @throws \Exception When the component cannot be exported; nothing of it is written then.
	 */
	public function export( array $data ): array;

	/**
	 * Checks the kit's input for the component before anything is written.
	 *
	 * @param array   $data    Runner data (`manifest`, `extracted_directory_path`, ...).
	 * @param Session $session Session of this component.
	 * @return string[] Problems found; empty when the input is fine.
	 */
	public function validate_import( array $data, Session $session ): array;

	/**
	 * Imports the component and records what it created in the session.
	 *
	 * @param array   $data          Runner data.
	 * @param array   $imported_data What the runners before it imported (IDs of earlier components under `content`).
	 * @param Session $session       Session of this component.
	 * @return array{succeed?:array,failed?:array,summary?:array} `succeed` maps kit IDs to new IDs.
	 * @throws \Exception When the import cannot continue; what was created so far is taken away.
	 */
	public function import( array $data, array $imported_data, Session $session ): array;

	/**
	 * Takes back what only the component itself knows about (restores a setting, rebuilds a file).
	 *
	 * Posts, terms and files the session tracked are removed before this runs.
	 *
	 * @param Session $session Session as recorded by the import.
	 */
	public function revert( Session $session ): void;
}
