<?php
/**
 * Dynamic tag: Page Title.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\DynamicTags\Tags;

use Elementor\Controls_Manager;
use Elementor\Modules\DynamicTags\Module as TagsModule;
use OpenBuilder\DynamicTags\Module;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Page Title.
 */
class Page_Title extends \Elementor\Core\DynamicTags\Tag {

	use \OpenBuilder\DynamicTags\Advanced_Output;

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'page-title';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Page Title', 'openbuilder' );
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
	protected function register_controls() {
		$this->add_control(
			'include_context',
			array(
				'label' => __( 'Include Context', 'openbuilder' ),
				'type'  => Controls_Manager::SWITCHER,
			)
		);

		$this->add_control(
			'show_home_title',
			array(
				'label' => __( 'Show Home Title', 'openbuilder' ),
				'type'  => Controls_Manager::SWITCHER,
			)
		);
	}

	/**
	 * {@inheritdoc}
	 */
	public function render() {
		if ( is_home() && 'yes' !== $this->get_settings( 'show_home_title' ) ) {
			return;
		}
		$include = $this->get_settings( 'include_context' );
		echo wp_kses_post( Module::get_page_title( 'yes' === $include || true === $include ) );
	}
}
