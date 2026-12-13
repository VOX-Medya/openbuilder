<?php
/**
 * Post Content widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\ThemeBuilder\Widgets;

use Elementor\Controls_Manager;
use Elementor\Core\Kits\Documents\Tabs\Global_Colors;
use Elementor\Core\Kits\Documents\Tabs\Global_Typography;
use Elementor\Group_Control_Typography;
use Elementor\Widget_Base;
use OpenBuilder\ThemeBuilder\Module;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Prints the current post's content inside a single template.
 */
class Post_Content extends Widget_Base {

	use Widget_Trait;

	/**
	 * Posts already printed in this request, to stop a template including itself.
	 *
	 * @var array<int, bool>
	 */
	private static $did_posts = array();

	/**
	 * Nesting level.
	 *
	 * @var int
	 */
	private static $level = 0;

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'theme-post-content';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Post Content', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_icon() {
		return 'eicon-post-content';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_categories() {
		return array( 'theme-elements-single' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_keywords() {
		return array( 'content', 'post' );
	}

	/**
	 * Only shown in the panel of single templates.
	 *
	 * @return bool
	 */
	public function show_in_panel() {
		return false;
	}

	/**
	 * {@inheritdoc}
	 */
	protected function register_controls() {
		$this->start_controls_section(
			'section_style',
			array(
				'label' => __( 'Style', 'openbuilder' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'align',
			array(
				'label'                => __( 'Alignment', 'openbuilder' ),
				'type'                 => Controls_Manager::CHOOSE,
				'options'              => array(
					'start'   => array(
						'title' => __( 'Start', 'openbuilder' ),
						'icon'  => 'eicon-text-align-left',
					),
					'center'  => array(
						'title' => __( 'Center', 'openbuilder' ),
						'icon'  => 'eicon-text-align-center',
					),
					'end'     => array(
						'title' => __( 'End', 'openbuilder' ),
						'icon'  => 'eicon-text-align-right',
					),
					'justify' => array(
						'title' => __( 'Justified', 'openbuilder' ),
						'icon'  => 'eicon-text-align-justify',
					),
				),
				'classes'              => 'elementor-control-start-end',
				'selectors_dictionary' => array(
					'left'  => is_rtl() ? 'end' : 'start',
					'right' => is_rtl() ? 'start' : 'end',
				),
				'selectors'            => array( '{{WRAPPER}}' => 'text-align: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'text_color',
			array(
				'label'     => __( 'Text Color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => array( '{{WRAPPER}}' => 'color: {{VALUE}};' ),
				'global'    => array( 'default' => Global_Colors::COLOR_TEXT ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'   => 'typography',
				'global' => array( 'default' => Global_Typography::TYPOGRAPHY_TEXT ),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * {@inheritdoc}
	 */
	protected function render() {
		$this->render_post_content();
	}

	/**
	 * Plain content export prints nothing.
	 */
	public function render_plain_content() {}

	/**
	 * Prints the post content: Elementor content when the post is built with it,
	 * otherwise the regular WordPress content with page links.
	 */
	private function render_post_content() {
		$post = get_post();
		if ( ! $post ) {
			return;
		}

		if ( post_password_required( $post->ID ) ) {
			echo get_the_password_form( $post->ID ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress core markup.
			return;
		}

		if ( isset( self::$did_posts[ $post->ID ] ) ) {
			return;
		}

		++self::$level;
		self::$did_posts[ $post->ID ] = true;

		$elementor    = \Elementor\Plugin::$instance;
		$is_edit_mode = $elementor->editor->is_edit_mode();

		if ( $elementor->preview->is_preview_mode( $post->ID ) ) {
			$content = $elementor->preview->builder_wrapper( '' );
		} else {
			$document = Module::instance()->get_document( $post->ID );
			if ( $document ) {
				$preview_type = (string) $document->get_settings( 'preview_type' );
				$preview_id   = $document->get_settings( 'preview_id' );
				if ( 0 === strpos( $preview_type, 'single' ) && ! empty( $preview_id ) ) {
					$post = get_post( $preview_id );
					if ( ! $post ) {
						--self::$level;
						return;
					}
				}
			}

			$elementor->editor->set_edit_mode( false );

			// Printed manually: we are inside another `the_content` filter run.
			$content = $elementor->frontend->get_builder_content( $post->ID, false );
			$elementor->frontend->remove_content_filter();

			if ( empty( $content ) ) {
				setup_postdata( $post );
				echo apply_filters( 'the_content', get_the_content() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core filter output.
				wp_link_pages(
					array(
						'before'      => '<div class="page-links elementor-page-links"><span class="page-links-title elementor-page-links-title">' . esc_html__( 'Pages:', 'openbuilder' ) . '</span>',
						'after'       => '</div>',
						'link_before' => '<span>',
						'link_after'  => '</span>',
						'pagelink'    => '<span class="screen-reader-text">' . esc_html__( 'Page', 'openbuilder' ) . ' </span>%',
						'separator'   => '<span class="screen-reader-text">, </span>',
					)
				);
				$elementor->frontend->add_content_filter();
				--self::$level;
				$elementor->editor->set_edit_mode( $is_edit_mode );
				return;
			}

			$elementor->frontend->remove_content_filters();
			$content = apply_filters( 'the_content', $content );
			$elementor->frontend->restore_content_filters();
		}

		$elementor->editor->set_edit_mode( $is_edit_mode );

		echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor builds this markup.

		--self::$level;
		if ( 0 === self::$level ) {
			self::$did_posts = array();
		}
	}
}
