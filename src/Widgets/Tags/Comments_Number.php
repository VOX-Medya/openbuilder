<?php
/**
 * Dynamic tag: Comments Number.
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
 * Comment count with three wording formats.
 */
class Comments_Number extends \Elementor\Core\DynamicTags\Tag {

	use \OpenBuilder\DynamicTags\Advanced_Output;

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'comments-number';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Comments Number', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_group() {
		return Module::COMMENTS_GROUP;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_categories() {
		return array( TagsModule::TEXT_CATEGORY, TagsModule::NUMBER_CATEGORY );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function register_controls() {
		$formats = array(
			'format_no_comments'   => array( __( 'No Comments Format', 'openbuilder' ), __( 'No Responses', 'openbuilder' ) ),
			'format_one_comments'  => array( __( 'One Comment Format', 'openbuilder' ), __( 'One Response', 'openbuilder' ) ),
			'format_many_comments' => array( __( 'Many Comment Format', 'openbuilder' ), __( '{number} Responses', 'openbuilder' ) ),
		);
		foreach ( $formats as $id => $args ) {
			$this->add_control(
				$id,
				array(
					'label'   => $args[0],
					'default' => $args[1],
					'ai'      => array( 'active' => false ),
				)
			);
		}

		$this->add_control(
			'link_to',
			array(
				'label'   => __( 'Link', 'openbuilder' ),
				'type'    => Controls_Manager::SELECT,
				'default' => '',
				'options' => array(
					''              => __( 'None', 'openbuilder' ),
					'comments_link' => __( 'Comments Link', 'openbuilder' ),
				),
			)
		);
	}

	/**
	 * {@inheritdoc}
	 */
	public function render() {
		$settings = $this->get_settings();
		$number   = get_comments_number();

		// The count comes back as a string, so only the "none" and "many" texts are reached in practice.
		if ( ! $number ) {
			$text = $settings['format_no_comments'];
		} elseif ( 1 === $number ) {
			$text = $settings['format_one_comments'];
		} else {
			$text = str_replace( '{number}', number_format_i18n( $number ), (string) $settings['format_many_comments'] );
		}

		if ( 'comments_link' === $settings['link_to'] ) {
			$text = sprintf( '<a href="%s">%s</a>', get_comments_link(), $text );
		}

		echo wp_kses_post( $text );
	}
}
