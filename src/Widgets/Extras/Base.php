<?php
/**
 * Shared base of the extras widgets.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Extras;

use Elementor\Widget_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Widget whose controls come from a spec file.
 */
abstract class Base extends Widget_Base {

	use Spec_Trait;

	/**
	 * {@inheritdoc}
	 */
	protected function register_controls() {
		$this->apply_spec( $this->get_spec() );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_categories() {
		return array( 'openbuilder' );
	}
}
