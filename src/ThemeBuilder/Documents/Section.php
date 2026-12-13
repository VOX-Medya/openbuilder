<?php
/**
 * Section template that can be placed in a custom location.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\ThemeBuilder\Documents;

use Elementor\Controls_Manager;
use OpenBuilder\ThemeBuilder\Module;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Generic section template.
 */
class Section extends Theme_Section_Document {

	/**
	 * {@inheritdoc}
	 */
	public static function get_properties() {
		$properties                    = parent::get_properties();
		$properties['admin_tab_group'] = 'library';
		return $properties;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'section';
	}

	/**
	 * {@inheritdoc}
	 */
	public static function get_type() {
		return 'section';
	}

	/**
	 * {@inheritdoc}
	 */
	public static function get_title() {
		return __( 'Section', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public static function get_plural_title() {
		return __( 'Sections', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function register_controls() {
		parent::register_controls();

		$locations = Module::instance()->get_locations_manager()->get_locations( array( 'public' => true ) );
		if ( empty( $locations ) ) {
			return;
		}

		$this->start_controls_section(
			'location_settings',
			array(
				'label' => __( 'Location Settings', 'openbuilder' ),
				'tab'   => Controls_Manager::TAB_SETTINGS,
			)
		);

		$options = array( '' => __( 'Select', 'openbuilder' ) );
		foreach ( $locations as $location => $settings ) {
			$options[ $location ] = $settings['label'];
		}

		$this->add_control(
			'location',
			array(
				'label'        => __( 'Location', 'openbuilder' ),
				'type'         => Controls_Manager::SELECT,
				'default'      => $this->get_location(),
				'save_default' => true,
				'options'      => $options,
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Saves the chosen location to the shared meta key.
	 *
	 * @param array $settings Settings being saved.
	 */
	protected function save_settings( $settings ) {
		if ( isset( $settings['location'] ) ) {
			$location = sanitize_key( $settings['location'] );
			if ( $location ) {
				$this->update_main_meta( self::LOCATION_META_KEY, $location );
			} else {
				$this->delete_main_meta( self::LOCATION_META_KEY );
			}
			unset( $settings['location'] );
			Module::instance()->get_conditions_manager()->get_cache()->regenerate();
		}
		parent::save_settings( $settings );
	}
}
