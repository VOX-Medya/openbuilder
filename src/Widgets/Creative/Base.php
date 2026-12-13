<?php
/**
 * Shared base of the creative widgets.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Creative;

use Elementor\Widget_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Loads controls from the widget's spec file and offers small helpers.
 */
abstract class Base extends Widget_Base {

	/**
	 * {@inheritdoc}
	 */
	public function get_categories() {
		return array( 'openbuilder' );
	}

	/**
	 * Spec file that holds this widget's controls.
	 *
	 * @return string
	 */
	protected function get_spec_name() {
		return $this->get_name();
	}

	/**
	 * {@inheritdoc}
	 */
	protected function register_controls() {
		Controls::apply( $this, Controls::spec( $this->get_spec_name() ) );
	}

	/**
	 * Visible front end text that saved pages already show in their language.
	 * The strings are looked up in the original add-on's (or Elementor's)
	 * language pack when one is installed.
	 *
	 * @param string $text   English text.
	 * @param string $domain Text domain that holds the translation.
	 * @return string
	 */
	protected static function text( $text, $domain = 'elementor-pro' ) {
		if ( 0 === strpos( get_locale(), 'en_' ) ) {
			return $text;
		}
		return translate( $text, $domain ); // phpcs:ignore WordPress.WP.I18n
	}

	/**
	 * Whether the optimized markup feature (no inner widget wrapper) is on.
	 *
	 * @return bool
	 */
	protected static function optimized_markup() {
		return \Elementor\Plugin::$instance->experiments->is_feature_active( 'e_optimized_markup' );
	}
}
