<?php
/**
 * Dynamic tag: Post Field (Plus).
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
 * A field of another post: the current one, its parent, a specific post, or
 * the first post of an ACF relationship field.
 */
class Post_Field extends \Elementor\Core\DynamicTags\Tag {

	use Post_Source;

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'ob-post-field';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Post Field (Plus)', 'openbuilder' );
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
		return array( TagsModule::TEXT_CATEGORY );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_panel_template_setting_key() {
		return 'field';
	}

	/**
	 * {@inheritdoc}
	 */
	public function is_settings_required() {
		return true;
	}

	/**
	 * {@inheritdoc}
	 */
	protected function register_controls() {
		$this->add_post_source_controls();

		$this->add_control(
			'field',
			array(
				'label'   => __( 'Field', 'openbuilder' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'title',
				'options' => array(
					'title'        => __( 'Title', 'openbuilder' ),
					'excerpt'      => __( 'Excerpt', 'openbuilder' ),
					'content'      => __( 'Content (trimmed)', 'openbuilder' ),
					'date'         => __( 'Date', 'openbuilder' ),
					'modified'     => __( 'Modified Date', 'openbuilder' ),
					'permalink'    => __( 'Permalink', 'openbuilder' ),
					'id'           => __( 'ID', 'openbuilder' ),
					'post_type'    => __( 'Post Type Label', 'openbuilder' ),
					'status'       => __( 'Status', 'openbuilder' ),
					'author'       => __( 'Author Name', 'openbuilder' ),
					'thumbnail'    => __( 'Featured Image URL', 'openbuilder' ),
					'comments'     => __( 'Comment Count', 'openbuilder' ),
					'custom_field' => __( 'Custom Field', 'openbuilder' ),
				),
			)
		);

		$this->add_control(
			'date_format',
			array(
				'label'       => __( 'Date Format', 'openbuilder' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => get_option( 'date_format' ),
				'condition'   => array(
					'field' => array( 'date', 'modified' ),
				),
				'ai'          => array( 'active' => false ),
			)
		);

		$this->add_control(
			'meta_key',
			array(
				'label'     => __( 'Meta Key', 'openbuilder' ),
				'type'      => Controls_Manager::TEXT,
				'condition' => array( 'field' => 'custom_field' ),
				'ai'        => array( 'active' => false ),
			)
		);
	}

	/**
	 * {@inheritdoc}
	 */
	public function render() {
		$post = $this->source_post();
		if ( ! $post instanceof \WP_Post ) {
			return;
		}

		$field = $this->get_settings( 'field' );
		$value = $this->post_field_value( $post, $field );

		if ( '' === $value || null === $value || false === $value ) {
			return;
		}

		if ( in_array( $field, array( 'permalink', 'thumbnail' ), true ) ) {
			echo esc_url( $value );
			return;
		}

		if ( 'content' === $field ) {
			echo wp_kses_post( $value );
			return;
		}

		echo esc_html( $value );
	}

	/**
	 * Field value of the chosen post as a string ('' when there is none).
	 *
	 * @param \WP_Post $post  Post to read from.
	 * @param string   $field Field name.
	 * @return string
	 */
	private function post_field_value( $post, $field ) {
		switch ( $field ) {
			case 'title':
				return get_the_title( $post );
			case 'excerpt':
				return get_the_excerpt( $post );
			case 'content':
				return trim( strip_shortcodes( $post->post_content ) );
			case 'date':
				return get_the_date( (string) $this->get_settings( 'date_format' ), $post );
			case 'modified':
				return get_the_modified_date( (string) $this->get_settings( 'date_format' ), $post );
			case 'permalink':
				$permalink = get_permalink( $post );
				return $permalink ? $permalink : '';
			case 'id':
				return (string) $post->ID;
			case 'post_type':
				$type = get_post_type_object( $post->post_type );
				return $type ? $type->labels->singular_name : '';
			case 'status':
				return get_post_status( $post );
			case 'author':
				return get_the_author_meta( 'display_name', (int) $post->post_author );
			case 'thumbnail':
				$url = get_the_post_thumbnail_url( $post );
				return $url ? $url : '';
			case 'comments':
				return (string) get_comments_number( $post );
			case 'custom_field':
				$key = $this->get_settings( 'meta_key' );
				if ( empty( $key ) ) {
					return '';
				}
				$value = get_post_meta( $post->ID, $key, true );
				return is_string( $value ) ? $value : '';
		}

		return '';
	}
}
