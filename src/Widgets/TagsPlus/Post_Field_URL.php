<?php
/**
 * Dynamic tag: Post Field URL (Plus).
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\TagsPlus;

use Elementor\Controls_Manager;
use Elementor\Modules\DynamicTags\Module as TagsModule;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * URL of the chosen post: its permalink, or a custom field holding a link.
 */
class Post_Field_URL extends \Elementor\Core\DynamicTags\Data_Tag {

	use Post_Source;

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'ob-post-field-url';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Post Field URL (Plus)', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_group() {
		return Module::POST_GROUP;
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
	 * {@inheritdoc}
	 */
	protected function register_controls() {
		$this->add_post_source_controls();

		$this->add_control(
			'url_field',
			array(
				'label'   => __( 'URL', 'openbuilder' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'permalink',
				'options' => array(
					'permalink'    => __( 'Permalink', 'openbuilder' ),
					'custom_field' => __( 'Custom Field', 'openbuilder' ),
				),
			)
		);

		$this->add_control(
			'meta_key',
			array(
				'label'     => __( 'Meta Key', 'openbuilder' ),
				'type'      => Controls_Manager::TEXT,
				'condition' => array( 'url_field' => 'custom_field' ),
				'ai'        => array( 'active' => false ),
			)
		);
	}

	/**
	 * {@inheritdoc}
	 *
	 * @param array $options Unused.
	 */
	public function get_value( array $options = array() ) {
		$post = $this->source_post();
		if ( ! $post instanceof \WP_Post ) {
			return '';
		}

		if ( 'custom_field' === $this->get_settings( 'url_field' ) ) {
			$key   = $this->get_settings( 'meta_key' );
			$value = empty( $key ) ? '' : get_post_meta( $post->ID, $key, true );
			return is_string( $value ) && '' !== $value ? esc_url_raw( $value ) : '';
		}

		$permalink = get_permalink( $post );
		return $permalink ? esc_url_raw( $permalink ) : '';
	}
}
