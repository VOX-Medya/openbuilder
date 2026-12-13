<?php
/**
 * Local WP-CLI administration.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Cli;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WP-CLI commands for modules, theme builder templates, caches and migration.
 */
class Commands {
	/**
	 * Registers the WP-CLI commands.
	 */
	public function register() {
		if ( defined( 'ELEMENTOR_PRO_VERSION' ) || ! defined( 'WP_CLI' ) || ! WP_CLI ) {
			return;
		}
		\WP_CLI::add_command( 'openbuilder modules list', array( $this, 'modules_list' ) );
		foreach ( array( 'enable', 'disable' ) as $action ) {
			\WP_CLI::add_command(
				'openbuilder modules ' . $action,
				function ( $args ) use ( $action ) {
					$this->authorize();
					if ( 1 !== count( $args ) || ! ( new \OpenBuilder\Modules() )->set_active( $args[0], 'enable' === $action ) ) {
						\WP_CLI::error( 'Supply one valid, available module ID.' );
					}
					\WP_CLI::success( 'Module ' . $args[0] . ( 'enable' === $action ? ' enabled.' : ' disabled.' ) );
				},
				array( 'synopsis' => '<id>' )
			);
		}
		\WP_CLI::add_command( 'openbuilder theme-builder list', array( $this, 'templates_list' ) );
		\WP_CLI::add_command( 'openbuilder theme-builder clear-conditions', array( $this, 'clear_conditions' ) );
		\WP_CLI::add_command( 'openbuilder cache clear', array( $this, 'cache_clear' ) );
		\WP_CLI::add_command( 'openbuilder migrate status', array( $this, 'migration_status' ) );
	}

	/**
	 * Stops the command unless it runs with administrator rights.
	 */
	private function authorize() {
		if ( defined( 'ELEMENTOR_PRO_VERSION' ) ) {
			\WP_CLI::error( 'OpenBuilder commands are disabled while Elementor Pro is active.' );
		}
		// WP-CLI's default, userless invocation is authorized by local shell access.
		// Explicit --user impersonation must have the same rights as the admin UI.
		if ( get_current_user_id() && ! current_user_can( 'manage_options' ) ) {
			\WP_CLI::error( 'The selected user cannot manage OpenBuilder.' );
		}
	}

	/**
	 * Lists the modules and whether each is active.
	 */
	public function modules_list() {
		$this->authorize();
		$modules = new \OpenBuilder\Modules();
		$rows    = array();
		foreach ( $modules->definitions() as $id => $definition ) {
			$rows[] = array(
				'id'      => $id,
				'title'   => $definition['title'],
				'status'  => $definition['status'],
				'enabled' => $modules->is_active( $id ) ? 'yes' : 'no',
			);
		}
		\WP_CLI\Utils\format_items( 'table', $rows, array( 'id', 'title', 'status', 'enabled' ) );
	}

	/**
	 * Lists the theme builder templates.
	 */
	public function templates_list() {
		$this->authorize();
		$rows  = array();
		$posts = get_posts(
			array(
				'post_type'   => 'elementor_library',
				'post_status' => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'numberposts' => -1,
				'orderby'     => 'ID',
				'order'       => 'ASC',
			)
		);
		foreach ( $posts as $post ) {
			$type   = get_post_meta( $post->ID, '_elementor_template_type', true );
			$rows[] = array(
				'id'         => $post->ID,
				'title'      => $post->post_title,
				'type'       => $type,
				'status'     => $post->post_status,
				'conditions' => wp_json_encode( get_post_meta( $post->ID, '_elementor_conditions', true ) ?: array() ),
			);
		}
		\WP_CLI\Utils\format_items( 'table', $rows, array( 'id', 'title', 'type', 'status', 'conditions' ) );
	}

	/**
	 * Rebuilds the stored display conditions of the theme builder templates.
	 */
	private function rebuild_conditions() {
		if ( ! ( new \OpenBuilder\Modules() )->is_active( 'theme-builder' ) ) {
			\WP_CLI::error( 'Enable the theme-builder module before rebuilding its conditions.' );
		}
		$manager = \OpenBuilder\ThemeBuilder\Module::instance()->get_conditions_manager();
		$manager->get_cache()->regenerate();
		$manager->clear_location_cache();
	}

	/**
	 * Clears the cached theme builder conditions.
	 */
	public function clear_conditions() {
		$this->authorize();
		$this->rebuild_conditions();
		\WP_CLI::success( 'Theme Builder conditions cache rebuilt.' );
	}

	/**
	 * Clears the generated CSS and conditions caches.
	 */
	public function cache_clear() {
		$this->authorize();
		\OpenBuilder\Support\CacheReset::clear_now();
		\OpenBuilder\Environment::reset();
		delete_option( \OpenBuilder\Widgets\Assets\Fonts::FONTS );
		delete_option( \OpenBuilder\Widgets\Assets\Fonts::TYPES );
		delete_option( \OpenBuilder\Widgets\Assets\Icons::OPTION );
		foreach ( array( 'openbuilder', 'openbuilder_toolset_gallery' ) as $group ) {
			if ( function_exists( 'wp_cache_supports' ) && wp_cache_supports( 'flush_group' ) ) {
				wp_cache_flush_group( $group );
			}
		}
		if ( ( new \OpenBuilder\Modules() )->is_active( 'theme-builder' ) ) {
			$this->rebuild_conditions();
		}
		\WP_CLI::success( 'Elementor CSS and OpenBuilder caches cleared.' );
	}

	/**
	 * Prints the migration report.
	 */
	public function migration_status() {
		$this->authorize();
		$report = \OpenBuilder\Migration\Scanner::last_report();
		\WP_CLI::line( $report ? wp_json_encode( $report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) : 'No migration scan has been recorded.' );
	}
}
