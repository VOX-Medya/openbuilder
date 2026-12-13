<?php
/**
 * Dynamic tag: Author Meta.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Tags;

use Elementor\Controls_Manager;
use Elementor\Modules\DynamicTags\Module as TagsModule;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Any user meta of the post author.
 */
class Author_Meta extends Author_Tag_Base {

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'author-meta';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Author Meta', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function register_controls() {
		$this->add_control(
			'key',
			array(
				'label' => __( 'Meta Key', 'openbuilder' ),
				'ai'    => array( 'active' => false ),
			)
		);
	}
}
