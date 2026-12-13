<?php
/**
 * Elementor Kit export and import for theme templates.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\ThemeBuilder\Kit;

use Elementor\Plugin;
use Elementor\TemplateLibrary\Source_Local;
use OpenBuilder\ThemeBuilder\Documents\Theme_Document;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers runners with Elementor's kit export, import and revert.
 *
 * Elementor's own templates runners work only with the premium add-on, so
 * without it a kit carries no theme templates. These runners fill that gap:
 * they export header, footer, single, archive, popup, loop item and the other
 * theme builder templates with their display conditions, bring them back with
 * the conditions remapped to the importing site, and take them away again on
 * revert. With the premium add-on active nothing is registered.
 */
class Module {

	/**
	 * Name shared by the export, import and revert runners.
	 */
	const RUNNER_NAME = 'openbuilder-theme-templates';

	/**
	 * Runs after the content and taxonomy runners so conditions can follow their new IDs.
	 */
	const RUNNER_PRIORITY = 10;

	/**
	 * Whether the premium add-on is active.
	 *
	 * @var bool
	 */
	private $premium_active;

	/**
	 * Constructor.
	 *
	 * @param bool|null $premium_active Override for tests; null reads the environment.
	 */
	public function __construct( $premium_active = null ) {
		$this->premium_active = null === $premium_active ? defined( 'ELEMENTOR_PRO_VERSION' ) : (bool) $premium_active;
	}

	/**
	 * Hooks the three actions Elementor fires while it builds a kit process.
	 *
	 * @return bool Whether the hooks were added.
	 */
	public function register() {
		if ( $this->premium_active ) {
			return false;
		}

		add_action( 'elementor/import-export-customization/export-kit', array( $this, 'register_export_runner' ) );
		add_action( 'elementor/import-export-customization/import-kit', array( $this, 'register_import_runner' ) );
		add_action( 'elementor/import-export-customization/revert-kit', array( $this, 'register_revert_runner' ) );
		return true;
	}

	/**
	 * Adds the export runner.
	 *
	 * @param object $export Elementor export process.
	 */
	public function register_export_runner( $export ) {
		$export->register( new Export_Runner(), self::RUNNER_PRIORITY );
	}

	/**
	 * Adds the import runner.
	 *
	 * @param object $import Elementor import process.
	 */
	public function register_import_runner( $import ) {
		$import->register( new Import_Runner(), self::RUNNER_PRIORITY );
	}

	/**
	 * Adds the revert runner.
	 *
	 * @param object $revert Elementor revert process.
	 */
	public function register_revert_runner( $revert ) {
		$revert->register( new Revert_Runner() );
	}

	/**
	 * Document types that belong in a kit: every theme builder type kept in the template library.
	 *
	 * Custom code is left out: it lives in its own post type with its code in meta.
	 *
	 * @return string[]
	 */
	public static function document_types() {
		$types = array();
		foreach ( Plugin::$instance->documents->get_document_types() as $name => $class ) {
			if ( ! is_subclass_of( $class, Theme_Document::class ) ) {
				continue;
			}
			$cpt = (array) $class::get_property( 'cpt' );
			if ( $cpt && ! in_array( Source_Local::CPT, $cpt, true ) ) {
				continue;
			}
			$types[] = $name;
		}
		return $types;
	}

	/**
	 * Whether the user left theme templates in the kit.
	 *
	 * Without a choice they are in. A screen that sends `customization.templates.themeBuilder.enabled = false` turns them off.
	 *
	 * @param array $data Runner data with `include` and `customization`.
	 * @return bool
	 */
	public static function wants_templates( array $data ) {
		if ( empty( $data['include'] ) || ! in_array( 'templates', (array) $data['include'], true ) ) {
			return false;
		}
		$choice = isset( $data['customization']['templates']['themeBuilder'] ) ? $data['customization']['templates']['themeBuilder'] : null;
		if ( is_array( $choice ) && array_key_exists( 'enabled', $choice ) && ! $choice['enabled'] ) {
			return false;
		}
		return true;
	}
}
