<?php
/**
 * Base of the WooCommerce widgets.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Woo;

use Elementor\Widget_Base;
use OpenBuilder\Widgets\Creative\Controls;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Controls come from `controls/<widget name>.php`.
 */
abstract class Base extends Widget_Base {

	use Product_Id_Trait;
	use Widget_Common;

	/**
	 * Text replacements applied through gettext while the widget renders.
	 *
	 * @var array|null
	 */
	protected $gettext_modifications;

	/**
	 * Registers the controls from the spec file.
	 */
	protected function register_controls() {
		Controls::apply( $this, Spec::load( $this->get_name() ) );
	}

	/**
	 * Whether a WooCommerce feature is switched on.
	 *
	 * @param string $feature Feature key.
	 * @return bool
	 */
	protected function is_wc_feature_active( $feature ) {
		return Spec::feature( $feature );
	}

	/**
	 * Text replacements, keyed by the original English text.
	 *
	 * @return array
	 */
	protected function get_gettext_modifications() {
		return array();
	}

	/**
	 * `gettext` filter: swaps store texts for the ones set in the widget.
	 *
	 * @param string $translation Translated text.
	 * @param string $text        Original text.
	 * @param string $domain      Text domain.
	 * @return string
	 */
	public function filter_gettext( $translation, $text, $domain ) {
		if ( 'woocommerce' !== $domain && 'elementor-pro' !== $domain && 'openbuilder' !== $domain ) {
			return $translation;
		}
		if ( null === $this->gettext_modifications ) {
			$this->gettext_modifications = $this->get_gettext_modifications();
		}
		return array_key_exists( $text, $this->gettext_modifications ) ? $this->gettext_modifications[ $text ] : $translation;
	}
}
