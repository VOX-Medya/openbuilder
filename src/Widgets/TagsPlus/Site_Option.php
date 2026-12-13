<?php
/**
 * Dynamic tag: Site Option (Plus).
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\TagsPlus;

use Elementor\Controls_Manager;
use Elementor\Modules\DynamicTags\Module as TagsModule;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The value of a site option, but only of one on an allowlist: anything else
 * would leak settings that are not meant for the frontend.
 */
class Site_Option extends \Elementor\Core\DynamicTags\Tag {

	/**
	 * Options that may be output.
	 *
	 * @var string[]
	 */
	const DEFAULT_ALLOWLIST = array(
		'blogname',
		'blogdescription',
		'siteurl',
		'home',
		'date_format',
		'time_format',
		'start_of_week',
		'posts_per_page',
		'WPLANG',
		'timezone_string',
		'gmt_offset',
	);

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'ob-site-option';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Site Option (Plus)', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_group() {
		return Module::SITE_GROUP;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_categories() {
		return array( TagsModule::TEXT_CATEGORY );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_panel_template_setting_key() {
		return 'option';
	}

	/**
	 * {@inheritdoc}
	 */
	public function is_settings_required() {
		return true;
	}

	/**
	 * {@inheritdoc}
	 */
	protected function register_controls() {
		$this->add_control(
			'option',
			array(
				'label'   => __( 'Option', 'openbuilder' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'blogname',
				'options' => $this->option_options(),
			)
		);

		$this->add_control(
			'custom_option',
			array(
				'label'       => __( 'Option Name', 'openbuilder' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => 'blogname',
				'description' => __( 'Only option names on the allowlist are output; any other name shows nothing. Developers can add names with the openbuilder/tags/site_option_allowlist filter.', 'openbuilder' ),
				'condition'   => array( 'option' => 'custom' ),
				'ai'          => array( 'active' => false ),
			)
		);
	}

	/**
	 * {@inheritdoc}
	 */
	public function render() {
		$allowlist = $this->allowlist();
		$option    = $this->get_settings( 'option' );
		if ( 'custom' === $option ) {
			$option = $this->get_settings( 'custom_option' );
		}

		if ( empty( $option ) || ! in_array( $option, $allowlist, true ) ) {
			return;
		}

		$value = get_option( $option, '' );
		if ( ! is_scalar( $value ) || '' === $value ) {
			return;
		}

		echo esc_html( (string) $value );
	}

	/**
	 * Allowlisted option names.
	 *
	 * @return string[]
	 */
	private function allowlist() {
		/**
		 * Filters the site options the tag may output.
		 *
		 * @param string[] $allowlist Option names.
		 */
		$list = (array) apply_filters( 'openbuilder/tags/site_option_allowlist', self::DEFAULT_ALLOWLIST );

		return array_values(
			array_filter(
				$list,
				static function ( $name ) {
					return is_string( $name ) && '' !== $name;
				}
			)
		);
	}

	/**
	 * Select options: the allowlist plus a free-form entry.
	 *
	 * @return array<string, string>
	 */
	private function option_options() {
		$options = array();
		foreach ( $this->allowlist() as $name ) {
			$options[ $name ] = $name;
		}
		$options['custom'] = __( 'Custom (name below)', 'openbuilder' );
		return $options;
	}
}
