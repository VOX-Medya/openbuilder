<?php
/**
 * Price List widget.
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
 * Menu-style list of items with prices, images and descriptions.
 */
class Price_List extends Base {

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'price-list';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Price List', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_icon() {
		return 'eicon-price-list';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_keywords() {
		return array( 'pricing', 'list', 'menu', 'price', 'product' );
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
	 * {@inheritdoc}
	 */
	public function get_style_depends(): array {
		return array( 'widget-price-list' );
	}

	/**
	 * Image tag of an item.
	 *
	 * @param array $item Item.
	 * @param array $s    Settings.
	 * @return string
	 */
	private function image( array $item, array $s ) {
		if ( 'custom' === $s['image_size_size'] ) {
			$src = Group_Control_Image_Size::get_attachment_image_src( $item['image']['id'], 'image_size', $s );
		} else {
			$data = wp_get_attachment_image_src( $item['image']['id'], $s['image_size_size'] );
			$src  = $data ? $data[0] : '';
		}
		return sprintf( '<img src="%s" alt="%s" loading="lazy" />', esc_url( $src ), esc_attr( wp_kses_post( $item['title'] ) ) );
	}

	/**
	 * Opening markup of an item.
	 *
	 * @param array $item Item.
	 * @return string
	 */
	private function item_open( array $item ) {
		if ( ! $item['link']['url'] ) {
			return '<li class="elementor-price-list-item">';
		}
		$key = 'item-link-' . $item['_id'];
		$this->add_render_attribute( $key, 'class', 'elementor-price-list-item' );
		$this->add_link_attributes( $key, $item['link'] );
		return '<li><a ' . $this->get_render_attribute_string( $key ) . '>';
	}

	/**
	 * {@inheritdoc}
	 */
	protected function render() {
		$s = $this->get_settings_for_display();
		?>

		<ul class="elementor-price-list">

		<?php
		foreach ( $s['price_list'] as $index => $item ) {
			if ( empty( $item['title'] ) && empty( $item['price'] ) && empty( $item['item_description'] ) ) {
				continue;
			}
			$title_key = $this->get_repeater_setting_key( 'title', 'price_list', $index );
			$desc_key  = $this->get_repeater_setting_key( 'item_description', 'price_list', $index );
			$this->add_inline_editing_attributes( $title_key );
			$this->add_inline_editing_attributes( $desc_key );
			$this->add_render_attribute( $title_key, 'class', 'elementor-price-list-title' );
			$this->add_render_attribute( $desc_key, 'class', 'elementor-price-list-description' );

			echo $this->item_open( $item ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped attributes.
			if ( ! empty( $item['image']['url'] ) ) :
				?>
					<div class="elementor-price-list-image">
					<?php echo $this->image( $item, $s ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in image(). ?>
				</div>
			<?php endif; ?>

				<div class="elementor-price-list-text">
				<?php if ( ! empty( $item['title'] ) || ! empty( $item['price'] ) ) : ?>
					<div class="elementor-price-list-header">
					<?php if ( ! empty( $item['title'] ) ) : ?>
						<<?php Utils::print_validated_html_tag( $s['title_tag'] ); ?> <?php $this->print_render_attribute_string( $title_key ); ?>>
							<?php $this->print_unescaped_setting( 'title', 'price_list', $index ); ?>
						</<?php Utils::print_validated_html_tag( $s['title_tag'] ); ?>>
					<?php endif; ?>
						<?php if ( 'none' !== $s['separator_style'] ) : ?>
							<span class="elementor-price-list-separator"></span>
						<?php endif; ?>
						<?php if ( ! empty( $item['price'] ) ) : ?>
							<span class="elementor-price-list-price"><?php $this->print_unescaped_setting( 'price', 'price_list', $index ); ?></span>
						<?php endif; ?>
				</div>
				<?php endif; ?>
					<?php if ( ! empty( $item['item_description'] ) ) : ?>
						<<?php Utils::print_validated_html_tag( $s['description_tag'] ); ?> <?php $this->print_render_attribute_string( $desc_key ); ?>>
							<?php $this->print_unescaped_setting( 'item_description', 'price_list', $index ); ?>
						</<?php Utils::print_validated_html_tag( $s['description_tag'] ); ?>>
					<?php endif; ?>
			</div>
			<?php
			echo $item['link']['url'] ? '</a></li>' : '</li>';
			echo "\n";
		}
		?>

		</ul>

		<?php
	}
}
