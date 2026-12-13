<?php
/**
 * Gallery widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Creative;

use Elementor\Group_Control_Image_Size;
use Elementor\Utils;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Grid, justified or masonry gallery with optional filter bar, overlay and
 * lightbox. Layout is done in the browser by Elementor's gallery library.
 */
class Gallery extends Base {

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'gallery';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Gallery', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_icon() {
		return 'eicon-gallery-justified';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_keywords() {
		return array( 'gallery', 'image', 'photo', 'masonry', 'justified', 'grid', 'lightbox', 'filter' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_script_depends() {
		return array( 'elementor-gallery', 'ob-gallery' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_style_depends(): array {
		return array( 'widget-gallery', 'elementor-gallery', 'e-transitions' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function is_dynamic_content(): bool {
		return false;
	}

	/**
	 * {@inheritdoc}
	 */
	public function has_widget_inner_wrapper(): bool {
		return ! self::optimized_markup();
	}

	/**
	 * Static rendering: grid layout and background images in inline styles.
	 */
	protected function render_static() {
		$s       = $this->get_settings_for_display();
		$gap     = $s['gap']['size'] . $s['gap']['unit'];
		$columns = $s['columns'] ? $s['columns'] : 4;
		$ratio   = '75';

		if ( $s['aspect_ratio'] ) {
			$parts = explode( ':', $s['aspect_ratio'] );
			$ratio = ( $parts[1] / $parts[0] ) * 100;
		}

		$this->add_render_attribute(
			'gallery_container',
			array(
				'style' => "--columns: {$columns}; --aspect-ratio: {$ratio}%; --hgap: {$gap}; --vgap: {$gap};",
				'class' => 'e-gallery-grid',
			)
		);

		foreach ( $this->galleries( $s, true ) as $gallery ) {
			foreach ( $gallery as $item ) {
				if ( 'custom' === $s['thumbnail_image_size'] ) {
					$src = Group_Control_Image_Size::get_attachment_image_src( $item['id'], 'thumbnail_image', $s );
				} else {
					$data = wp_get_attachment_image_src( $item['id'], $s['thumbnail_image_size'] );
					$src  = $data ? $data[0] : '';
				}
				$this->add_render_attribute( 'gallery_item_image_' . $item['id'], 'style', "background-image: url('{$src}');" );
			}
		}

		$this->render();
	}

	/**
	 * Image lists to show, keyed by filter index.
	 *
	 * @param array $s    Settings.
	 * @param bool  $list Re-index the multiple galleries.
	 * @return array
	 */
	private function galleries( array $s, $list = false ) {
		$out = array();
		if ( 'multiple' === $s['gallery_type'] && ! empty( $s['galleries'] ) ) {
			$source = $list ? array_values( $s['galleries'] ) : $s['galleries'];
			foreach ( $source as $index => $gallery ) {
				if ( $gallery['multiple_gallery'] ) {
					if ( $list ) {
						$out[] = $gallery['multiple_gallery'];
					} else {
						$out[ $index ] = $gallery['multiple_gallery'];
					}
				}
			}
		} elseif ( 'single' === $s['gallery_type'] && ! empty( $s['gallery'] ) ) {
			$out[0] = $s['gallery'];
		}
		return $out;
	}

	/**
	 * Texts and sizes of an image.
	 *
	 * @param \WP_Post $attachment Attachment.
	 * @param int      $id         Attachment ID.
	 * @param array    $src        Result of wp_get_attachment_image_src().
	 * @param array    $s          Settings.
	 * @return array
	 */
	private function image_data( $attachment, $id, array $src, array $s ) {
		$full = wp_get_attachment_image_src( $id, 'full' );
		$data = array(
			'alt'         => get_post_meta( $attachment->ID, '_wp_attachment_image_alt', true ),
			'media'       => $full ? $full[0] : '',
			'src'         => $src[0],
			'width'       => $src[1],
			'height'      => $src[2],
			'caption'     => $attachment->post_excerpt,
			'description' => $attachment->post_content,
			'title'       => $attachment->post_title,
		);

		if ( 'custom' === $s['thumbnail_image_size'] ) {
			$data['src']    = Group_Control_Image_Size::get_attachment_image_src( $id, 'thumbnail_image', $s );
			$data['width']  = $s['thumbnail_image_custom_dimension']['width'];
			$data['height'] = $s['thumbnail_image_custom_dimension']['height'];
		}
		return $data;
	}

	/**
	 * Prints the filter bar of a multiple gallery.
	 *
	 * @param array $s Settings.
	 */
	private function print_filter_bar( array $s ) {
		$this->add_render_attribute(
			'titles-container',
			array(
				'class'      => 'elementor-gallery__titles-container',
				'aria-label' => esc_attr__( 'Gallery filter', 'openbuilder' ),
			)
		);
		if ( $s['pointer'] ) {
			$this->add_render_attribute( 'titles-container', 'class', 'e--pointer-' . $s['pointer'] );
			foreach ( $s as $key => $value ) {
				if ( 0 === strpos( $key, 'animation' ) && $value ) {
					$this->add_render_attribute( 'titles-container', 'class', 'e--animation-' . $value );
					break;
				}
			}
		}
		?>
			<div <?php $this->print_render_attribute_string( 'titles-container' ); ?>>
				<?php if ( $s['show_all_galleries'] ) : ?>
					<a class="elementor-item elementor-gallery-title" role="button" tabindex="0" data-gallery-index="all">
						<?php echo wp_kses_post( $s['show_all_galleries_label'] ); ?>
					</a>
				<?php endif; ?>

				<?php
				foreach ( $s['galleries'] as $index => $gallery ) :
					if ( ! $gallery['multiple_gallery'] ) {
						continue;
					}
					?>
					<a class="elementor-item elementor-gallery-title" role="button" tabindex="0" data-gallery-index="<?php echo esc_attr( $index ); ?>">
						<?php $this->print_unescaped_setting( 'gallery_title', 'galleries', $index ); ?>
					</a>
					<?php
				endforeach;
				?>
			</div>
			<?php
	}

	/**
	 * {@inheritdoc}
	 */
	protected function render() {
		$s           = $this->get_settings_for_display();
		$multiple    = 'multiple' === $s['gallery_type'] && ! empty( $s['galleries'] );
		$title_key   = $s['overlay_title'];
		$desc_key    = $s['overlay_description'];
		$has_title   = ! empty( $title_key );
		$has_desc    = ! empty( $desc_key );
		$animated    = ! empty( $s['image_hover_animation'] ) || ! empty( $s['content_hover_animation'] ) || ! empty( $s['background_overlay_hover_animation'] );
		$item_tag    = ! empty( $s['link_to'] ) ? 'a' : 'div';
		$galleries   = $this->galleries( $s );

		if ( $multiple ) {
			$this->print_filter_bar( $s );
		} elseif ( ! $galleries && \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
			?>
			<i class="elementor-widget-empty-icon eicon-gallery-justified"></i>
			<?php
		}

		$this->add_render_attribute( 'gallery_container', 'class', 'elementor-gallery__container' );
		if ( $has_title || $has_desc ) {
			$this->add_render_attribute( 'gallery_item_content', 'class', 'elementor-gallery-item__content' );
			if ( $has_title ) {
				$this->add_render_attribute( 'gallery_item_title', 'class', 'elementor-gallery-item__title' );
			}
			if ( $has_desc ) {
				$this->add_render_attribute( 'gallery_item_description', 'class', 'elementor-gallery-item__description' );
			}
		}
		$this->add_render_attribute( 'gallery_item_background_overlay', 'class', 'elementor-gallery-item__overlay' );

		// Image ID => indexes of the galleries (filters) it belongs to.
		$items = array();
		foreach ( $galleries as $gallery_index => $gallery ) {
			foreach ( $gallery as $item ) {
				if ( in_array( $item['id'], array_keys( $items ), true ) ) {
					$items[ $item['id'] ][] = $gallery_index;
				} else {
					$items[ $item['id'] ] = array( $gallery_index );
				}
			}
		}

		if ( 'random' === $s['order_by'] ) {
			$keys = array_keys( $items );
			shuffle( $keys );
			$items = array_replace( array_flip( $keys ), $items );
		}

		if ( ! $galleries ) {
			return;
		}
		?>
		<div <?php $this->print_render_attribute_string( 'gallery_container' ); ?>>
			<?php
			foreach ( $items as $id => $tags ) :
				$src = wp_get_attachment_image_src( $id, $s['thumbnail_image_size'] );
				if ( ! $src ) {
					continue;
				}
				$data = $this->image_data( get_post( $id ), $id, $src, $s );
				$item = 'gallery_item_' . $id;

				$this->add_render_attribute( $item, 'class', array( 'e-gallery-item', 'elementor-gallery-item' ) );
				if ( $animated ) {
					$this->add_render_attribute( $item, 'class', 'elementor-animated-content' );
				}
				if ( $multiple ) {
					$this->add_render_attribute( $item, 'data-e-gallery-tags', implode( ',', $tags ) );
				}
				if ( $has_title && 'div' === $item_tag ) {
					$this->add_render_attribute( $item, 'tabindex', '0' );
				}
				if ( 'a' === $item_tag ) {
					if ( 'file' === $s['link_to'] ) {
						$this->add_render_attribute( $item, 'href', esc_url( $data['media'] ) );
						if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
							$this->add_render_attribute( $item, 'class', 'elementor-clickable' );
						}
						$this->add_lightbox_data_attributes( $item, $id, $s['open_lightbox'], $this->get_id() );
					} elseif ( 'custom' === $s['link_to'] ) {
						$this->add_link_attributes( $item, $s['url'] );
					}
				}

				$this->add_render_attribute(
					'gallery_item_image_' . $id,
					array(
						'class'          => array( 'e-gallery-image', 'elementor-gallery-item__image' ),
						'data-thumbnail' => $data['src'],
						'data-width'     => $data['width'],
						'data-height'    => $data['height'],
						'aria-label'     => $data['alt'],
						'role'           => 'img',
					)
				);
				?>
				<<?php Utils::print_validated_html_tag( $item_tag ); ?> <?php $this->print_render_attribute_string( $item ); ?>>
					<div <?php $this->print_render_attribute_string( 'gallery_item_image_' . $id ); ?> ></div>
					<?php if ( ! empty( $s['overlay_background'] ) ) : ?>
						<div <?php $this->print_render_attribute_string( 'gallery_item_background_overlay' ); ?>></div>
					<?php endif; ?>
					<?php if ( $has_title || $has_desc ) : ?>
					<div <?php $this->print_render_attribute_string( 'gallery_item_content' ); ?>>
						<?php
						if ( $has_title && ! empty( $data[ $title_key ] ) ) :
							?>
								<div <?php $this->print_render_attribute_string( 'gallery_item_title' ); ?>>
									<?php echo $data[ $title_key ]; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Attachment text, printed as before. ?>
								</div>
							<?php
						endif;
						if ( $has_desc && ! empty( $data[ $desc_key ] ) ) :
							?>
								<div <?php $this->print_render_attribute_string( 'gallery_item_description' ); ?>>
									<?php echo $data[ $desc_key ]; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Attachment text, printed as before. ?>
								</div>
							<?php
						endif;
						?>
					</div>
					<?php endif; ?>
				</<?php Utils::print_validated_html_tag( $item_tag ); ?>>
			<?php endforeach; ?>
		</div>
		<?php
	}
}
