<?php
/**
 * Dynamic tag: Internal URL.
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
 * Link to a chosen post, term, attachment page or author archive.
 */
class Internal_URL extends \Elementor\Core\DynamicTags\Data_Tag {

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'internal-url';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Internal URL', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_group() {
		return Module::SITE_GROUP;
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
	public function get_panel_template() {
		return ' ({{ url }})';
	}

	/**
	 * Keeps the chosen post id valid after a template import.
	 *
	 * @param array $config Tag config.
	 * @param array $map    Old id => new id.
	 * @return array
	 */
	public static function on_import_replace_dynamic_content( $config, $map ) {
		if ( isset( $config['settings']['post_id'], $map[ $config['settings']['post_id'] ] ) ) {
			$config['settings']['post_id'] = $map[ $config['settings']['post_id'] ];
		}
		return $config;
	}

	/**
	 * {@inheritdoc}
	 */
	protected function register_controls() {
		$this->add_control(
			'type',
			array(
				'label'   => __( 'Type', 'openbuilder' ),
				'type'    => Controls_Manager::SELECT,
				'options' => array(
					'post'       => __( 'Content', 'openbuilder' ),
					'taxonomy'   => __( 'Taxonomy', 'openbuilder' ),
					'attachment' => __( 'Media', 'openbuilder' ),
					'author'     => __( 'Author', 'openbuilder' ),
				),
			)
		);

		// The autocomplete control comes with the posts widgets; a plain number field otherwise.
		$type    = \Elementor\Plugin::$instance->controls_manager->get_control( 'query' ) ? 'query' : Controls_Manager::NUMBER;
		$objects = array(
			'post_id'       => array( 'post', 'post', array( 'post_type' => 'any' ) ),
			'taxonomy_id'   => array( 'taxonomy', 'tax', null ),
			'attachment_id' => array( 'attachment', 'attachment', null ),
			'author_id'     => array( 'author', 'author', null ),
		);
		foreach ( $objects as $id => $object ) {
			$autocomplete = array(
				'object'  => $object[1],
				'display' => 'detailed',
			);
			if ( $object[2] ) {
				$autocomplete['query'] = $object[2];
			}
			$this->add_control(
				$id,
				array(
					'label'        => __( 'Search & Select', 'openbuilder' ),
					'type'         => $type,
					'options'      => array(),
					'label_block'  => true,
					'autocomplete' => $autocomplete,
					'condition'    => array( 'type' => $object[0] ),
				)
			);
		}
	}

	/**
	 * {@inheritdoc}
	 *
	 * @param array $options Unused.
	 */
	public function get_value( array $options = array() ) {
		$settings = $this->get_settings();
		$url      = '';

		switch ( $settings['type'] ) {
			case 'post':
				$url = empty( $settings['post_id'] ) ? '' : get_permalink( (int) $settings['post_id'] );
				break;
			case 'taxonomy':
				$url = empty( $settings['taxonomy_id'] ) ? '' : get_term_link( (int) $settings['taxonomy_id'] );
				break;
			case 'attachment':
				$url = empty( $settings['attachment_id'] ) ? '' : get_attachment_link( (int) $settings['attachment_id'] );
				break;
			case 'author':
				$url = empty( $settings['author_id'] ) ? '' : get_author_posts_url( (int) $settings['author_id'] );
				break;
		}

		return is_wp_error( $url ) ? '' : $url;
	}
}
