<?php
/**
 * Scans the site for content saved with the premium add-on.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Migration;

use OpenBuilder\Environment;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Builds the migration report: which premium widgets, templates and element
 * features the site uses, and which of them OpenBuilder renders today.
 *
 * Read only: the scanner never writes to posts or post meta.
 */
class Scanner {

	const REPORT_OPTION = 'openbuilder_migration_report';
	const BATCH_SIZE    = 200;

	/**
	 * Element settings that need premium features to render.
	 */
	const FEATURE_KEYS = array(
		'custom_css'                    => 'custom-css',
		'motion_fx_motion_fx_scrolling' => 'motion-effects',
		'motion_fx_motion_fx_mouse'     => 'motion-effects',
		'sticky'                        => 'sticky',
		'e_display_conditions'          => 'display-conditions',
		'_attributes'                   => 'custom-attributes',
	);

	/**
	 * Widget names OpenBuilder renders, keyed by name.
	 *
	 * @return array<string, bool>
	 */
	public static function supported_widgets() {
		$supported = array();
		foreach ( \OpenBuilder\ThemeBuilder\Module::WIDGETS as $class ) {
			$name               = self::widget_name_from_class( $class );
			$supported[ $name ] = true;
		}
		$supported['template']    = true;
		$supported['global']      = true; // Registered by the Forms family at boot.
		$supported['breadcrumbs'] = true; // Registered when an SEO plugin provides breadcrumbs, as before.
		foreach ( \OpenBuilder\Widgets\Registry::widget_names() as $name ) {
			$supported[ $name ] = true;
		}

		/**
		 * Filters the widget names OpenBuilder renders.
		 *
		 * @param array<string, bool> $supported Names.
		 */
		return apply_filters( 'openbuilder/migration/supported_widgets', $supported );
	}

	/**
	 * Maps a widget class to its stored name without instantiating Elementor objects.
	 *
	 * @param string $class Class name.
	 * @return string
	 */
	private static function widget_name_from_class( $class ) {
		$map   = array(
			'Site_Logo'           => 'theme-site-logo',
			'Site_Title'          => 'theme-site-title',
			'Page_Title'          => 'theme-page-title',
			'Post_Title'          => 'theme-post-title',
			'Post_Excerpt'        => 'theme-post-excerpt',
			'Post_Content'        => 'theme-post-content',
			'Post_Featured_Image' => 'theme-post-featured-image',
			'Archive_Title'       => 'theme-archive-title',
		);
		$short = substr( strrchr( $class, '\\' ), 1 );
		return isset( $map[ $short ] ) ? $map[ $short ] : strtolower( str_replace( '_', '-', $short ) );
	}

	/**
	 * Premium widget names with the wave that covers them.
	 *
	 * @return array<string, int>
	 */
	public static function premium_widgets() {
		$waves = include OPENBUILDER_PATH . 'data/premium-widgets.php';
		$names = array();
		foreach ( $waves as $wave => $list ) {
			foreach ( $list as $name ) {
				$names[ $name ] = (int) $wave;
			}
		}
		return $names;
	}

	/**
	 * Runs a full scan and stores the report.
	 *
	 * @return array Report.
	 */
	public function run() {
		global $wpdb;

		$premium   = self::premium_widgets();
		$supported = self::supported_widgets();
		$widgets   = array();
		$features  = array();
		$posts     = 0;
		$last_id   = 0;

		do {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Batched read of builder data for a one-off report.
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT pm.post_id, pm.meta_value FROM {$wpdb->postmeta} pm INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE pm.meta_key = '_elementor_data' AND pm.post_id > %d AND p.post_status IN ('publish','draft','private','future') AND p.post_type <> 'revision' ORDER BY pm.post_id ASC LIMIT %d",
					$last_id,
					self::BATCH_SIZE
				)
			);

			foreach ( $rows as $row ) {
				$last_id = (int) $row->post_id;
				$data    = json_decode( $row->meta_value, true );
				if ( ! is_array( $data ) ) {
					continue;
				}
				++$posts;
				$this->walk( $data, (int) $row->post_id, $premium, $widgets, $features );
			}
		} while ( count( $rows ) === self::BATCH_SIZE );

		$total_instances     = 0;
		$supported_instances = 0;
		foreach ( $widgets as $name => &$info ) {
			$info['supported'] = isset( $supported[ $name ] );
			$info['wave']      = isset( $premium[ $name ] ) ? $premium[ $name ] : 0;
			$info['posts']     = count( $info['posts'] );
			$total_instances  += $info['count'];
			if ( $info['supported'] ) {
				$supported_instances += $info['count'];
			}
		}
		unset( $info );

		uasort(
			$widgets,
			function ( $a, $b ) {
				return $b['count'] <=> $a['count'];
			}
		);

		foreach ( $features as &$feature ) {
			$feature['posts'] = count( $feature['posts'] );
		}
		unset( $feature );

		$report = array(
			'generated'           => time(),
			'posts_scanned'       => $posts,
			'widgets'             => $widgets,
			'features'            => $features,
			'templates'           => $this->count_templates(),
			'total_instances'     => $total_instances,
			'supported_instances' => $supported_instances,
			'health'              => $total_instances ? (int) floor( 100 * $supported_instances / $total_instances ) : 100,
		);

		update_option( self::REPORT_OPTION, $report, false );

		return $report;
	}

	/**
	 * Last stored report, or null.
	 *
	 * @return array|null
	 */
	public static function last_report() {
		$report = get_option( self::REPORT_OPTION );
		return is_array( $report ) ? $report : null;
	}

	/**
	 * Walks an element tree and counts premium widgets and features.
	 *
	 * @param array $elements Elements.
	 * @param int   $post_id  Post ID.
	 * @param array $premium  Premium names.
	 * @param array $widgets  Counter (by reference).
	 * @param array $features Counter (by reference).
	 */
	private function walk( array $elements, $post_id, array $premium, array &$widgets, array &$features ) {
		foreach ( $elements as $element ) {
			if ( ! is_array( $element ) ) {
				continue;
			}

			if ( isset( $element['widgetType'] ) && isset( $premium[ $element['widgetType'] ] ) ) {
				$name = (string) $element['widgetType'];
				if ( ! isset( $widgets[ $name ] ) ) {
					$widgets[ $name ] = array(
						'count' => 0,
						'posts' => array(),
					);
				}
				++$widgets[ $name ]['count'];
				$widgets[ $name ]['posts'][ $post_id ] = true;
			}

			if ( ! empty( $element['settings'] ) && is_array( $element['settings'] ) ) {
				foreach ( self::FEATURE_KEYS as $key => $feature ) {
					if ( ! empty( $element['settings'][ $key ] ) ) {
						if ( ! isset( $features[ $feature ] ) ) {
							$features[ $feature ] = array(
								'count' => 0,
								'posts' => array(),
							);
						}
						++$features[ $feature ]['count'];
						$features[ $feature ]['posts'][ $post_id ] = true;
					}
				}
			}

			if ( ! empty( $element['elements'] ) && is_array( $element['elements'] ) ) {
				$this->walk( $element['elements'], $post_id, $premium, $widgets, $features );
			}
		}
	}

	/**
	 * Counts templates per premium type.
	 *
	 * @return array<string, int>
	 */
	private function count_templates() {
		global $wpdb;
		$types        = Environment::PREMIUM_TEMPLATE_TYPES;
		$placeholders = implode( ',', array_fill( 0, count( $types ), '%s' ) );

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $placeholders is a list of %s generated from the constant array's length; tables are $wpdb->postmeta and $wpdb->posts.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT pm.meta_value AS type, COUNT(*) AS total FROM {$wpdb->postmeta} pm INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE pm.meta_key = '_elementor_template_type' AND p.post_status IN ('publish','draft','private') AND pm.meta_value IN ($placeholders) GROUP BY pm.meta_value",
				$types
			)
		);
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare,WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		$counts = array();
		foreach ( $rows as $row ) {
			$counts[ $row->type ] = (int) $row->total;
		}
		return $counts;
	}
}
