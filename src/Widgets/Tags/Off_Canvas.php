<?php
/**
 * Dynamic tag: Off-Canvas.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Tags;

use Elementor\Controls_Manager;
use Elementor\Modules\DynamicTags\Module as TagsModule;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Action link that opens, closes or toggles an off-canvas widget.
 */
class Off_Canvas extends \Elementor\Core\DynamicTags\Tag {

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
		return Module::ACTION_GROUP;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_categories() {
		return array( TagsModule::URL_CATEGORY );
	}

	/**
	 * No before/after/fallback section.
	 */
	protected function register_advanced_section() {}

	/**
	 * Keeps the chosen widget id valid after a template import.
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
					'open'   => __( 'Open Off-Canvas', 'openbuilder' ),
					'close'  => __( 'Close Off-Canvas', 'openbuilder' ),
					'toggle' => __( 'Toggle Off-Canvas', 'openbuilder' ),
				),
			)
		);

		$this->add_control(
			'off_canvas',
			array(
				'label'         => __( 'Off-Canvas widget', 'openbuilder' ),
				'atomic_label'  => __( 'Off-canvas widget', 'openbuilder' ),
				'placeholder'   => '',
				'type'          => Controls_Manager::SELECT,
				'label_block'   => true,
				'options'       => array( '' => __( 'Select Off-canvas', 'openbuilder' ) ),
				'default'       => '',
				'collection_id' => $this->get_name(),
			)
		);
	}

	/**
	 * {@inheritdoc}
	 */
	public function render() {
		$settings = $this->get_active_settings();
		if ( empty( $settings['off_canvas'] ) ) {
			return;
		}

		/** Same hook name the off-canvas widget id filter has always used. */
		$id = apply_filters( 'elementor-pro/off-canvas/id', $settings['off_canvas'] );

		// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor's create_action_hash() URL-encodes the whole hash.
		echo \Elementor\Plugin::$instance->frontend->create_action_hash(
			'off_canvas:' . $settings['action'],
			array(
				'id'          => $id,
				'displayMode' => $settings['action'],
			)
		);
		// phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}
