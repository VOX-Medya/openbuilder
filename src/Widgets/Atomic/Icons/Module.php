<?php
/**
 * Atomic custom icons: rendering.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Atomic\Icons;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Elementor 4.4 asks the `elementor/atomic-widgets/icon/svg-html` filter for the markup of an icon library it does
 * not know, and the custom-libraries, library-values and is-renderable filters for what the picker lists. This
 * answers for OpenBuilder's uploaded Fontello, IcoMoon and Fontastic sets, as Pro's atomic-custom-icons module does,
 * adds the editor config and the REST routes the picker reads, and stands down when Pro is active.
 *
 * Font Awesome Pro icons render only where the owner configured a kit (Integrations::AWESOME) and the editor, which
 * loads that kit, stored the icon's geometry; no third-party asset is bundled or fetched here.
 */
class Module {

	/**
	 * Tabs that are never custom libraries.
	 */
	const SKIPPED_TAB_NAMES = array( 'all', 'recommended', 'GoPro' );

	/**
	 * Whether this part runs: Elementor's atomic icon seam is there and Pro does not already answer.
	 *
	 * @return bool
	 */
	public static function available() {
		return ! defined( 'ELEMENTOR_PRO_VERSION' )
			&& class_exists( '\Elementor\Modules\AtomicWidgets\PropsResolver\Font_Awesome_7_Icon_Resolver' )
			&& class_exists( '\Elementor\Modules\AtomicWidgets\PropsResolver\Icon_Libraries' );
	}

	/**
	 * Hooks into Elementor.
	 */
	public function register() {
		if ( ! self::available() ) {
			return;
		}

		add_filter( 'elementor/atomic-widgets/icon/svg-html', array( $this, 'fill_icon_svg' ), 20, 2 );
		add_filter( 'elementor/atomic-widgets/icon/svg-html', array( $this, 'fill_font_awesome_pro_icon_svg' ), 25, 2 );
		add_filter( 'elementor/atomic-widgets/icon/custom-libraries', array( $this, 'custom_libraries' ), 10, 2 );
		add_filter( 'elementor/atomic-widgets/icon/library-values', array( $this, 'library_values' ), 10, 2 );
		add_filter( 'elementor/atomic-widgets/icon/is-renderable', array( $this, 'is_renderable' ), 10, 3 );
		add_filter( 'elementor/atomic-widgets/font-awesome-7/editor-config', array( $this, 'editor_config' ) );
		add_filter( 'elementor/atomic-widgets/font-awesome-7/filter-items', array( $this, 'filter_items' ) );
		add_action( 'elementor/editor/after_enqueue_scripts', array( $this, 'enqueue_editor_script' ) );

		( new Rest_Api() )->register_hooks();

		if ( self::is_core_font_awesome_pro_supported() ) {
			( new Font_Awesome_Pro_Rest_Api() )->register_hooks();
		}
	}

	/**
	 * Core versions before this constant skip the `svg-html` filter for Font Awesome values, so stored Font Awesome
	 * Pro icons could not render there.
	 *
	 * @return bool
	 */
	public static function is_core_font_awesome_pro_supported() {
		return defined( 'Elementor\Modules\AtomicWidgets\PropsResolver\Transformers\Icon_Transformer::RESOLVES_EXTENSION_FONT_AWESOME_ICONS' );
	}

	/**
	 * Whether the owner configured a Font Awesome Pro kit.
	 *
	 * @return bool
	 */
	public static function has_font_awesome_pro_kit() {
		return self::is_core_font_awesome_pro_supported() && Font_Awesome_Pro_Icons::has_kit();
	}

	/**
	 * Custom libraries the picker may list: name => label.
	 *
	 * @param mixed $libraries Libraries so far.
	 * @param mixed $options   Options; `require_label` leaves out unlabeled libraries.
	 * @return array
	 */
	public function custom_libraries( $libraries, $options = array() ) {
		$libraries = is_array( $libraries ) ? $libraries : array();
		$options   = is_array( $options ) ? $options : array();

		foreach ( $this->get_supported_tabs() as $library => $tab ) {
			$label = isset( $tab['label'] ) && is_string( $tab['label'] ) ? $tab['label'] : '';

			if ( ! empty( $options['require_label'] ) && '' === $label ) {
				continue;
			}

			$libraries[ (string) $library ] = '' !== $label ? $label : (string) $library;
		}

		return $libraries;
	}

	/**
	 * Saved values of one of our libraries.
	 *
	 * @param mixed $result  Result so far.
	 * @param mixed $library Library name.
	 * @return mixed
	 */
	public function library_values( $result, $library ) {
		return $this->owns_library( (string) $library ) ? Resolver::resolve_library_values( (string) $library ) : $result;
	}

	/**
	 * Whether a saved value of one of our libraries renders.
	 *
	 * @param mixed $renderable Answer so far.
	 * @param mixed $library    Library name.
	 * @param mixed $value      Saved value.
	 * @return mixed
	 */
	public function is_renderable( $renderable, $library, $value ) {
		return $this->owns_library( (string) $library ) ? Resolver::is_renderable_value( (string) $library, (string) $value ) : $renderable;
	}

	/**
	 * Editor config of the Font Awesome 7 picker: our libraries and, with a kit, Font Awesome Pro.
	 *
	 * @param mixed $config Config.
	 * @return mixed
	 */
	public function editor_config( $config ) {
		if ( ! is_array( $config ) ) {
			return $config;
		}

		$config['customIconRenderingEnabled'] = true;
		$config['customIconLibrariesEnabled'] = true;
		$config['customIconPacks']            = $this->get_custom_icon_packs();

		if ( current_user_can( 'manage_options' ) ) {
			$config['customIconLibrariesUploadUrl'] = admin_url( 'edit.php?post_type=elementor_icons' );
		}

		if ( self::has_font_awesome_pro_kit() ) {
			$config['fontAwesomePro'] = array(
				'enabled' => true,
			);
		}

		return $config;
	}

	/**
	 * Filter entries of the picker: a "My libraries" group and, with a kit, Font Awesome Light Pro.
	 *
	 * @param mixed $items Items.
	 * @return mixed
	 */
	public function filter_items( $items ) {
		if ( ! is_array( $items ) ) {
			return $items;
		}

		$item_type  = 'Elementor\Modules\AtomicWidgets\PropsResolver\Font_Awesome_7_Icon_Resolver::FILTER_TYPE_ITEM';
		$group_type = 'Elementor\Modules\AtomicWidgets\PropsResolver\Font_Awesome_7_Icon_Resolver::FILTER_TYPE_GROUP';
		$item_type  = defined( $item_type ) ? constant( $item_type ) : 'item';
		$group_type = defined( $group_type ) ? constant( $group_type ) : 'group';

		if ( self::has_font_awesome_pro_kit() ) {
			$items[] = array(
				'type'  => $item_type,
				'value' => 'fa-light',
				'label' => __( 'Font Awesome - Light Pro', 'openbuilder' ),
				'icon'  => 'star',
			);
		}

		$custom = array();

		foreach ( $this->get_supported_tabs() as $library => $tab ) {
			$label = isset( $tab['label'] ) && is_string( $tab['label'] ) ? $tab['label'] : '';

			if ( '' === $label ) {
				continue;
			}

			$custom[] = array(
				'type'  => $item_type,
				'value' => (string) $library,
				'label' => $label,
				'icon'  => 'library',
			);
		}

		if ( empty( $custom ) ) {
			return $items;
		}

		$items[] = array(
			'type'  => $group_type,
			'label' => __( 'My libraries', 'openbuilder' ),
		);

		return array_merge( $items, $custom );
	}

	/**
	 * Loads the picker script that lists our libraries in Elementor's icon library.
	 */
	public function enqueue_editor_script() {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return;
		}

		wp_enqueue_script(
			'openbuilder-atomic-icons',
			\OpenBuilder\Support\Assets::src( 'assets/js/editor/atomic-icons.js' ),
			array( 'elementor-v2-editor-controls', 'react', 'wp-i18n' ),
			OPENBUILDER_VERSION,
			true
		);
		wp_add_inline_script(
			'openbuilder-atomic-icons',
			'window.openBuilderAtomicIcons = ' . wp_json_encode(
				array(
					'restUrl'  => esc_url_raw( rest_url( Rest_Api::API_NAMESPACE . '/' ) ),
					'nonce'    => wp_create_nonce( 'wp_rest' ),
					'canStore' => current_user_can( 'publish_posts' ),
				)
			) . ';',
			'before'
		);
	}

	/**
	 * Whether the library is one of the packs listed in the picker.
	 *
	 * @param string $library Library name.
	 * @return bool
	 */
	private function owns_library( $library ) {
		return isset( $this->get_supported_tabs()[ $library ] );
	}

	/**
	 * Public details of each pack for the editor: public URLs only, never a server path.
	 *
	 * @return array
	 */
	private function get_custom_icon_packs() {
		$packs = array();

		foreach ( $this->get_supported_tabs() as $library => $tab ) {
			$urls = Pack_Directory::public_urls( $tab );

			if ( isset( $tab['fetchJson'] ) && is_string( $tab['fetchJson'] ) && '' !== $tab['fetchJson'] ) {
				$urls['fetchJson'] = $tab['fetchJson'];
			}

			$urls['type']      = Pack_Directory::detect_type( $tab );
			$packs[ $library ] = $urls;
		}

		return $packs;
	}

	/**
	 * Custom library tabs keyed by library name: only packs this plugin can read.
	 *
	 * @return array<string, array>
	 */
	private function get_supported_tabs() {
		$tabs = array();

		if ( class_exists( '\Elementor\Icons_Manager' ) ) {
			foreach ( \Elementor\Icons_Manager::get_icon_manager_tabs() as $name => $tab ) {
				if ( ! is_array( $tab ) || ! empty( $tab['native'] ) ) {
					continue;
				}

				$library = isset( $tab['name'] ) && is_scalar( $tab['name'] ) ? (string) $tab['name'] : (string) $name;

				if ( '' === $library || in_array( $library, self::SKIPPED_TAB_NAMES, true ) || 0 === strpos( $library, Resolver::FONT_AWESOME_PREFIX ) ) {
					continue;
				}

				$tab_with_name = $tab + array( 'name' => $library );

				if ( ! Pack_Directory::is_supported( $tab_with_name ) ) {
					continue;
				}

				$tabs[ $library ] = $tab_with_name;
			}
		}

		return $tabs;
	}

	/**
	 * Fills in the markup of a custom library icon, unless something earlier already did.
	 *
	 * @param mixed $html Markup so far.
	 * @param mixed $icon Icon with `library` and `value`.
	 * @return string
	 */
	public function fill_icon_svg( $html, $icon ) {
		if ( is_string( $html ) && '' !== $html ) {
			return $html;
		}

		if ( ! is_array( $icon ) ) {
			return is_string( $html ) ? $html : '';
		}

		return Resolver::resolve( $icon );
	}

	/**
	 * Fills in a stored Font Awesome Pro icon when a kit is configured, unless something earlier already did.
	 *
	 * @param mixed $html Markup so far.
	 * @param mixed $icon Icon with `library` and `value`.
	 * @return mixed
	 */
	public function fill_font_awesome_pro_icon_svg( $html, $icon ) {
		if ( ( is_string( $html ) && '' !== $html ) || ! is_array( $icon ) || ! self::has_font_awesome_pro_kit() ) {
			return $html;
		}

		return Font_Awesome_Pro_Icons::resolve( $icon );
	}
}
