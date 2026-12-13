<?php
/**
 * "Off-Canvas" link dynamic tag.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Loop;

use Elementor\Controls_Manager;
use Elementor\Core\DynamicTags\Tag;
use Elementor\Modules\DynamicTags\Module as TagsModule;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A link that opens, closes or toggles an off-canvas widget of the page.
 */
class Off_Canvas_Tag extends Tag {

	use \OpenBuilder\DynamicTags\Advanced_Output;

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'off-canvas';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Off-Canvas', 'openbuilder' );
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
	 * Maps the widget id of imported pages.
	 *
	 * @param array $config Tag config.
	 * @param array $map    Old id => new id.
	 * @return array
	 */
	public static function on_import_replace_dynamic_content( $config, $map ) {
		if ( isset( $config['settings']['off_canvas'], $map[ $config['settings']['off_canvas'] ] ) ) {
			$config['settings']['off_canvas'] = $map[ $config['settings']['off_canvas'] ];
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
					'open'   => __( 'Open', 'openbuilder' ),
					'close'  => __( 'Close', 'openbuilder' ),
					'toggle' => __( 'Toggle', 'openbuilder' ),
				),
			)
		);

		$this->add_control(
			'off_canvas',
			array(
				'label'         => __( 'Off-Canvas widget', 'openbuilder' ),
				'type'          => Controls_Manager::SELECT,
				'label_block'   => true,
				'options'       => array( '' => __( 'Choose an off-canvas', 'openbuilder' ) ),
				'default'       => '',
				'collection_id' => $this->get_name(),
			)
		);
	}

	/**
	 * Prints the action hash.
	 */
	public function render() {
		$settings = $this->get_active_settings();
		if ( empty( $settings['off_canvas'] ) ) {
			return;
		}
		// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor's create_action_hash() URL-encodes the whole hash.
		echo \Elementor\Plugin::$instance->frontend->create_action_hash(
			'off_canvas:' . $settings['action'],
			array(
				/** This filter is documented in Off_Canvas::panel_id(). */
				'id'          => apply_filters( 'elementor-pro/off-canvas/id', $settings['off_canvas'] ),
				'displayMode' => $settings['action'],
			)
		);
		// phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * No advanced section.
	 */
	protected function register_advanced_section() {}
}
