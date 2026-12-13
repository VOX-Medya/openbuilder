<?php
/**
 * Shared base of the link in bio variants.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Floating;

use Elementor\Modules\LinkInBio\Base\Widget_Link_In_Bio_Base;
use OpenBuilder\Widgets\Extras\Spec_Trait;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Elementor's link in bio widget, configured per variant.
 */
abstract class Link_In_Bio_Base extends Widget_Link_In_Bio_Base {

	use Spec_Trait;

	/**
	 * Configuration changes of the variant (dotted path => value).
	 *
	 * @return array
	 */
	protected static function config_changes() {
		return array();
	}

	/**
	 * {@inheritdoc}
	 */
	public static function get_configuration() {
		return Config::apply( parent::get_configuration(), static::config_changes() );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function spec_dir() {
		return __DIR__ . '/controls/';
	}

	/**
	 * Default call to action rows.
	 *
	 * @param string[] $texts Link texts.
	 * @return array
	 */
	protected static function ctas( array $texts ) {
		return array_map(
			static function ( $text ) {
				return array( 'cta_link_text' => Config::text( $text ) );
			},
			$texts
		);
	}

	/**
	 * Settings of the border controls that should show without a condition.
	 *
	 * @return array
	 */
	protected static function unconditional_border() {
		return array(
			'style.cta_section.has_border_control.show_border_args.condition'  => array(),
			'style.cta_section.has_border_control.border_width_args.condition' => array(),
			'style.cta_section.has_border_control.border_color_args.condition' => array(),
		);
	}
}
