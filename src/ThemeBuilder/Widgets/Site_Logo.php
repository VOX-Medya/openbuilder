<?php
/**
 * Site Logo widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\ThemeBuilder\Widgets;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Image_Size;
use Elementor\Widget_Image;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Image widget filled with the site logo, linked to the home page by default.
 */
class Site_Logo extends Widget_Image {

	use Widget_Trait;

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'theme-site-logo';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Site Logo', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_icon() {
		return 'eicon-site-logo';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_categories() {
		return array( 'theme-elements' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_keywords() {
		return array( 'site', 'logo', 'branding' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function register_controls() {
		parent::register_controls();

		$this->update_control( 'section_image', array( 'label' => __( 'Site Logo', 'openbuilder' ) ) );

		$this->update_control(
			'image',
			array(
				'label'   => __( 'Site Logo', 'openbuilder' ),
				'dynamic' => array(
					'default' => \Elementor\Plugin::$instance->dynamic_tags->tag_data_to_tag_text( null, 'site-logo' ),
				),
			),
			array( 'recursive' => true )
		);

		$this->update_control(
			'image_size',
			array(
				'separator' => 'before',
				'default'   => 'full',
			)
		);

		$this->update_control(
			'link_to',
			array(
				'options' => array(
					'none'     => __( 'None', 'openbuilder' ),
					'site_url' => __( 'Site URL', 'openbuilder' ),
					'custom'   => __( 'Custom URL', 'openbuilder' ),
					'file'     => __( 'Media File', 'openbuilder' ),
				),
				'default' => 'site_url',
			),
			array( 'recursive' => true )
		);

		$this->update_control(
			'caption_source',
			array(
				'options' => array(
					'none'       => __( 'None', 'openbuilder' ),
					'attachment' => __( 'Attachment Caption', 'openbuilder' ),
				),
			)
		);

		$this->remove_control( 'caption' );

		$this->add_control(
			'site_logo_notice',
			array(
				'type'       => Controls_Manager::ALERT,
				'alert_type' => 'info',
				'content'    => esc_html__( 'The logo comes from Appearance → Customize → Site Identity.', 'openbuilder' ),
			),
			array(
				'position' => array(
					'of'   => 'image',
					'type' => 'control',
					'at'   => 'after',
				),
			)
		);
	}

	/**
	 * {@inheritdoc}
	 */
	protected function render() {
		$settings = $this->get_settings_for_display();
		if ( empty( $settings['image']['url'] ) ) {
			return;
		}

		$has_caption = ! empty( $settings['caption_source'] ) && 'none' !== $settings['caption_source'];
		$link        = $this->get_link_url( $settings );

		if ( $link ) {
			$this->add_link_attributes( 'link', $link );
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				$this->add_render_attribute( 'link', 'class', 'elementor-clickable' );
			}
			if ( 'file' === $settings['link_to'] ) {
				$this->add_lightbox_data_attributes( 'link', $settings['image']['id'], $settings['open_lightbox'] );
			}
		}
		?>
		<?php if ( $has_caption ) : ?>
		<figure class="wp-caption">
	<?php endif; ?>
		<?php if ( $link ) : ?>
		<a <?php $this->print_render_attribute_string( 'link' ); ?>>
	<?php endif; ?>
		<?php Group_Control_Image_Size::print_attachment_image_html( $settings ); ?>
		<?php if ( $link ) : ?>
		</a>
	<?php endif; ?>
		<?php if ( $has_caption ) : ?>
			<figcaption class="widget-image-caption wp-caption-text"><?php echo wp_kses_post( $this->get_caption_text( $settings ) ); ?></figcaption>
		<?php endif; ?>
		<?php if ( $has_caption ) : ?>
		</figure>
	<?php endif; ?>
		<?php
	}

	/**
	 * {@inheritdoc}
	 */
	protected function get_html_wrapper_class() {
		return parent::get_html_wrapper_class() . ' elementor-widget-' . parent::get_name();
	}

	/**
	 * Link target for the logo.
	 *
	 * @param array $settings Widget settings.
	 * @return array|false
	 */
	protected function get_link_url( $settings ) {
		switch ( $settings['link_to'] ) {
			case 'none':
				return false;
			case 'custom':
				return ! empty( $settings['link']['url'] ) ? $settings['link'] : false;
			case 'site_url':
				$url = \Elementor\Plugin::$instance->dynamic_tags->get_tag_data_content( null, 'site-url' );
				return array( 'url' => $url ? $url : '' );
			default:
				return array( 'url' => $settings['image']['url'] );
		}
	}

	/**
	 * Attachment caption when chosen.
	 *
	 * @param array $settings Widget settings.
	 * @return string
	 */
	private function get_caption_text( $settings ) {
		if ( ! empty( $settings['caption_source'] ) && 'attachment' === $settings['caption_source'] && ! empty( $settings['image']['id'] ) ) {
			return (string) wp_get_attachment_caption( $settings['image']['id'] );
		}
		return '';
	}
}
