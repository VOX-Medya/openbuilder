<?php
/**
 * Dynamic CSS of one loop item.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Loop\Css;

use Elementor\Core\DynamicTags\Dynamic_CSS;
use Elementor\Core\Files\CSS\Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Style rules of the template's dynamic settings, computed for the post the
 * item shows.
 */
class Loop_Dynamic_Css extends Dynamic_CSS {

	/**
	 * Template id whose elements are parsed.
	 *
	 * @var int
	 */
	private $template_id;

	/**
	 * Constructor.
	 *
	 * @param int $post_id     Post the item shows.
	 * @param int $template_id Template id.
	 */
	public function __construct( $post_id, $template_id ) {
		$this->template_id = $template_id;
		parent::__construct( $post_id, Post::create( $template_id ) );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_post_id_for_data() {
		return $this->template_id;
	}
}
