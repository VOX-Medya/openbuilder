<?php
/**
 * Module registry: which OpenBuilder features are switched on.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Keeps the list of modules and their on/off state.
 */
final class Modules {

	const OPTION = 'openbuilder_disabled_modules';

	/**
	 * Module definitions.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public function definitions() {
		$definitions = array(
			'theme-builder'     => array(
				'title'       => __( 'Theme Builder', 'openbuilder' ),
				'description' => __( 'Headers, footers, single and archive templates with display conditions.', 'openbuilder' ),
				'icon'        => 'theme-builder',
				'tone'        => 'lavender',
				'status'      => 'stable',
			),
			'dynamic-tags'      => array(
				'title'       => __( 'Dynamic Tags', 'openbuilder' ),
				'description' => __( 'Post, archive and site data inside any widget field.', 'openbuilder' ),
				'icon'        => 'tag',
				'tone'        => 'sky',
				'status'      => 'stable',
			),
			'widgets'           => array(
				'title'       => __( 'Premium Widgets', 'openbuilder' ),
				'description' => __( 'Menus, post lists, sliders, galleries, loop grids, WooCommerce and atomic widgets, with the names your pages already use. Forms, popups, effects, custom code and fonts have their own switches.', 'openbuilder' ),
				'icon'        => 'widget',
				'tone'        => 'mint',
				'status'      => 'stable',
			),
			'custom-css'        => array(
				'title'       => __( 'Custom CSS', 'openbuilder' ),
				'description' => __( 'Your own CSS on any element, page or the whole site, with the "selector" shortcut.', 'openbuilder' ),
				'icon'        => 'brush',
				'tone'        => 'lemon',
				'status'      => 'stable',
			),
			'custom-attributes' => array(
				'title'       => __( 'Custom Attributes', 'openbuilder' ),
				'description' => __( 'Extra HTML attributes on any element, one key|value pair per line.', 'openbuilder' ),
				'icon'        => 'link',
				'tone'        => 'sky',
				'status'      => 'stable',
			),
			'template-library'  => array(
				'title'       => __( 'Saved Templates', 'openbuilder' ),
				'description' => __( 'Template widget, template shortcode and the sidebar widget for saved templates.', 'openbuilder' ),
				'icon'        => 'copy',
				'tone'        => 'peach',
				'status'      => 'stable',
			),
			'forms'             => array(
				'title'       => __( 'Forms', 'openbuilder' ),
				'description' => __( 'Form and login widgets, global widgets, submissions and actions after submit.', 'openbuilder' ),
				'icon'        => 'form',
				'tone'        => 'mint',
				'status'      => 'stable',
			),
			'popups'            => array(
				'title'       => __( 'Popups', 'openbuilder' ),
				'description' => __( 'Popup templates with triggers and display rules.', 'openbuilder' ),
				'icon'        => 'popup',
				'tone'        => 'peach',
				'status'      => 'stable',
			),
			'custom-assets'     => array(
				'title'       => __( 'Custom Fonts & Icons', 'openbuilder' ),
				'description' => __( 'Custom fonts, Adobe Fonts, custom icon sets and Font Awesome Pro kits.', 'openbuilder' ),
				'icon'        => 'edit',
				'tone'        => 'lavender',
				'status'      => 'stable',
			),
			'custom-code'       => array(
				'title'       => __( 'Custom Code', 'openbuilder' ),
				'description' => __( 'Code snippets in the head or body, with display conditions.', 'openbuilder' ),
				'icon'        => 'code',
				'tone'        => 'rose',
				'status'      => 'stable',
			),
			'effects'           => array(
				'title'       => __( 'Effects & Display Conditions', 'openbuilder' ),
				'description' => __( 'Motion effects, sticky elements, display conditions, scroll snap and page transitions. Edit them on the Advanced tab of any element.', 'openbuilder' ),
				'icon'        => 'filter',
				'tone'        => 'sky',
				'status'      => 'stable',
			),
			'notes'             => array(
				'title'       => __( 'Notes', 'openbuilder' ),
				'description' => __( 'Private and shared notes on pages and widgets, with replies, mentions and read state. Switching it off keeps every saved note.', 'openbuilder' ),
				'icon'        => 'user',
				'tone'        => 'lemon',
				'status'      => 'stable',
			),
			'pro-hooks'         => array(
				'title'       => __( 'Premium Add-on Hooks', 'openbuilder' ),
				'description' => __( 'Keeps custom code and add-ons running that were written for the premium add-on\'s form, theme condition and popup hooks.', 'openbuilder' ),
				'icon'        => 'link',
				'tone'        => 'sky',
				'status'      => 'stable',
			),
		);

		foreach ( $this->statuses() as $slug => $status ) {
			if ( isset( $definitions[ $slug ] ) ) {
				$definitions[ $slug ]['status'] = $status;
			}
		}

		/**
		 * Filters the module list.
		 *
		 * @param array $definitions Module definitions keyed by slug.
		 */
		return apply_filters( 'openbuilder/modules', $definitions );
	}

	/**
	 * Release status of each module, without translated strings so it is safe
	 * to call before `init`.
	 *
	 * @return array<string, string> Slug => stable|planned.
	 */
	public function statuses() {
		$statuses = array(
			'theme-builder'     => 'stable',
			'dynamic-tags'      => 'stable',
			'widgets'           => 'stable',
			'custom-css'        => 'stable',
			'custom-attributes' => 'stable',
			'template-library'  => 'stable',
			'forms'             => 'stable',
			'popups'            => 'stable',
			'custom-code'       => 'stable',
			'custom-assets'     => 'stable',
			'effects'           => 'stable',
			'notes'             => 'stable',
			'pro-hooks'         => 'stable',
		);

		/**
		 * Filters module statuses.
		 *
		 * @param array $statuses Slug => stable|planned.
		 */
		return apply_filters( 'openbuilder/modules/statuses', $statuses );
	}

	/**
	 * Whether a module is on. Planned modules are never on.
	 *
	 * @param string $slug Module slug.
	 * @return bool
	 */
	public function is_active( $slug ) {
		$statuses = $this->statuses();
		if ( ! isset( $statuses[ $slug ] ) || 'planned' === $statuses[ $slug ] ) {
			return false;
		}
		return ! in_array( $slug, $this->disabled(), true );
	}

	/**
	 * Slugs of modules the user switched off.
	 *
	 * @return string[]
	 */
	public function disabled() {
		$disabled = get_option( self::OPTION, array() );
		return is_array( $disabled ) ? array_values( array_filter( $disabled, 'is_string' ) ) : array();
	}

	/**
	 * Switches a module on or off.
	 *
	 * @param string $slug   Module slug.
	 * @param bool   $active New state.
	 * @return bool Whether the change was valid.
	 */
	public function set_active( $slug, $active ) {
		$statuses = $this->statuses();
		if ( ! isset( $statuses[ $slug ] ) || 'planned' === $statuses[ $slug ] ) {
			return false;
		}

		$disabled = array_diff( $this->disabled(), array( $slug ) );
		if ( ! $active ) {
			$disabled[] = $slug;
		}

		update_option( self::OPTION, array_values( $disabled ), false );
		return true;
	}
}
