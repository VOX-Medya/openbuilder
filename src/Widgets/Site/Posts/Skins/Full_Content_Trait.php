<?php
/**
 * Full content variant of a listing skin.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Site\Posts\Skins;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Image_Size;
use Elementor\Widget_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Prints each post's whole content in one column.
 */
trait Full_Content_Trait {

	/**
	 * {@inheritdoc}
	 */
	protected function _register_controls_actions() { // phpcs:ignore PSR2.Methods.MethodDeclaration.Underscore
		add_action( 'elementor/element/' . $this->widget_name() . '/section_layout/before_section_end', array( $this, 'register_skin_controls' ) );
		add_action( $this->style_sections_hook(), array( $this, 'register_style_sections' ) );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Full Content', 'openbuilder' );
	}

	/**
	 * Layout controls of this skin.
	 *
	 * @param Widget_Base $widget Widget.
	 */
	public function register_skin_controls( Widget_Base $widget ) {
		$this->parent = $widget;
		$this->register_post_count_control();
		$this->register_row_gap_control();
		$this->register_thumbnail_controls();
		$this->register_title_controls();
		$this->register_meta_data_controls();
		$this->register_link_controls();
	}

	/**
	 * Thumbnail switch, size, ratio and width.
	 */
	public function register_thumbnail_controls() {
		$shown = array( $this->get_control_id( 'thumbnail!' ) => '' );

		$this->add_control(
			'thumbnail',
			array(
				'label'        => __( 'Show Thumbnail', 'openbuilder' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'thumbnail',
				'prefix_class' => 'elementor-posts--show-',
				'separator'    => 'before',
			)
		);

		$this->add_group_control(
			Group_Control_Image_Size::get_type(),
			array(
				'name'         => 'thumbnail_size',
				'default'      => 'medium',
				'exclude'      => array( 'custom' ),
				'condition'    => $shown,
				'prefix_class' => 'elementor-posts--thumbnail-size-',
			)
		);

		$this->add_responsive_control(
			'item_ratio',
			array(
				'label'          => __( 'Image Ratio', 'openbuilder' ),
				'type'           => Controls_Manager::SLIDER,
				'default'        => array( 'size' => 0.66 ),
				'tablet_default' => array( 'size' => '' ),
				'mobile_default' => array( 'size' => 0.5 ),
				'range'          => array(
					'px' => array(
						'min'  => 0.1,
						'max'  => 2,
						'step' => 0.01,
					),
				),
				'selectors'      => array(
					'{{WRAPPER}} .elementor-posts-container .elementor-post__thumbnail' => 'padding-bottom: calc( {{SIZE}} * 100% );',
					'{{WRAPPER}}:after' => 'content: "{{SIZE}}"; position: absolute; color: transparent;',
				),
				'condition'      => $shown,
			)
		);

		$this->add_responsive_control(
			'image_width',
			array(
				'label'          => __( 'Image Width', 'openbuilder' ),
				'type'           => Controls_Manager::SLIDER,
				'size_units'     => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
				'range'          => array(
					'px'  => array( 'max' => 600 ),
					'em'  => array( 'max' => 6 ),
					'rem' => array( 'max' => 6 ),
				),
				'default'        => array(
					'size' => 100,
					'unit' => '%',
				),
				'tablet_default' => array(
					'size' => '',
					'unit' => '%',
				),
				'mobile_default' => array(
					'size' => 100,
					'unit' => '%',
				),
				'selectors'      => array( '{{WRAPPER}} .elementor-post__thumbnail__link' => 'width: {{SIZE}}{{UNIT}};' ),
				'condition'      => $shown,
			)
		);
	}

	/**
	 * Style sections of this skin.
	 */
	public function register_design_controls() {
		$this->register_additional_design_controls();
		$this->register_design_image_controls();
		$this->register_design_content_controls();
		$this->update_control(
			'image_spacing',
			array(
				'selectors' => array(
					'{{WRAPPER}} .elementor-posts--skin-full_content a.elementor-post__thumbnail__link' => 'margin-bottom: {{SIZE}}{{UNIT}}',
					'{{WRAPPER}} .elementor-posts--skin-archive_full_content a.elementor-post__thumbnail__link' => 'margin-bottom: {{SIZE}}{{UNIT}}',
				),
			)
		);
	}

	/**
	 * Space between posts.
	 */
	public function register_row_gap_control() {
		$this->add_control(
			'row_gap',
			array(
				'label'              => __( 'Rows Gap', 'openbuilder' ),
				'type'               => Controls_Manager::SLIDER,
				'size_units'         => array( 'px', 'em', 'rem', 'custom' ),
				'default'            => array( 'size' => 35 ),
				'range'              => self::range(),
				'frontend_available' => true,
				'selectors'          => array( '{{WRAPPER}} .elementor-posts-container article' => 'margin-bottom: {{SIZE}}{{UNIT}}' ),
			)
		);
	}

	/**
	 * {@inheritdoc}
	 */
	protected function render_thumbnail() {
		if ( empty( $this->get_instance_value( 'thumbnail' ) ) && ! \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
			return;
		}
		$html = $this->thumbnail_html();
		if ( empty( $html ) ) {
			return;
		}
		?>
		<a class="elementor-post__thumbnail__link" href="<?php echo esc_url( $this->current_permalink ); ?>" tabindex="-1" <?php echo $this->get_optional_link_attributes_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed string. ?>>
		<div class="elementor-post__thumbnail"><?php echo wp_kses_post( $html ); ?></div>
		</a>
		<?php
	}

	/**
	 * Prints the content of the current post.
	 *
	 * @param bool $with_wrapper Whether to wrap it in `.elementor-post__content`.
	 * @param bool $with_css     Whether to print the post's CSS with it.
	 */
	public function render_post_content( $with_wrapper = false, $with_css = true ) {
		static $printed = array();
		static $depth   = 0;

		$post = get_post();
		if ( ! $post ) {
			return;
		}

		if ( post_password_required( $post->ID ) ) {
			echo get_the_password_form( $post->ID ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			return;
		}

		// A post that lists itself would loop forever.
		if ( isset( $printed[ $post->ID ] ) ) {
			return;
		}
		++$depth;
		$printed[ $post->ID ] = true;

		$elementor = \Elementor\Plugin::$instance;
		$edit_mode = $elementor->editor->is_edit_mode();

		if ( $elementor->preview->is_preview_mode( $post->ID ) ) {
			$content = $elementor->preview->builder_wrapper( '' );
		} else {
			$document = class_exists( '\OpenBuilder\ThemeBuilder\Module' ) ? \OpenBuilder\ThemeBuilder\Module::instance()->get_document( $post->ID ) : null;
			if ( $document ) {
				$preview_type = (string) $document->get_settings( 'preview_type' );
				$preview_id   = $document->get_settings( 'preview_id' );
				if ( 0 === strpos( $preview_type, 'single' ) && ! empty( $preview_id ) ) {
					$post = get_post( $preview_id );
					if ( ! $post ) {
						--$depth;
						return;
					}
				}
			}

			$elementor->editor->set_edit_mode( false );
			$content = $elementor->frontend->get_builder_content( $post->ID, $with_css );
			$elementor->frontend->remove_content_filter();

			if ( empty( $content ) ) {
				setup_postdata( $post );
				/** This filter is documented in wp-includes/post-template.php */
				echo apply_filters( 'the_content', get_the_content() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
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
				--$depth;
				$elementor->editor->set_edit_mode( $edit_mode );
				return;
			}

			$elementor->frontend->remove_content_filters();
			/** This filter is documented in wp-includes/post-template.php */
			$content = apply_filters( 'the_content', $content );
			$elementor->frontend->restore_content_filters();
		}

		$elementor->editor->set_edit_mode( $edit_mode );

		if ( $with_wrapper ) {
			echo '<div class="elementor-post__content">' . balanceTags( $content, true ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		} else {
			echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}

		--$depth;
		if ( 0 === $depth ) {
			$printed = array();
		}
	}

	/**
	 * {@inheritdoc}
	 */
	protected function render_post() {
		$this->render_post_header();
		$this->render_thumbnail();
		$this->render_text_header();
		$this->render_title();
		$this->render_meta_data();
		$this->render_post_content( true );
		$this->render_text_footer();
		$this->render_post_footer();
	}
}
