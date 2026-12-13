<?php
/**
 * Dynamic tag: Author Info.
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
 * Author bio, e-mail or website.
 */
class Author_Info extends Author_Tag_Base {

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'author-info';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Author Info', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_editor_config() {
		$config = parent::get_editor_config();

		$config['display_conditions'] = array(
			'author_info_bio'     => array(
				'label'    => __( 'Author Bio', 'openbuilder' ),
				'settings' => array( 'key' => 'description' ),
				'group'    => 'author',
			),
			'author_info_email'   => array(
				'label'    => __( 'Author Email', 'openbuilder' ),
				'settings' => array( 'key' => 'email' ),
				'group'    => 'author',
			),
			'author_info_website' => array(
				'label'    => __( 'Author Website', 'openbuilder' ),
				'settings' => array( 'key' => 'url' ),
				'group'    => 'author',
			),
		);

		return $config;
	}

	/**
	 * {@inheritdoc}
	 */
	protected function register_controls() {
		$options = array( 'description' => __( 'Bio', 'openbuilder' ) );
		if ( current_user_can( 'manage_options' ) ) {
			$options['email'] = __( 'Email', 'openbuilder' );
		}
		$options['url'] = __( 'Website', 'openbuilder' );

		$this->add_control(
			'key',
			array(
				'label'   => __( 'Field', 'openbuilder' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'description',
				'options' => $options,
			)
		);
	}
}
