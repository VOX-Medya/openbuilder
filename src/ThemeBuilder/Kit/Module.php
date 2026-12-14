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
use OpenBuilder\ThemeBuilder\Kit\Components\Admin as Components_Admin;
use OpenBuilder\ThemeBuilder\Kit\Components\Manager as Components_Manager;
use OpenBuilder\ThemeBuilder\Module as ThemeBuilder;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers runners with Elementor's kit export, import and revert.
 *
 * The theme templates have the runners in this folder. Everything else that can travel in a kit (ordinary
 * templates, global widgets, custom code, fonts, icon packs) is a component (see Components\Component_Interface)
 * carried by one more set of runners, Components\Manager.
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
	 * Hooks the actions Elementor fires while it builds a kit process.
	 *
	 * Two kit modules exist: the current one (`import-export-customization`, used by the
	 * Tools screens and REST) and the legacy one that `wp elementor kit` still uses.
	 *
	 * @return bool Whether the hooks were added.
	 */
	public function register() {
		if ( $this->premium_active ) {
			return false;
		}

		foreach ( array(
			'elementor/import-export-customization/',
			'elementor/import-export/',
		) as $prefix ) {
			add_action( $prefix . 'export-kit', array( $this, 'register_export_runner' ) );
			add_action( $prefix . 'import-kit', array( $this, 'register_import_runner' ) );
			add_action( $prefix . 'revert-kit', array( $this, 'register_revert_runner' ) );
		}

		add_filter( 'elementor/import/get_default_settings_conflicts', array( $this, 'add_location_conflicts' ), 10, 2 );

		// Selection screen of the other kit components (ordinary templates, global widgets, custom code, fonts, icons).
		Components_Admin::register();
		return true;
	}

	/**
	 * Adds the export runner.
	 *
	 * Elementor's screens on a site without the premium add-on never ask for templates, so
	 * theme templates are added to the export unless the filter `openbuilder/kit/include_templates` says no.
	 *
	 * @param object $export Elementor export process.
	 */
	public function register_export_runner( $export ) {
		$legacy = $export instanceof \Elementor\App\Modules\ImportExport\Processes\Export;
		$runner = $legacy ? new Legacy_Export_Runner() : new Export_Runner();
		$export->register( $runner, self::RUNNER_PRIORITY );
		if ( $runner->find_template_ids() ) {
			$this->add_templates_to_include( $export, 'export' );
		}

		// The other kit components share one runner; it does nothing while none is registered.
		Components_Manager::register_export_runner( $export );
	}

	/**
	 * Adds the import runner, and imports the kit's theme templates when the screen did not ask for them.
	 *
	 * @param object $import Elementor import process.
	 */
	public function register_import_runner( $import ) {
		$legacy = $import instanceof \Elementor\App\Modules\ImportExport\Processes\Import;
		$runner = $legacy ? new Legacy_Import_Runner() : new Import_Runner();
		// The legacy import screen sends the override choice explicitly. Without a choice (the CLI) the
		// process defaults to overriding every conflict, which would take occupied locations undecided.
		if ( $legacy && ! ( defined( 'WP_CLI' ) && WP_CLI ) && method_exists( $import, 'get_settings_selected_override_conditions' ) ) {
			$runner->with_override_ids( (array) $import->get_settings_selected_override_conditions() );
		}
		$import->register( $runner, self::RUNNER_PRIORITY );

		$manifest = method_exists( $import, 'get_manifest' ) ? $import->get_manifest() : array();
		if ( ! empty( $manifest['templates'] ) && is_array( $manifest['templates'] ) && array_intersect( array_column( $manifest['templates'], 'doc_type' ), self::document_types() ) ) {
			$this->add_templates_to_include( $import, 'import' );
		}

		Components_Manager::register_import_runner( $import );
	}

	/**
	 * Adds the revert runner.
	 *
	 * @param object $revert Elementor revert process.
	 */
	public function register_revert_runner( $revert ) {
		$legacy = $revert instanceof \Elementor\App\Modules\ImportExport\Processes\Revert;
		$revert->register( $legacy ? new Legacy_Revert_Runner() : new Revert_Runner() );
		Components_Manager::register_revert_runner( $revert );
	}

	/**
	 * Adds `templates` to what a kit process includes, when the request left it out.
	 *
	 * @param object $process Export or import process.
	 * @param string $context `export` or `import`.
	 */
	private function add_templates_to_include( $process, $context ) {
		$include = $process->get_settings_include();
		if ( ! is_array( $include ) || in_array( 'templates', $include, true ) ) {
			return;
		}
		$customization = method_exists( $process, 'get_settings_customization' ) ? $process->get_settings_customization() : null;
		if ( ! self::wants_templates(
			array(
				'include'       => array( 'templates' ),
				'customization' => $customization,
			)
		) ) {
			return;
		}

		/**
		 * Whether theme templates travel in a kit although the request did not list `templates`.
		 *
		 * Elementor's own screens leave templates out on a site without the premium add-on.
		 *
		 * @param bool   $include Default true.
		 * @param string $context `export` or `import`.
		 * @param object $process Elementor kit process.
		 */
		if ( apply_filters( 'openbuilder/kit/include_templates', true, $context, $process ) ) {
			$process->settings_include( array_merge( $include, array( 'templates' ) ) );
		}
	}

	/**
	 * Lists, for the import screen, the kit templates whose place on this site is already taken.
	 *
	 * Same shape the premium add-on returns: kit template ID => templates that hold the place.
	 *
	 * @param array $conflicts Conflicts so far.
	 * @param array $templates Manifest `templates` entries.
	 * @return array
	 */
	public function add_location_conflicts( $conflicts, $templates ) {
		$conflicts = (array) $conflicts;
		$manager   = ThemeBuilder::instance()->get_conditions_manager();
		$refs      = new Condition_Refs( $manager );
		$types     = self::document_types();

		foreach ( (array) $templates as $id => $settings ) {
			if ( ! is_array( $settings ) || empty( $settings['doc_type'] ) || empty( $settings['location'] ) || ! in_array( $settings['doc_type'], $types, true ) ) {
				continue;
			}
			$resolved = $refs->resolve_all( $refs->entries_from_manifest( $settings ) );
			foreach ( $resolved['conditions'] as $condition ) {
				if ( 0 !== strpos( $condition, 'include/' ) ) {
					continue;
				}
				$held = $manager->get_conditions_conflicts_by_location( $condition, $settings['location'] );
				if ( $held ) {
					$conflicts[ $id ] = isset( $conflicts[ $id ] ) ? array_merge( $conflicts[ $id ], $held ) : $held;
				}
			}
		}

		return $conflicts;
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
