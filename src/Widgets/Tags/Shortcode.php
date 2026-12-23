<?php
/**
 * Dynamic tag: Shortcode.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Tags;

use Elementor\Controls_Manager;
use Elementor\Modules\DynamicTags\Module as TagsModule;
use OpenBuilder\Compat\ProHooks;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Output of a shortcode.
 */
class Shortcode extends \Elementor\Core\DynamicTags\Tag {

	use \OpenBuilder\DynamicTags\Advanced_Output;

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'shortcode';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Shortcode', 'openbuilder' );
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
		return array( TagsModule::TEXT_CATEGORY, TagsModule::NUMBER_CATEGORY, TagsModule::URL_CATEGORY, TagsModule::POST_META_CATEGORY, TagsModule::DATETIME_CATEGORY );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function register_controls() {
		$this->add_control(
			'shortcode',
			array(
				'label' => __( 'Shortcode', 'openbuilder' ),
				'type'  => Controls_Manager::TEXTAREA,
				'ai'    => array( 'active' => false ),
			)
		);
	}

	/**
	 * {@inheritdoc}
	 */
	public function render() {
		$shortcode = $this->get_settings( 'shortcode' );
		if ( empty( $shortcode ) ) {
			return;
		}

		$value = do_shortcode( $shortcode );

		/**
		 * Whether to pass shortcode output through wp_kses_post (default true).
		 * Available while the pro-hooks module is active.
		 *
		 * @param bool $should_escape Escape the output.
		 */
		if ( ProHooks::filter( 'elementor_pro/dynamic_tags/shortcode/should_escape', true ) ) {
			$value = wp_kses_post( $value );
		}

		echo $value; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Filtered above unless a site opts out.
	}
}
