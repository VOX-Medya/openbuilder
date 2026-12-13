<?php
/**
 * Shared base of the floating bar variants.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Floating;

use Elementor\Modules\FloatingButtons\Base\Widget_Floating_Bars_Base;
use OpenBuilder\Widgets\Extras\Spec_Trait;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Elementor's floating bar widget, configured per variant. Sections the
 * variants add are replayed from spec files in controls/.
 */
abstract class Floating_Bars_Base extends Widget_Floating_Bars_Base {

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
	 * {@inheritdoc}
	 */
	public function has_widget_inner_wrapper(): bool {
		return ! self::optimized_markup();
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
