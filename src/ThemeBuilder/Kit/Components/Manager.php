<?php
/**
 * Runs the kit components inside Elementor's kit processes.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\ThemeBuilder\Kit\Components;

use OpenBuilder\ThemeBuilder\Kit\Export_Runner as Theme_Export_Runner;
use OpenBuilder\ThemeBuilder\Kit\Legacy_Export_Runner as Legacy_Theme_Export_Runner;
use OpenBuilder\ThemeBuilder\Kit\Module as Kit_Module;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One export, one import and one revert runner (each in a current and a legacy flavour) carry every component.
 *
 * Elementor keys runners by a static name, so a runner per component would need a class per component and
 * module. Instead these runners walk the registry: for each component that is selected they call it,
 * catch whatever it throws, and keep a record per component. A component that fails never stops the others
 * and its own partial work is taken away at once.
 */
final class Manager {

	/**
	 * Name shared by the export, import and revert runners.
	 */
	const RUNNER_NAME = 'openbuilder-kit-components';

	/**
	 * Manifest key with what the export chose for each component, `false` for the ones left out.
	 */
	const MANIFEST_KEY = 'openbuilder-kit';

	/**
	 * Runs before the theme templates' export (priority 10) so both can write the `templates` manifest entry.
	 */
	const EXPORT_PRIORITY = 5;

	/**
	 * Runs after the content, taxonomy and theme template runners.
	 */
	const IMPORT_PRIORITY = 20;

	/**
	 * Manifest keys and top level folders of the kit that only Elementor's own runners may write.
	 *
	 * @var string[]
	 */
	private static $reserved = array(
		'name',
		'title',
		'description',
		'author',
		'version',
		'elementor_version',
		'created',
		'thumbnail',
		'site',
		'content',
		'wp-content',
		'taxonomies',
		'plugins',
		'site-settings',
		'manifest',
		self::MANIFEST_KEY,
	);

	/**
	 * Adds the export runner when a component exists.
	 *
	 * @param object $export Elementor export process.
	 */
	public static function register_export_runner( $export ) {
		if ( ! Registry::available() || ! method_exists( $export, 'register' ) ) {
			return;
		}
		$legacy = $export instanceof \Elementor\App\Modules\ImportExport\Processes\Export;
		$export->register( $legacy ? new Legacy_Export_Runner() : new Export_Runner(), self::EXPORT_PRIORITY );
	}

	/**
	 * Adds the import runner when a component exists.
	 *
	 * @param object $import Elementor import process.
	 */
	public static function register_import_runner( $import ) {
		if ( ! Registry::available() || ! method_exists( $import, 'register' ) ) {
			return;
		}
		$legacy = $import instanceof \Elementor\App\Modules\ImportExport\Processes\Import;
		$import->register( $legacy ? new Legacy_Import_Runner() : new Import_Runner(), self::IMPORT_PRIORITY );
	}

	/**
	 * Adds the revert runner. Always: a session made by a component that is gone still has things to take away.
	 *
	 * @param object $revert Elementor revert process.
	 */
	public static function register_revert_runner( $revert ) {
		if ( ! method_exists( $revert, 'register' ) ) {
			return;
		}
		$legacy = $revert instanceof \Elementor\App\Modules\ImportExport\Processes\Revert;
		$revert->register( $legacy ? new Legacy_Revert_Runner() : new Revert_Runner() );
	}

	/**
	 * Whether the current user may run a component.
	 *
	 * Kit processes are for administrators; a component may ask for more (`unfiltered_html`). A shell
	 * (WP-CLI) has no user and is trusted.
	 *
	 * @param string $capability Capability the component asks for besides `manage_options`.
	 * @return bool
	 */
	public static function allowed( $capability ) {
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			return true;
		}
		return current_user_can( 'manage_options' ) && ( '' === $capability || 'manage_options' === $capability || current_user_can( $capability ) );
	}

	/**
	 * Whether the export runner has anything to decide.
	 *
	 * @return bool
	 */
	public static function should_export() {
		return (bool) Registry::available();
	}

	/**
	 * Exports the selected components.
	 *
	 * @param array $data   Export runner data.
	 * @param bool  $legacy Whether the legacy kit module runs.
	 * @return array{files:array,manifest:array}
	 */
	public static function export( array $data, $legacy ) {
		$chosen    = array();
		$files     = array();
		$manifests = array();
		$templates = array();
		$problems  = array();
		$paths     = array();

		foreach ( Registry::available() as $name => $component ) {
			$chosen[ $name ] = false;

			if ( ! Selection::is_active( $component, $data, Component_Interface::CONTEXT_EXPORT ) ) {
				continue;
			}
			if ( ! self::allowed( $component->get_capability() ) ) {
				$problems[ $name ] = 'The current user may not export this component.';
				continue;
			}

			try {
				$result = self::normalize_export( $component, $component->export( $data ) );
			} catch ( \Throwable $error ) {
				$problems[ $name ] = Safe_Input::text( $error->getMessage(), 300 );
				continue;
			}

			// A path another component already wrote is not written twice.
			$clash = false;
			foreach ( $result['files'] as $file ) {
				if ( isset( $paths[ $file['path'] ] ) ) {
					$clash = true;
				}
			}
			if ( $clash ) {
				$problems[ $name ] = 'The component writes a file another component already wrote.';
				continue;
			}
			foreach ( $result['files'] as $file ) {
				$paths[ $file['path'] ] = true;
				$files[]                = $file;
			}
			foreach ( $result['manifest'] as $entry ) {
				if ( isset( $entry['templates'] ) ) {
					$templates += $entry['templates'];
					unset( $entry['templates'] );
				}
				if ( $entry ) {
					$manifests[] = $entry;
				}
			}

			$chosen[ $name ] = true;

			/**
			 * Fires after a component was exported.
			 *
			 * @param string $name   Component name.
			 * @param array  $result Normalized `files` and `manifest`.
			 */
			do_action( 'openbuilder/kit/component_exported', $name, $result );
		}

		$info = array(
			'version'    => 1,
			'components' => $chosen,
		);
		if ( $problems ) {
			$info['problems'] = $problems;
		}
		$manifest = array( array( self::MANIFEST_KEY => $info ) );
		foreach ( $manifests as $entry ) {
			$manifest[] = $entry;
		}

		if ( $templates ) {
			$manifest[] = array( 'templates' => self::merge_templates( $templates, $data, $legacy ) );
		}

		return array(
			'files'    => $files,
			'manifest' => $manifest,
		);
	}

	/**
	 * Joins the templates components export with the theme templates' manifest entries.
	 *
	 * Elementor merges the manifests of the runners with `+=`, so the runner that writes `templates` first
	 * is the only one heard. This runner goes first and writes both; the theme templates' own runner still
	 * writes its files and its manifest entry is the one Elementor then drops.
	 *
	 * @param array $templates Kit ID => summary of the components' templates.
	 * @param array $data      Export runner data.
	 * @param bool  $legacy    Whether the legacy kit module runs.
	 * @return array
	 */
	private static function merge_templates( array $templates, array $data, $legacy ) {
		$theme = array();
		if ( Kit_Module::wants_templates( $data ) ) {
			try {
				$runner = $legacy ? new Legacy_Theme_Export_Runner() : new Theme_Export_Runner();
				$result = $runner->export( $data );
				foreach ( isset( $result['manifest'] ) && is_array( $result['manifest'] ) ? $result['manifest'] : array() as $entry ) {
					if ( isset( $entry['templates'] ) && is_array( $entry['templates'] ) ) {
						$theme += $entry['templates'];
					}
				}
			} catch ( \Throwable $error ) {
				$theme = array();
			}
		}
		// A theme template keeps its ID: a component cannot claim it.
		return $theme + $templates;
	}

	/**
	 * Checks what a component returned from export().
	 *
	 * @param Component_Interface $component Component.
	 * @param mixed               $result    Return value.
	 * @return array{files:array,manifest:array}
	 * @throws \UnexpectedValueException When the shape is wrong or a path or key is not allowed.
	 */
	private static function normalize_export( Component_Interface $component, $result ) {
		if ( ! is_array( $result ) ) {
			throw new \UnexpectedValueException( 'The component returned no export data.' );
		}

		$raw_files = isset( $result['files'] ) && is_array( $result['files'] ) ? $result['files'] : array();
		if ( isset( $raw_files['path'] ) ) {
			$raw_files = array( $raw_files );
		}
		$raw_manifest = isset( $result['manifest'] ) && is_array( $result['manifest'] ) ? $result['manifest'] : array();

		$manifest  = array();
		$ids       = array();
		$templates = 'templates' === $component->get_group();
		foreach ( $raw_manifest as $entry ) {
			if ( ! is_array( $entry ) ) {
				throw new \UnexpectedValueException( 'A manifest entry is not an array.' );
			}
			foreach ( array_keys( $entry ) as $key ) {
				if ( ! is_string( $key ) || in_array( $key, self::$reserved, true ) || ( 'templates' === $key && ! $templates ) ) {
					throw new \UnexpectedValueException( 'The component writes a manifest key that is not its own.' );
				}
			}
			if ( isset( $entry['templates'] ) ) {
				if ( ! is_array( $entry['templates'] ) ) {
					throw new \UnexpectedValueException( 'The templates entry is not an array.' );
				}
				foreach ( array_keys( $entry['templates'] ) as $id ) {
					if ( ! preg_match( '/^[A-Za-z0-9_-]+$/', (string) $id ) ) {
						throw new \UnexpectedValueException( 'A template ID is not valid.' );
					}
					$ids[ (string) $id ] = true;
				}
			}
			$manifest[] = $entry;
		}

		$files = array();
		foreach ( $raw_files as $file ) {
			if ( ! is_array( $file ) || ! isset( $file['path'], $file['data'] ) || ! is_string( $file['path'] ) || ! Safe_Input::is_safe_relative_path( $file['path'] ) ) {
				throw new \UnexpectedValueException( 'A file of the component has no valid path.' );
			}
			$segments = explode( '/', $file['path'] );
			$top      = preg_replace( '/\.[^.]*$/', '', $segments[0] );
			if ( in_array( $top, self::$reserved, true ) ) {
				throw new \UnexpectedValueException( 'The component writes a file that is not its own.' );
			}
			if ( 'templates' === $top ) {
				// Template files are `templates/<id>` and only for IDs the component listed in the manifest.
				if ( ! $templates || 2 !== count( $segments ) || ! isset( $ids[ $segments[1] ] ) ) {
					throw new \UnexpectedValueException( 'A template file has no manifest entry.' );
				}
			}
			$has_extension = '' !== pathinfo( $file['path'], PATHINFO_EXTENSION );
			if ( $has_extension ? ! is_string( $file['data'] ) : ! is_array( $file['data'] ) ) {
				throw new \UnexpectedValueException( 'A file of the component has the wrong kind of content.' );
			}
			$files[] = array(
				'path' => $file['path'],
				'data' => $file['data'],
			);
		}

		return array(
			'files'    => $files,
			'manifest' => $manifest,
		);
	}

	/**
	 * Components an import takes part in: selected, carried by the kit and not left out when it was exported.
	 *
	 * @param array $data Import runner data.
	 * @return Component_Interface[]
	 */
	public static function import_candidates( array $data ) {
		$manifest = isset( $data['manifest'] ) && is_array( $data['manifest'] ) ? $data['manifest'] : array();
		$left_out = isset( $manifest[ self::MANIFEST_KEY ]['components'] ) && is_array( $manifest[ self::MANIFEST_KEY ]['components'] ) ? $manifest[ self::MANIFEST_KEY ]['components'] : array();

		$found = array();
		foreach ( Registry::available() as $name => $component ) {
			if ( ! Selection::is_active( $component, $data, Component_Interface::CONTEXT_IMPORT ) ) {
				continue;
			}
			if ( array_key_exists( $name, $left_out ) && false === $left_out[ $name ] ) {
				continue;
			}
			if ( ! self::kit_carries( $component, $manifest ) ) {
				continue;
			}
			$found[ $name ] = $component;
		}
		return $found;
	}

	/**
	 * Whether the manifest shows that the kit carries a component.
	 *
	 * @param Component_Interface $component Component.
	 * @param array               $manifest  Manifest.
	 * @return bool
	 */
	private static function kit_carries( Component_Interface $component, array $manifest ) {
		$keys = $component->get_manifest_keys();
		if ( ! $keys ) {
			return true;
		}
		foreach ( $keys as $key ) {
			if ( ! empty( $manifest[ $key ] ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Imports the selected components.
	 *
	 * @param array $data          Import runner data.
	 * @param array $imported_data What earlier runners imported.
	 * @return array{result:array,metadata:array} `result` goes back to Elementor, `metadata` is saved with the session.
	 * @throws \UnexpectedValueException Caught per component: a component's own problems.
	 */
	public static function import( array $data, array $imported_data ) {
		$session_id = isset( $data['session_id'] ) ? $data['session_id'] : '';
		$report     = array();
		$content    = array();
		$records    = array();

		if ( ! Session::is_valid_id( $session_id ) ) {
			return array(
				'result'   => array(
					self::RUNNER_NAME => array( 'components' => array() ),
				),
				'metadata' => array(),
			);
		}

		$running = $imported_data;
		foreach ( self::import_candidates( $data ) as $name => $component ) {
			if ( ! self::allowed( $component->get_capability() ) ) {
				$report[ $name ] = array(
					'status' => 'skipped',
					'reason' => 'The current user may not import this component.',
				);
				continue;
			}

			$session = Session::begin( $session_id, $name );
			try {
				$problems = array_values( array_filter( array_map( 'strval', (array) $component->validate_import( $data, $session ) ) ) );

				/**
				 * Extra checks of a component's kit input before anything is written.
				 *
				 * @param string[] $problems Problems found so far.
				 * @param string   $name     Component name.
				 * @param array    $data     Import runner data.
				 */
				$problems = array_values( array_filter( array_map( 'strval', (array) apply_filters( 'openbuilder/kit/component_validate_import', $problems, $name, $data ) ) ) );
				if ( $problems ) {
					throw new \UnexpectedValueException( implode( ' ', array_slice( $problems, 0, 5 ) ) );
				}

				$result = self::normalize_import( $component->import( $data, $running, $session ) );

				$content[ 'openbuilder-' . $name ]            = array(
					'succeed'         => $result['succeed'],
					'failed'          => $result['failed'],
					'succeed_summary' => $result['summary'],
				);
				$running['content'][ 'openbuilder-' . $name ] = $content[ 'openbuilder-' . $name ];

				$report[ $name ] = array(
					'status'  => 'imported',
					'summary' => $result['summary'],
					'failed'  => $result['failed'],
				);

				/**
				 * Fires after a component was imported.
				 *
				 * @param string  $name    Component name.
				 * @param array   $result  Normalized result.
				 * @param Session $session What the import created.
				 */
				do_action( 'openbuilder/kit/component_imported', $name, $result, $session );
			} catch ( \Throwable $error ) {
				// Whatever it created before failing is taken away at once; the record keeps what could not be.
				$session->rollback();
				$session->set_failure( $error->getMessage() );
				$report[ $name ] = array(
					'status' => 'failed',
					'reason' => Safe_Input::text( $error->getMessage(), 300 ),
				);
			}
			$records[ $name ] = $session->to_metadata();
		}

		return array(
			'result'   => array(
				'content'         => $content,
				self::RUNNER_NAME => array( 'components' => $report ),
			),
			'metadata' => $records ? array(
				'v'          => 1,
				'user'       => get_current_user_id(),
				'components' => $records,
			) : array(),
		);
	}

	/**
	 * Casts what a component returned from import().
	 *
	 * @param mixed $result Return value.
	 * @return array{succeed:array,failed:array,summary:array}
	 */
	private static function normalize_import( $result ) {
		$clean = array(
			'succeed' => array(),
			'failed'  => array(),
			'summary' => array(),
		);
		if ( ! is_array( $result ) ) {
			return $clean;
		}
		if ( isset( $result['succeed'] ) && is_array( $result['succeed'] ) ) {
			foreach ( $result['succeed'] as $old => $new ) {
				if ( is_scalar( $old ) && Safe_Input::id( $new ) ) {
					$clean['succeed'][ $old ] = Safe_Input::id( $new );
				}
			}
		}
		if ( isset( $result['failed'] ) && is_array( $result['failed'] ) ) {
			foreach ( $result['failed'] as $key => $message ) {
				if ( is_scalar( $key ) ) {
					$clean['failed'][ $key ] = Safe_Input::text( $message, 300 );
				}
			}
		}
		if ( isset( $result['summary'] ) && is_array( $result['summary'] ) ) {
			foreach ( $result['summary'] as $label => $count ) {
				if ( is_string( $label ) && is_numeric( $count ) ) {
					$clean['summary'][ Safe_Input::text( $label, 60 ) ] = (int) $count;
				}
			}
		}
		return $clean;
	}

	/**
	 * Whether the revert runner has anything to do for an import session.
	 *
	 * @param array $data Import session.
	 * @return bool
	 */
	public static function should_revert( array $data ) {
		return isset( $data['runners'] ) && is_array( $data['runners'] ) && array_key_exists( self::RUNNER_NAME, $data['runners'] );
	}

	/**
	 * Takes away what the session's components created, and only that.
	 *
	 * Per component, in the order of the record, backwards inside it:
	 * the record must name this session and component, the user must be the one who imported or an
	 * administrator, then every listed resource is checked again (marker, type, location) before it goes.
	 * The component's own revert() runs last.
	 *
	 * @param array $data Import session (`session_id`, `runners`).
	 * @return array Per component: `status` and `removed` / `kept` counts, or why it was skipped.
	 */
	public static function revert( array $data ) {
		$session_id = isset( $data['session_id'] ) ? $data['session_id'] : '';
		$metadata   = isset( $data['runners'][ self::RUNNER_NAME ] ) && is_array( $data['runners'][ self::RUNNER_NAME ] ) ? $data['runners'][ self::RUNNER_NAME ] : array();
		$records    = isset( $metadata['components'] ) && is_array( $metadata['components'] ) ? $metadata['components'] : array();
		$report     = array();

		if ( ! Session::is_valid_id( $session_id ) ) {
			return $report;
		}

		foreach ( $records as $name => $record ) {
			if ( ! is_string( $name ) || ! is_array( $record ) ) {
				continue;
			}
			try {
				$session = Session::from_metadata( $session_id, $name, $record );
			} catch ( \InvalidArgumentException $error ) {
				$report[ $name ] = array(
					'status' => 'skipped',
					'reason' => 'The record does not belong to this import session.',
				);
				continue;
			}

			$component  = Registry::get( $name );
			$capability = $component ? $component->get_capability() : 'manage_options';
			$is_owner   = ( defined( 'WP_CLI' ) && WP_CLI ) || get_current_user_id() === $session->get_user_id() || current_user_can( 'manage_options' );
			if ( ! $is_owner || ! self::allowed( $capability ) ) {
				$report[ $name ] = array(
					'status' => 'skipped',
					'reason' => 'The current user may not revert this import.',
				);
				continue;
			}

			$rows    = $session->revert_tracked();
			$removed = 0;
			foreach ( $rows as $row ) {
				$removed += $row['removed'] ? 1 : 0;
			}
			$status = array(
				'status'  => 'reverted',
				'removed' => $removed,
				'kept'    => count( $rows ) - $removed,
			);

			if ( $component ) {
				try {
					$component->revert( $session );
				} catch ( \Throwable $error ) {
					$status['status'] = 'partial';
					$status['reason'] = Safe_Input::text( $error->getMessage(), 300 );
				}
			}
			$report[ $name ] = $status;

			/**
			 * Fires after a component's part of an import session was reverted.
			 *
			 * @param string $name   Component name.
			 * @param array  $status Result.
			 * @param array  $rows   What happened to each listed resource.
			 */
			do_action( 'openbuilder/kit/component_reverted', $name, $status, $rows );
		}

		return $report;
	}
}
