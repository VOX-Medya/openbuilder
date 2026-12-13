<?php
/**
 * Dynamic tag: Reload Page.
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
 * Action link that reloads the page.
 */
class Reload_Page extends \Elementor\Core\DynamicTags\Tag {

	use \OpenBuilder\DynamicTags\Advanced_Output;

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'reload-page';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Reload Page', 'openbuilder' );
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
	 * {@inheritdoc}
	 */
	public function render() {
		echo \Elementor\Plugin::$instance->frontend->create_action_hash( 'reload-page' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}
