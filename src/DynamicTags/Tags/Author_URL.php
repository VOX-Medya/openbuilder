<?php
/**
 * Dynamic tag: Author URL.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\DynamicTags\Tags;

use Elementor\Controls_Manager;
use Elementor\Modules\DynamicTags\Module as TagsModule;
use OpenBuilder\DynamicTags\Module;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Author URL.
 */
class Author_URL extends \Elementor\Core\DynamicTags\Data_Tag {

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'author-url';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Author URL', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_group() {
		return Module::AUTHOR_GROUP;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_categories() {
		return array( TagsModule::URL_CATEGORY );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_panel_template_setting_key() {
		return 'url';
	}

	/**
	 * {@inheritdoc}
	 */
	protected function register_controls() {
		$this->add_control(
			'url',
			array(
				'label'   => __( 'URL', 'openbuilder' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'archive',
				'options' => array(
					'archive' => __( 'Author Archive', 'openbuilder' ),
					'website' => __( 'Author Website', 'openbuilder' ),
				),
			)
		);
	}

	/**
	 * {@inheritdoc}
	 *
	 * @param array $options Unused.
	 */
	public function get_value( array $options = array() ) {
		unset( $options );
		if ( 'archive' === $this->get_settings( 'url' ) ) {
			global $authordata;
			return $authordata ? get_author_posts_url( $authordata->ID, $authordata->user_nicename ) : '';
		}
		return (string) get_the_author_meta( 'url' );
	}
}
