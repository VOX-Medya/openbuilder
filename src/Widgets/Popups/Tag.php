<?php
/**
 * Dynamic tag that opens, closes or toggles a popup from a link.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Popups;

use Elementor\Controls_Manager;
use Elementor\Modules\DynamicTags\Module as TagsModule;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Prints an `#elementor-action:action=popup:...` link. The tag name and its
 * settings (`action`, `popup`, `do_not_show_again`) are the ones saved links use.
 */
class Tag extends \Elementor\Core\DynamicTags\Tag {

	use \OpenBuilder\DynamicTags\Advanced_Output;

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'popup';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Popup', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_group() {
		return 'action';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_categories() {
		return array( TagsModule::URL_CATEGORY );
	}

	/**
	 * Remaps the popup ID when a kit is imported.
	 *
	 * @param array $config Tag config.
	 * @param array $map    Old ID => new ID.
	 * @return array
	 */
	public static function on_import_replace_dynamic_content( $config, $map ) {
		if ( isset( $config['settings']['popup'], $map[ $config['settings']['popup'] ] ) ) {
			$config['settings']['popup'] = $map[ $config['settings']['popup'] ];
		}
		return $config;
	}

	/**
	 * {@inheritdoc}
	 */
	protected function register_controls() {
		$this->add_control(
			'action',
			array(
				'label'   => __( 'Action', 'openbuilder' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'open',
				'options' => array(
					'open'   => __( 'Open a popup', 'openbuilder' ),
					'close'  => __( 'Close the popup', 'openbuilder' ),
					'toggle' => __( 'Open or close a popup', 'openbuilder' ),
				),
			)
		);

		$this->add_control(
			'popup',
			array(
				'label'        => __( 'Popup', 'openbuilder' ),
				'type'         => Module::query_control_type(),
				'autocomplete' => Module::popup_autocomplete( array( 'publish', 'private' ) ),
				'label_block'  => true,
				'condition'    => array( 'action' => array( 'open', 'toggle' ) ),
			)
		);

		$this->add_control(
			'do_not_show_again',
			array(
				'label'     => __( 'Never show it again', 'openbuilder' ),
				'type'      => Controls_Manager::SWITCHER,
				'condition' => array( 'action' => 'close' ),
			)
		);
	}

	/**
	 * No "Advanced" section (before/after/fallback) for this tag.
	 */
	protected function register_advanced_section() {}

	/**
	 * {@inheritdoc}
	 */
	public function render() {
		$settings = $this->get_active_settings();
		$frontend = \Elementor\Plugin::$instance->frontend;

		if ( 'close' === $settings['action'] ) {
			echo $frontend->create_action_hash( 'popup:close', array( 'do_not_show_again' => $settings['do_not_show_again'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- URL-encoded by Elementor.
			return;
		}

		if ( empty( $settings['popup'] ) ) {
			return;
		}

		Module::add_popup_to_location( $settings['popup'] );

		// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor's create_action_hash() URL-encodes the whole hash.
		echo $frontend->create_action_hash(
			'popup:open',
			array(
				'id'     => $settings['popup'],
				'toggle' => 'toggle' === $settings['action'],
			)
		);
		// phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}
