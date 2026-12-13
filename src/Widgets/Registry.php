<?php
/**
 * Widget families: discovers and loads widget groups and their assets.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Each folder in src/Widgets with a family.php file is one family. The file
 * returns an array:
 *
 *  - widgets: widget class names.
 *  - styles:  handle => array( file, responsive?, rtl?, deps? ). Files live in
 *             assets/css/widgets. Handles match the names saved pages expect.
 *  - scripts: handle => array( file, deps?, version? ). Files live in assets/js
 *             or assets/lib.
 *  - boot:    class names with a register() method (features, hooks).
 *  - requires: class name prefix => Elementor class (or list of them) the widgets starting
 *             with that prefix extend or need. Older Elementor versions lack some of those classes, so the
 *             widget is skipped instead of failing while it loads. A value starting with
 *             "control:" names a control type that has to be registered instead.
 *  - module:  module slug that switches the family on and off. Without this key the
 *             family follows "widgets"; an empty string means it is always on.
 *
 * Families only add files, so they can be built side by side.
 */
final class Registry {

	/**
	 * Loaded family configurations.
	 *
	 * @var array<string, array>|null
	 */
	/**
	 * Prefix of the transient that caches Elementor's remote info feed
	 * (Elementor\Api::TRANSIENT_KEY_PREFIX).
	 */
	const INFO_TRANSIENT_PREFIX = 'elementor_remote_info_api_data_';

	/**
	 * Prefix of a "requires" value that names a control type, not a class.
	 */
	const CONTROL_REQUIREMENT = 'control:';

	/**
	 * Registered widget families, loaded on first use.
	 *
	 * @var array|null
	 */
	private static $families = null;

	/**
	 * Names of the widgets this plugin registered in this request.
	 *
	 * @var array<string, true>
	 */
	private static $own_widgets = array();

	/**
	 * Family configurations keyed by folder name.
	 *
	 * @return array<string, array>
	 */
	public static function families() {
		if ( null !== self::$families ) {
			return self::$families;
		}

		self::$families = array();
		$modules        = new \OpenBuilder\Modules();
		$files          = glob( __DIR__ . '/*/family.php' );
		sort( $files );
		foreach ( (array) $files as $file ) {
			$config = include $file;
			if ( is_array( $config ) ) {
				$module = array_key_exists( 'module', $config ) ? (string) $config['module'] : 'widgets';
				if ( '' !== $module && ! $modules->is_active( $module ) ) {
					continue; // Switched off on the Modules screen.
				}
			}
			if ( is_array( $config ) ) {
				self::$families[ basename( dirname( $file ) ) ] = $config + array(
					'widgets' => array(),
					'styles'  => array(),
					'scripts' => array(),
					'boot'    => array(),
				);
			}
		}

		/**
		 * Filters the widget families.
		 *
		 * @param array $families Family configurations.
		 */
		self::$families = apply_filters( 'openbuilder/widgets/families', self::$families );

		return self::$families;
	}

	/**
	 * Forgets the loaded families, so the next call reads the switches again.
	 */
	public static function reset() {
		self::$families = null;
	}

	/**
	 * Widget names this plugin leaves unregistered on purpose: the store widgets
	 * while WooCommerce is off and the breadcrumbs without an SEO plugin. Pro does
	 * not offer them in those cases either, so no locked placeholder is shown.
	 *
	 * @return string[]
	 */
	public static function withheld_widget_names() {
		$names = array();
		foreach ( self::families() as $family ) {
			if ( ! empty( $family['withheld'] ) ) {
				$names = array_merge( $names, array_values( (array) $family['withheld'] ) );
			}
		}
		if ( isset( self::families()['Site'] ) && ! \OpenBuilder\Widgets\Site\Breadcrumbs_Integration::is_enabled() ) {
			$names[] = 'breadcrumbs';
		}
		return array_values( array_unique( $names ) );
	}

	/**
	 * Saved widget names this plugin renders, for the migration scan.
	 *
	 * @return string[]
	 */
	public static function widget_names() {
		$names = array();
		foreach ( self::families() as $family ) {
			foreach ( $family['widgets'] as $name => $class ) {
				$names[] = is_string( $name ) ? $name : self::name_from_class( $class );
			}
		}
		return array_values( array_unique( array_filter( $names ) ) );
	}

	/**
	 * Widget name from a class without instantiating Elementor objects.
	 *
	 * @param string $class Class name.
	 * @return string
	 */
	private static function name_from_class( $class ) {
		if ( defined( $class . '::NAME' ) ) {
			return constant( $class . '::NAME' );
		}
		return '';
	}

	/**
	 * Hooks into WordPress and Elementor.
	 */
	public function register() {
		foreach ( self::families() as $family ) {
			foreach ( $family['boot'] as $class ) {
				if ( class_exists( $class ) ) {
					( new $class() )->register();
				}
			}
		}

		add_action( 'elementor/widgets/register', array( $this, 'register_widgets' ) );
		add_filter( 'elementor/widgets/is_widget_enabled', array( $this, 'skip_promotion_placeholder' ), 20, 2 ); // After Elementor's element manager filter, which ignores the value it gets.
		add_action( 'elementor/widgets/register', array( $this, 'collect_own_widgets' ), 9999 );
		if ( defined( 'ELEMENTOR_VERSION' ) ) {
			add_filter( 'transient_' . self::INFO_TRANSIENT_PREFIX . ELEMENTOR_VERSION, array( $this, 'drop_promotion_widgets' ) );
		}
		add_action( 'elementor/frontend/after_register_styles', array( $this, 'register_styles' ) );
		add_action( 'elementor/frontend/before_register_scripts', array( $this, 'register_scripts' ) );
		add_filter( 'elementor/core/breakpoints/get_stylesheet_template', array( $this, 'responsive_templates' ) );
	}

	/**
	 * Registers widgets.
	 *
	 * @param \Elementor\Widgets_Manager $widgets Widgets manager.
	 */
	public function register_widgets( $widgets ) {
		foreach ( self::families() as $family ) {
			foreach ( $family['widgets'] as $class ) {
				if ( self::requirements_met( $family, $class ) && class_exists( $class ) ) {
					$widgets->register( new $class() );
				}
			}
		}
	}

	/**
	 * Whether the Elementor classes a widget class builds on exist in the
	 * running Elementor version. Checked before the widget class loads, because
	 * loading a class whose parent is missing is a fatal error.
	 *
	 * @param array  $family Family configuration.
	 * @param string $class  Widget class name.
	 * @return bool
	 */
	public static function requirements_met( $family, $class ) {
		if ( empty( $family['requires'] ) || ! is_array( $family['requires'] ) ) {
			return true;
		}
		foreach ( $family['requires'] as $prefix => $list ) {
			if ( 0 !== strpos( $class, $prefix ) ) {
				continue;
			}
			foreach ( (array) $list as $needed ) {
				if ( 0 === strpos( $needed, self::CONTROL_REQUIREMENT ) ) {
					// A control type; Elementor registers some only while a feature is on.
					$plugin = \Elementor\Plugin::$instance;
					if ( ! $plugin->controls_manager->get_control( substr( $needed, strlen( self::CONTROL_REQUIREMENT ) ) ) ) {
						return false;
					}
				} elseif ( ! class_exists( $needed ) ) {
					return false;
				}
			}
		}
		return true;
	}

	/**
	 * Keeps the free plugin's "upgrade" placeholders from replacing real widgets.
	 *
	 * Without the add-on, Elementor registers an empty Pro_Widget_Promotion for
	 * every add-on widget name it gets from its remote info feed. That runs on the
	 * same hook as ours, after it, and would overwrite the widget registered under
	 * that name, so saved pages would render empty widgets. A placeholder is only
	 * skipped when a real widget already holds its name.
	 *
	 * @param bool                   $enabled Whether the widget gets registered.
	 * @param \Elementor\Widget_Base $widget  Widget being registered.
	 * @return bool
	 */
	public function skip_promotion_placeholder( $enabled, $widget ) {
		if ( ! $enabled || ! $widget instanceof \Elementor\Modules\Promotions\Widgets\Pro_Widget_Promotion ) {
			return $enabled;
		}
		// Withheld on purpose: Pro offers nothing under these names, whatever feed data Elementor has in hand.
		if ( in_array( $widget->get_name(), self::withheld_widget_names(), true ) ) {
			return false;
		}
		$existing = \Elementor\Plugin::$instance->widgets_manager->get_widget_types( $widget->get_name() );
		return ! $existing || $existing instanceof \Elementor\Modules\Promotions\Widgets\Pro_Widget_Promotion;
	}

	/**
	 * Remembers every widget this plugin registered, from any module (theme
	 * elements, template, breadcrumbs, forms and the widget families).
	 *
	 * @param \Elementor\Widgets_Manager $widgets Widgets manager.
	 */
	public function collect_own_widgets( $widgets ) {
		foreach ( $widgets->get_widget_types() as $name => $widget ) {
			if ( 0 === strpos( get_class( $widget ), 'OpenBuilder\\' ) ) {
				self::$own_widgets[ $name ] = true;
			}
		}
	}

	/**
	 * Removes the widgets this plugin provides from the free plugin's list of
	 * "Pro" widgets.
	 *
	 * Elementor reads that list from its cached remote info feed. Widgets on it
	 * get a locked "upgrade" view in the editor panel and canvas instead of their
	 * own view, so nested widgets (mega menu, nested carousel, off-canvas) could
	 * not hold child containers and every real widget showed as a Pro teaser.
	 *
	 * @param mixed $data Cached feed data.
	 * @return mixed
	 */
	public function drop_promotion_widgets( $data ) {
		if ( ! is_array( $data ) || empty( $data['pro_widgets'] ) || ! is_array( $data['pro_widgets'] ) ) {
			return $data;
		}
		$own = self::$own_widgets;
		foreach ( self::families() as $family ) {
			foreach ( array_keys( $family['widgets'] ) as $name ) {
				$own[ $name ] = true;
			}
		}
		foreach ( self::withheld_widget_names() as $name ) {
			$own[ $name ] = true;
		}
		$data['pro_widgets'] = array_values(
			array_filter(
				$data['pro_widgets'],
				static function ( $widget ) use ( $own ) {
					return ! ( is_array( $widget ) && isset( $widget['name'] ) && isset( $own[ $widget['name'] ] ) );
				}
			)
		);
		return $data;
	}

	/**
	 * Registers widget stylesheets under the handles saved pages use.
	 */
	public function register_styles() {
		$custom_breakpoints = \Elementor\Plugin::$instance->breakpoints->has_custom_breakpoints();
		$rtl                = is_rtl();

		foreach ( self::families() as $family ) {
			foreach ( $family['styles'] as $handle => $style ) {
				$file = $style['file'];
				// Right-to-left copy built by tools/derive-rtl.mjs; a style can opt out with 'rtl' => false.
				if ( $rtl && ( ! isset( $style['rtl'] ) || $style['rtl'] ) ) {
					$rtl_file = preg_replace( '/(\.min)?\.css$/', '-rtl$1.css', $file );
					if ( is_readable( OPENBUILDER_PATH . 'assets/css/widgets/' . $rtl_file ) ) {
						$file = $rtl_file;
					}
				}
				$url = self::style_url( $file, ! empty( $style['responsive'] ) && $custom_breakpoints );
				wp_register_style(
					$handle,
					$url,
					isset( $style['deps'] ) ? $style['deps'] : array(),
					self::style_version( $url )
				);
				if ( ! empty( $style['page_asset'] ) ) {
					self::add_loader_asset( $handle );
				}
			}
		}
	}

	/**
	 * Tells Elementor's page assets loader about a style that widget controls
	 * list as a page asset. Elementor before 3.24 builds an entry without a
	 * source for names it does not know and warns when it enqueues it.
	 *
	 * @param string $handle Registered style handle.
	 */
	private static function add_loader_asset( $handle ) {
		$loader = isset( \Elementor\Plugin::$instance->assets_loader ) ? \Elementor\Plugin::$instance->assets_loader : null;
		$style  = wp_styles()->query( $handle, 'registered' );
		if ( ! $loader || ! $style || ! method_exists( $loader, 'add_assets' ) || version_compare( ELEMENTOR_VERSION, '3.24.0', '>=' ) ) {
			return;
		}
		$loader->add_assets(
			array(
				'styles' => array(
					$handle => array(
						'src'          => $style->src,
						'version'      => $style->ver,
						'dependencies' => $style->deps,
					),
				),
			)
		);
	}

	/**
	 * URL of a widget stylesheet, or of its generated copy when the site uses
	 * custom breakpoints.
	 *
	 * @param string $file       File name in assets/css/widgets.
	 * @param bool   $responsive Whether to use the breakpoint-aware copy.
	 * @return string
	 */
	public static function style_url( $file, $responsive ) {
		if ( $responsive && is_readable( self::templates_path() . $file ) ) {
			return \Elementor\Plugin::$instance->frontend->get_frontend_file( $file, 'custom-ob-', self::templates_path() . $file )->get_url();
		}
		return \OpenBuilder\Support\Assets::src( 'assets/css/widgets/' . $file );
	}

	/**
	 * Version to register a widget stylesheet with. Elementor's generated
	 * breakpoint copies already carry their own ?ver=, and a second one would
	 * print twice; null leaves the URL as it is.
	 *
	 * @param string $url Stylesheet URL.
	 * @return string|null
	 */
	public static function style_version( $url ) {
		$query = wp_parse_url( $url, PHP_URL_QUERY );
		if ( is_string( $query ) ) {
			parse_str( $query, $args );
			if ( isset( $args['ver'] ) ) {
				return null;
			}
		}
		return OPENBUILDER_VERSION;
	}

	/**
	 * Folder of widget stylesheet templates with breakpoint placeholders.
	 *
	 * @return string
	 */
	private static function templates_path() {
		return OPENBUILDER_PATH . 'assets/css/widgets/templates/';
	}

	/**
	 * Adds responsive widget stylesheets to the files Elementor regenerates
	 * when breakpoints change.
	 *
	 * @param array $templates File name => path.
	 * @return array
	 */
	public function responsive_templates( $templates ) {
		foreach ( (array) glob( self::templates_path() . '*.css' ) as $path ) {
			$templates[ 'custom-ob-' . basename( $path ) ] = $path;
		}
		return $templates;
	}

	/**
	 * Registers widget scripts.
	 */
	public function register_scripts() {
		foreach ( self::families() as $family ) {
			foreach ( $family['scripts'] as $handle => $script ) {
				if ( wp_script_is( $handle, 'registered' ) ) {
					continue;
				}
				wp_register_script(
					$handle,
					\OpenBuilder\Support\Assets::src( 'assets/' . $script['file'] ),
					isset( $script['deps'] ) ? $script['deps'] : array( 'jquery', 'elementor-frontend' ),
					isset( $script['version'] ) ? $script['version'] : OPENBUILDER_VERSION,
					true
				);
			}
		}
	}
}
