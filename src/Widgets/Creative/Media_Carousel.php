<?php
/**
 * Media Carousel widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Creative;

use Elementor\Control_Media;
use Elementor\Embed;
use Elementor\Icons_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Carousel, slideshow (with thumbnails) or coverflow of images and videos.
 */
class Media_Carousel extends Carousel_Base {

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'media-carousel';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Media Carousel', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_icon() {
		return 'eicon-media-carousel';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_keywords() {
		return array( 'media', 'carousel', 'slideshow', 'image', 'video', 'lightbox' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_style_depends(): array {
		return array( 'e-swiper', 'widget-media-carousel', 'widget-carousel-module-base' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function render() {
		$s = $this->get_settings_for_display();

		if ( $s['overlay'] ) {
			$this->add_render_attribute( 'image-overlay', 'class', array( 'elementor-carousel-image-overlay', 'e-overlay-animation-' . $s['overlay_animation'] ) );
		}

		$this->print_slider();

		if ( 'slideshow' !== $s['skin'] || count( $s['slides'] ) <= 1 ) {
			return;
		}

		$s['thumbs_slider']   = true;
		$s['container_class'] = 'elementor-thumbnails-swiper';
		$s['show_arrows']     = false;
		$this->print_slider( $s );
	}

	/**
	 * Caption text from the image attachment.
	 *
	 * @param array $slide Slide.
	 * @return string
	 */
	private function caption( array $slide ) {
		$type = $this->get_settings( 'caption' );
		if ( empty( $type ) ) {
			return '';
		}
		$post = get_post( $slide['image']['id'] );
		if ( ! $post || ! self::may_show( $post ) ) {
			return '';
		}
		if ( 'caption' === $type ) {
			return $post->post_excerpt;
		}
		return 'title' === $type ? $post->post_title : $post->post_content;
	}

	/**
	 * Whether the visitor may see the attachment's texts.
	 *
	 * @param \WP_Post $post Attachment.
	 * @return bool
	 */
	private static function may_show( $post ) {
		if ( 'attachment' === $post->post_type && 0 === strpos( $post->post_mime_type, 'image/' ) ) {
			return true;
		}
		$can_edit = current_user_can( 'edit_post', $post->ID );
		if ( 'private' === $post->post_status && ! current_user_can( 'read_private_posts', $post->ID ) ) {
			return false;
		}
		if ( 'publish' !== $post->post_status && ! $can_edit ) {
			return false;
		}
		return ! ( post_password_required( $post->ID ) && ! $can_edit );
	}

	/**
	 * Link target of a slide.
	 *
	 * @param array $slide Slide.
	 * @return string
	 */
	private static function link_to( array $slide ) {
		if ( ! empty( $slide['video']['url'] ) ) {
			return $slide['image']['url'] ? $slide['image']['url'] : '#';
		}
		if ( ! $slide['image_link_to_type'] ) {
			return '';
		}
		return 'custom' === $slide['image_link_to_type'] ? $slide['image_link_to']['url'] : $slide['image']['url'];
	}

	/**
	 * {@inheritdoc}
	 */
	protected function print_slide( array $slide, array $s, $key ) {
		if ( ! empty( $s['thumbs_slider'] ) ) {
			$s['video_play_icon'] = false;
		}

		$this->add_render_attribute(
			$key . '-image',
			array(
				'class'      => 'elementor-carousel-image',
				'role'       => 'img',
				'aria-label' => Control_Media::get_image_alt( $slide['image'] ),
			)
		);
		$this->add_render_attribute( $key . '-image', self::image_attributes( $this->slide_image_url( $slide, $s ), 'yes' === $s['lazyload'], 'style' ) );

		$link = self::link_to( $slide );

		if ( $link && empty( $s['thumbs_slider'] ) ) {
			if ( 'custom' === $slide['image_link_to_type'] ) {
				$this->add_link_attributes( $key . '_link', $slide['image_link_to'] );
			} else {
				$this->add_render_attribute( $key . '_link', 'href', esc_url( $link ) );
				$this->add_lightbox_data_attributes( $key . '_link', $slide['image']['id'], 'yes', $this->get_id() );
				if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
					$this->add_render_attribute( $key . '_link', 'class', 'elementor-clickable' );
				}
			}

			if ( 'video' === $slide['type'] && $slide['video']['url'] ) {
				$embed = Embed::get_embed_url(
					$slide['video']['url'],
					array(
						'autoplay' => 1,
						'rel'      => 0,
						'controls' => 0,
					)
				);
				$this->add_render_attribute( $key . '_link', 'data-elementor-lightbox-video', $embed );
			}

			echo '<a ' . $this->get_render_attribute_string( $key . '_link' ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}

		$this->print_image( $slide, $key, $s );

		if ( $link ) {
			echo '</a>';
		}
	}

	/**
	 * Prints the slide image box, play icon and overlay.
	 *
	 * @param array  $slide Slide.
	 * @param string $key   Attribute key.
	 * @param array  $s     Settings.
	 */
	private function print_image( array $slide, $key, array $s ) {
		?>
		<div <?php $this->print_render_attribute_string( $key . '-image' ); ?>>

			<?php if ( 'yes' === $s['lazyload'] ) : ?>
				<div class="swiper-lazy-preloader"></div>
			<?php endif; ?>

			<?php if ( 'video' === $slide['type'] && $s['video_play_icon'] ) : ?>
				<div class="elementor-custom-embed-play">
					<?php
					Icons_Manager::render_icon(
						array(
							'library' => 'eicons',
							'value'   => 'eicon-play',
						),
						array( 'aria-hidden' => 'true' )
					);
					?>
					<span class="elementor-screen-only"><?php echo esc_html( __( 'Play', 'openbuilder' ) ); ?></span>
				</div>
			<?php endif; ?>
		</div>
		<?php if ( $s['overlay'] ) : ?>
			<div <?php $this->print_render_attribute_string( 'image-overlay' ); ?>>
				<?php
				if ( 'text' === $s['overlay'] ) {
					echo wp_kses_post( $this->caption( $slide ) );
				} else {
					Icons_Manager::render_icon(
						array(
							'library' => 'fa-solid',
							'value'   => 'fas fa-' . $s['icon'],
						)
					);
				}
				?>
			</div>
			<?php
		endif;
	}
}
