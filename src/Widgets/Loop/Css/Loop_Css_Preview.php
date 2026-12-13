<?php
/**
 * CSS of an unsaved (autosave) loop item template.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Loop\Css;

use Elementor\Core\Files\CSS\Post_Preview;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Preview variant of {@see Loop_Css}.
 */
class Loop_Css_Preview extends Post_Preview {

	use Loop_Css_Printing;

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'loop';
	}
}
