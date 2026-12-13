<?php
/**
 * Cards skin of the post listings.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Site\Posts\Skins;

use Elementor\Controls_Manager;
use Elementor\Core\Kits\Documents\Tabs\Global_Colors;
use Elementor\Core\Kits\Documents\Tabs\Global_Typography;
use Elementor\Group_Control_Typography;
use Elementor\Widget_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Posts as cards with a term badge and the author's avatar.
 */
class Skin_Cards extends Skin_Base {

	/**
	 * {@inheritdoc}
	 */
	public function get_id() {
		return 'cards';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Cards', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function _register_controls_actions() { // phpcs:ignore PSR2.Methods.MethodDeclaration.Underscore
		parent::_register_controls_actions();
		$skin = str_replace( '-', '_', $this->get_id() );
		add_action( 'elementor/element/' . $this->widget_name() . '/' . $skin . '_section_design_image/before_section_end', array( $this, 'register_additional_design_image_controls' ) );
	}

	/**
	 * {@inheritdoc}
	 */
	public function register_controls( Widget_Base $widget ) {
		parent::register_controls( $widget );
		$this->register_badge_controls();
		$this->register_avatar_controls();
	}

	/**
	 * {@inheritdoc}
	 */
	public function register_design_controls() {
		$this->register_design_layout_controls();
		$this->register_design_card_controls();
		$this->register_design_image_controls();
		$this->register_design_content_controls();
	}

	/**
	 * {@inheritdoc}
	 */
	protected function register_thumbnail_controls() {
		parent::register_thumbnail_controls();
		$this->remove_responsive_control( 'image_width' );
		$this->update_control(
			'thumbnail',
			array(
				'label'       => __( 'Show Image', 'openbuilder' ),
				'options'     => array(
					'top'  => __( 'Yes', 'openbuilder' ),
					'none' => __( 'No', 'openbuilder' ),
				),
				'render_type' => 'template',
			)
		);
	}

	/**
	 * {@inheritdoc}
	 */
	protected function register_meta_data_controls() {
		parent::register_meta_data_controls();
		$this->update_control( 'meta_separator', array( 'default' => '•' ) );
	}

	/**
	 * Badge and avatar styles, added to the image section.
	 */
	public function register_additional_design_image_controls() {
		$this->update_control(
			'image_spacing',
			array(
				'selectors' => array( '{{WRAPPER}} .elementor-post__text' => 'margin-top: {{SIZE}}{{UNIT}}' ),
				'condition' => array( $this->get_control_id( 'thumbnail!' ) => 'none' ),
			)
		);

		$this->remove_control( 'img_border_radius' );

		$badge     = array( $this->get_control_id( 'show_badge' ) => 'yes' );
		$badge_css = '{{WRAPPER}} .elementor-post__card .elementor-post__badge';

		$this->add_control(
			'heading_badge_style',
			array(
				'label'     => __( 'Badge', 'openbuilder' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
				'condition' => $badge,
			)
		);

		$this->add_control(
			'badge_position',
			array(
				'label'     => __( 'Badge Position', 'openbuilder' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'left'  => array(
						'title' => __( 'Left', 'openbuilder' ),
						'icon'  => 'eicon-h-align-left',
					),
					'right' => array(
						'title' => __( 'Right', 'openbuilder' ),
						'icon'  => 'eicon-h-align-right',
					),
				),
				'default'   => 'right',
				'selectors' => array( '{{WRAPPER}} .elementor-post__badge' => '{{VALUE}}: 0' ),
				'condition' => $badge,
			)
		);

		$this->add_control(
			'badge_bg_color',
			array(
				'label'     => __( 'Background Color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $badge_css => 'background-color: {{VALUE}};' ),
				'global'    => array( 'default' => Global_Colors::COLOR_ACCENT ),
				'condition' => $badge,
			)
		);

		$this->add_control(
			'badge_color',
			array(
				'label'     => __( 'Text Color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $badge_css => 'color: {{VALUE}};' ),
				'condition' => $badge,
			)
		);

		$this->add_control(
			'badge_radius',
			array(
				'label'      => __( 'Border Radius', 'openbuilder' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
				'range'      => self::range( 50 ),
				'selectors'  => array( $badge_css => 'border-radius: {{SIZE}}{{UNIT}};' ),
				'condition'  => $badge,
			)
		);

		$this->add_control(
			'badge_size',
			array(
				'label'      => __( 'Size', 'openbuilder' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', 'rem', 'custom' ),
				'range'      => array(
					'px'  => array(
						'min' => 5,
						'max' => 50,
					),
					'em'  => array(
						'min' => 0.5,
						'max' => 5,
					),
					'rem' => array(
						'min' => 0.5,
						'max' => 5,
					),
				),
				'selectors'  => array( $badge_css => 'font-size: {{SIZE}}{{UNIT}}' ),
				'condition'  => $badge,
			)
		);

		$this->add_control(
			'badge_margin',
			array(
				'label'      => __( 'Margin', 'openbuilder' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
				'range'      => self::range( 50 ),
				'default'    => array( 'size' => 20 ),
				'selectors'  => array( $badge_css => 'margin: {{SIZE}}{{UNIT}}' ),
				'condition'  => $badge,
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'      => 'badge_typography',
				'global'    => array( 'default' => Global_Typography::TYPOGRAPHY_ACCENT ),
				'selector'  => $badge_css,
				'exclude'   => array( 'font_size', 'line-height' ),
				'condition' => $badge,
			)
		);

		$avatar = array( $this->get_control_id( 'show_avatar' ) => 'show-avatar' );

		$this->add_control(
			'heading_avatar_style',
			array(
				'label'     => __( 'Avatar', 'openbuilder' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
				'condition' => array( $this->get_control_id( 'thumbnail!' ) => 'none' ) + $avatar,
			)
		);

		$this->add_control(
			'avatar_size',
			array(
				'label'      => __( 'Size', 'openbuilder' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', 'rem', 'custom' ),
				'range'      => self::range(),
				'selectors'  => array(
					'{{WRAPPER}} .elementor-post__avatar'           => 'top: calc(-{{SIZE}}{{UNIT}} / 2);',
					'{{WRAPPER}} .elementor-post__avatar img'       => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .elementor-post__thumbnail__link' => 'margin-bottom: calc({{SIZE}}{{UNIT}} / 2)',
				),
				'condition'  => $avatar,
			)
		);
	}

	/**
	 * Badge switch and taxonomy.
	 */
	public function register_badge_controls() {
		$this->add_control( 'show_badge', self::show_switch( __( 'Badge', 'openbuilder' ), array( 'separator' => 'before' ) ) );

		$this->add_control(
			'badge_taxonomy',
			array(
				'label'       => __( 'Badge Taxonomy', 'openbuilder' ),
				'type'        => Controls_Manager::SELECT2,
				'label_block' => true,
				'default'     => 'category',
				'options'     => $this->taxonomy_choices(),
				'condition'   => array( $this->get_control_id( 'show_badge' ) => 'yes' ),
			)
		);
	}

	/**
	 * Avatar switch.
	 */
	public function register_avatar_controls() {
		$this->add_control(
			'show_avatar',
			array(
				'label'        => __( 'Avatar', 'openbuilder' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Show', 'openbuilder' ),
				'label_off'    => __( 'Hide', 'openbuilder' ),
				'return_value' => 'show-avatar',
				'default'      => 'show-avatar',
				'separator'    => 'before',
				'prefix_class' => 'elementor-posts--',
				'render_type'  => 'template',
				'condition'    => array( $this->get_control_id( 'thumbnail!' ) => 'none' ),
			)
		);
	}

	/**
	 * Card style section.
	 */
	public function register_design_card_controls() {
		$card = '{{WRAPPER}} .elementor-post__card';

		$this->start_controls_section(
			'section_design_card',
			array(
				'label' => __( 'Card', 'openbuilder' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'card_bg_color',
			array(
				'label'     => __( 'Background Color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $card => 'background-color: {{VALUE}}' ),
			)
		);

		$this->add_control(
			'card_border_color',
			array(
				'label'     => __( 'Border Color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $card => 'border-color: {{VALUE}}' ),
			)
		);

		$this->add_control(
			'card_border_width',
			array(
				'label'      => __( 'Border Width', 'openbuilder' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
				'range'      => self::range( 20 ),
				'selectors'  => array( $card => 'border-width: {{SIZE}}{{UNIT}}' ),
			)
		);

		$this->add_control(
			'card_border_radius',
			array(
				'label'      => __( 'Border Radius', 'openbuilder' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
				'range'      => self::range( 200 ),
				'selectors'  => array( $card => 'border-radius: {{SIZE}}{{UNIT}}' ),
			)
		);

		$this->add_control(
			'card_padding',
			array(
				'label'      => __( 'Horizontal Padding', 'openbuilder' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', 'rem', 'custom' ),
				'range'      => self::range( 50 ),
				'selectors'  => array(
					'{{WRAPPER}} .elementor-post__text'      => 'padding: 0 {{SIZE}}{{UNIT}}',
					'{{WRAPPER}} .elementor-post__meta-data' => 'padding: 10px {{SIZE}}{{UNIT}}',
					'{{WRAPPER}} .elementor-post__avatar'    => 'padding-right: {{SIZE}}{{UNIT}}; padding-left: {{SIZE}}{{UNIT}}',
				),
			)
		);

		$this->add_control(
			'card_vertical_padding',
			array(
				'label'      => __( 'Vertical Padding', 'openbuilder' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', 'rem', 'custom' ),
				'range'      => self::range( 50 ),
				'selectors'  => array( $card => 'padding-top: {{SIZE}}{{UNIT}}; padding-bottom: {{SIZE}}{{UNIT}}' ),
			)
		);

		// Named like a box shadow group field so it can become one later.
		$this->add_control(
			'box_shadow_box_shadow_type',
			array(
				'label'        => __( 'Box Shadow', 'openbuilder' ),
				'type'         => Controls_Manager::SWITCHER,
				'prefix_class' => 'elementor-card-shadow-',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'hover_effect',
			array(
				'label'        => __( 'Hover Effect', 'openbuilder' ),
				'type'         => Controls_Manager::SELECT,
				'label_block'  => false,
				'options'      => array(
					'none'     => __( 'None', 'openbuilder' ),
					'gradient' => __( 'Gradient', 'openbuilder' ),
				),
				'default'      => 'gradient',
				'separator'    => 'before',
				'prefix_class' => 'elementor-posts__hover-',
			)
		);

		$this->add_control(
			'meta_border_color',
			array(
				'label'     => __( 'Meta Border Color', 'openbuilder' ),
				'type'      => Controls_Manager::COLOR,
				'separator' => 'before',
				'selectors' => array( '{{WRAPPER}} .elementor-post__card .elementor-post__meta-data' => 'border-top-color: {{VALUE}}' ),
				'condition' => array( $this->get_control_id( 'meta_data!' ) => array() ),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * {@inheritdoc}
	 */
	protected function register_design_content_controls() {
		parent::register_design_content_controls();
		$this->remove_control( 'meta_spacing' );
		$this->update_control(
			'read_more_spacing',
			array( 'selectors' => array( '{{WRAPPER}} .elementor-post__read-more' => 'margin-bottom: {{SIZE}}{{UNIT}};' ) ),
			array( 'recursive' => true )
		);
	}

	/**
	 * Taxonomies shown in menus.
	 *
	 * @return array
	 */
	protected function taxonomy_choices() {
		$choices = array( '' => '' );
		foreach ( get_taxonomies( array( 'show_in_nav_menus' => true ), 'objects' ) as $taxonomy ) {
			$choices[ $taxonomy->name ] = $taxonomy->label;
		}
		return $choices;
	}

	/**
	 * {@inheritdoc}
	 */
	protected function render_post_header() {
		?>
		<article <?php post_class( array( 'elementor-post elementor-grid-item' ) ); ?> role="listitem">
			<div class="elementor-post__card">
		<?php
	}

	/**
	 * {@inheritdoc}
	 */
	protected function render_post_footer() {
		?>
			</div>
		</article>
		<?php
	}

	/**
	 * Prints the author's avatar.
	 */
	protected function render_avatar() {
		?>
		<div class="elementor-post__avatar">
			<?php echo get_avatar( get_the_author_meta( 'ID' ), 128, '', get_the_author_meta( 'display_name' ) ); ?>
		</div>
		<?php
	}

	/**
	 * Prints the first term of the badge taxonomy.
	 */
	protected function render_badge() {
		$taxonomy = $this->get_instance_value( 'badge_taxonomy' );
		if ( empty( $taxonomy ) || ! taxonomy_exists( $taxonomy ) ) {
			return;
		}
		$terms = get_the_terms( get_the_ID(), $taxonomy );
		if ( empty( $terms[0] ) ) {
			return;
		}
		?>
		<div class="elementor-post__badge"><?php echo esc_html( $terms[0]->name ); ?></div>
		<?php
	}

	/**
	 * {@inheritdoc}
	 */
	protected function render_thumbnail() {
		if ( 'none' === $this->get_instance_value( 'thumbnail' ) ) {
			return;
		}
		$html = $this->thumbnail_html();
		if ( empty( $html ) ) {
			return;
		}
		?>
		<a class="elementor-post__thumbnail__link" href="<?php echo esc_url( get_permalink() ); ?>" tabindex="-1" <?php echo $this->get_optional_link_attributes_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed string. ?>><div class="elementor-post__thumbnail"><?php echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built by wp_get_attachment_image(). ?></div></a>
		<?php
		if ( $this->get_instance_value( 'show_badge' ) ) {
			$this->render_badge();
		}
		if ( $this->get_instance_value( 'show_avatar' ) ) {
			$this->render_avatar();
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
		$this->render_excerpt();
		$this->render_read_more();
		$this->render_text_footer();
		$this->render_meta_data();
		$this->render_post_footer();
	}
}
