<?php
/**
 * Product meta widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Woo;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * SKU, categories and tags.
 */
class Product_Meta extends Base {

	/**
	 * Saved widget name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'woocommerce-product-meta';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Product Meta', 'openbuilder' );
	}

	/**
	 * Style handles.
	 *
	 * @return string[]
	 */
	public function get_style_depends(): array {
		return array( 'widget-woocommerce-product-meta' );
	}

	/**
	 * Setting, or a default caption.
	 *
	 * @param array  $settings Settings.
	 * @param string $key      Setting key.
	 * @param string $fallback Default text.
	 * @return string
	 */
	private function caption( $settings, $key, $fallback ) {
		return ! empty( $settings[ $key ] ) ? $settings[ $key ] : $fallback;
	}

	/**
	 * One meta line: label and linked terms.
	 *
	 * @param \WC_Product $product  Product.
	 * @param string      $class    Wrapper class.
	 * @param string      $taxonomy Taxonomy.
	 * @param int         $count    Number of terms.
	 * @param string      $single   Label for one term.
	 * @param string      $plural   Label for several terms.
	 */
	private function print_terms( $product, $class, $taxonomy, $count, $single, $plural ) {
		if ( ! $count ) {
			return;
		}
		printf(
			'<span class="%1$s detail-container"><span class="detail-label">%2$s</span> <span class="detail-content">%3$s</span></span>',
			esc_attr( $class ),
			esc_html( 1 === $count ? $single : $plural ),
			get_the_term_list( $product->get_id(), $taxonomy, '', ', ' ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core term links.
		);
	}

	/**
	 * Prints the meta block.
	 */
	protected function render() {
		global $product;
		$product = $this->get_product(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited,WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- WooCommerce template global, set on purpose.
		if ( ! $product ) {
			return;
		}

		$settings = $this->get_settings_for_display();
		$sku      = $product->get_sku();
		?>
		<div class="product_meta">

			<?php do_action( 'woocommerce_product_meta_start' ); ?>

			<?php if ( wc_product_sku_enabled() && ( $sku || $product->is_type( 'variable' ) ) ) : ?>
				<span class="sku_wrapper detail-container">
					<span class="detail-label">
						<?php echo esc_html( $this->caption( $settings, 'sku_caption', __( 'SKU', 'openbuilder' ) ) ); ?>
					</span>
					<span class="sku">
						<?php echo esc_html( $sku ? $sku : $this->caption( $settings, 'sku_missing_caption', __( 'N/A', 'openbuilder' ) ) ); ?>
					</span>
				</span>
			<?php endif; ?>

			<?php $this->print_terms( $product, 'posted_in', 'product_cat', count( $product->get_category_ids() ), $this->caption( $settings, 'category_caption_single', __( 'Category', 'openbuilder' ) ), $this->caption( $settings, 'category_caption_plural', __( 'Categories', 'openbuilder' ) ) ); ?>

			<?php $this->print_terms( $product, 'tagged_as', 'product_tag', count( $product->get_tag_ids() ), $this->caption( $settings, 'tag_caption_single', __( 'Tag', 'openbuilder' ) ), $this->caption( $settings, 'tag_caption_plural', __( 'Tags', 'openbuilder' ) ) ); ?>

			<?php do_action( 'woocommerce_product_meta_end' ); ?>

		</div>
		<?php
	}
}
