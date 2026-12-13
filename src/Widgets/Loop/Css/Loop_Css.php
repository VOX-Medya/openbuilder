<?php
/**
 * CSS file of a loop item template.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Loop\Css;

use Elementor\Core\Files\CSS\Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Same rules as the template's post CSS, under the `loop` name and the
 * `loop-{id}` handle.
 */
class Loop_Css extends Post {

	use Loop_Css_Printing;

	const FILE_PREFIX = 'loop-';

	/**
	 * Template id.
	 *
	 * @var int
	 */
	private $template_id;

	/**
	 * Constructor.
	 *
	 * @param int $template_id Template id.
	 */
	public function __construct( $template_id ) {
		$this->template_id = $template_id;
		parent::__construct( $template_id );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'loop';
	}

	/**
	 * {@inheritdoc}
	 */
	protected function get_file_handle_id() {
		return self::FILE_PREFIX . $this->template_id;
	}
}
