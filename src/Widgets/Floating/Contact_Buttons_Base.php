<?php
/**
 * Shared base of the floating contact button variants.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Floating;

use Elementor\Core\Base\Providers\Social_Network_Provider as Networks;
use Elementor\Modules\FloatingButtons\Base\Widget_Contact_Button_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Elementor's contact button widget, configured per variant. The variants
 * live in floating element documents (library type `floating-buttons`).
 */
abstract class Contact_Buttons_Base extends Widget_Contact_Button_Base {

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
	public function has_widget_inner_wrapper(): bool {
		return ! \Elementor\Plugin::$instance->experiments->is_feature_active( 'e_optimized_markup' );
	}

	/**
	 * Messaging and contact platforms offered by most variants.
	 *
	 * @param bool $with_url Whether a plain link is offered too.
	 * @return string[]
	 */
	protected static function platforms( $with_url = true ) {
		$list = array(
			Networks::EMAIL,
			Networks::TELEPHONE,
			Networks::SMS,
			Networks::WHATSAPP,
			Networks::SKYPE,
			Networks::MESSENGER,
			Networks::VIBER,
			Networks::WAZE,
		);
		if ( $with_url ) {
			$list[] = Networks::URL;
		}
		return $list;
	}

	/**
	 * Default contact rows for a list of platforms.
	 *
	 * @param string[] $platforms Platforms.
	 * @return array
	 */
	protected static function contacts( array $platforms ) {
		return array_map(
			static function ( $platform ) {
				return array( 'contact_icon_platform' => $platform );
			},
			$platforms
		);
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_script_depends(): array {
		return array( 'ob-floating-buttons' );
	}

	/**
	 * Render class of the variant.
	 *
	 * @return string
	 */
	abstract protected function renderer();

	/**
	 * {@inheritdoc}
	 */
	public function render(): void {
		$class = $this->renderer();
		( new $class( $this ) )->render();
	}
}
