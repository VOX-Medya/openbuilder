<?php
/**
 * Price Table widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Creative;

use Elementor\Icons_Manager;
use Elementor\Utils;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Pricing plan card: header, price, features, button and ribbon.
 */
class Price_Table extends Base {

	/**
	 * Currency symbols by option key.
	 */
	const SYMBOLS = array(
		'dollar'       => '&#36;',
		'euro'         => '&#128;',
		'franc'        => '&#8355;',
		'pound'        => '&#163;',
		'ruble'        => '&#8381;',
		'shekel'       => '&#8362;',
		'baht'         => '&#3647;',
		'yen'          => '&#165;',
		'won'          => '&#8361;',
		'guilder'      => '&fnof;',
		'peso'         => '&#8369;',
		'peseta'       => '&#8359',
		'lira'         => '&#8356;',
		'rupee'        => '&#8360;',
		'indian_rupee' => '&#8377;',
		'real'         => 'R$',
		'krona'        => 'kr',
	);

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'price-table';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Price Table', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_icon() {
		return 'eicon-price-table';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_keywords() {
		return array( 'pricing', 'table', 'plan', 'product', 'button' );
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
		return array( 'widget-price-table' );
	}

	/**
	 * Prints the currency symbol when it belongs at this position.
	 *
	 * @param string $symbol Symbol.
	 * @param string $where  before|after.
	 */
	private function print_symbol( $symbol, $where ) {
		$position = $this->get_settings( 'currency_position' );
		if ( ! empty( $symbol ) && ( empty( $position ) ? 'before' : $position ) === $where ) {
			echo '<span class="elementor-price-table__currency">' . esc_html( $symbol ) . '</span>';
		}
	}

	/**
	 * Prints the features list.
	 *
	 * @param array $s Settings.
	 */
	private function print_features( array $s ) {
		if ( empty( $s['features_list'] ) ) {
			return;
		}
		$migration = Icons_Manager::is_migration_allowed();
		?>
				<ul class="elementor-price-table__features-list">
					<?php
					foreach ( $s['features_list'] as $index => $item ) :
						$key = $this->get_repeater_setting_key( 'item_text', 'features_list', $index );
						$this->add_inline_editing_attributes( $key );
						if ( ! isset( $item['item_icon'] ) && ! $migration ) {
							$item['item_icon'] = 'fa fa-check-circle'; // Value saved before icon libraries existed.
						}
						$use_new = ( ! isset( $item['item_icon'] ) && $migration ) || isset( $item['__fa4_migrated']['selected_item_icon'] );
						?>
						<li class="elementor-repeater-item-<?php echo esc_attr( $item['_id'] ); ?>">
							<div class="elementor-price-table__feature-inner">
								<?php
								if ( ! empty( $item['item_icon'] ) || ! empty( $item['selected_item_icon'] ) ) {
									if ( $use_new ) {
										Icons_Manager::render_icon( $item['selected_item_icon'], array( 'aria-hidden' => 'true' ) );
									} else {
										?>
										<i class="<?php echo esc_attr( $item['item_icon'] ); ?>" aria-hidden="true"></i>
										<?php
									}
								}
								?>
								<?php if ( ! empty( $item['item_text'] ) ) : ?>
									<span <?php $this->print_render_attribute_string( $key ); ?>>
										<?php echo wp_kses_post( $item['item_text'] ); ?>
									</span>
									<?php
								else :
									echo '&nbsp;';
								endif;
								?>
							</div>
						</li>
					<?php endforeach; ?>
				</ul>
		<?php
	}

	/**
	 * Prints the ribbon.
	 *
	 * @param array $s Settings.
	 */
	private function print_ribbon( array $s ) {
		if ( 'yes' !== $s['show_ribbon'] || empty( $s['ribbon_title'] ) ) {
			return;
		}
		$this->add_render_attribute( 'ribbon-wrapper', 'class', 'elementor-ribbon' );
		if ( ! empty( $s['ribbon_horizontal_position'] ) ) {
			$this->add_render_attribute( 'ribbon-wrapper', 'class', 'elementor-ribbon-' . $s['ribbon_horizontal_position'] );
		}
		$this->add_render_attribute( 'ribbon_title', 'class', 'elementor-ribbon-inner' );
		$this->add_inline_editing_attributes( 'ribbon_title' );
		?>
			<div <?php $this->print_render_attribute_string( 'ribbon-wrapper' ); ?>>
				<div <?php $this->print_render_attribute_string( 'ribbon_title' ); ?>>
					<?php echo wp_kses_post( $s['ribbon_title'] ); ?>
				</div>
			</div>
		<?php
	}

	/**
	 * {@inheritdoc}
	 */
	protected function render() {
		$s      = $this->get_settings_for_display();
		$symbol = '';

		if ( ! empty( $s['currency_symbol'] ) ) {
			if ( 'custom' === $s['currency_symbol'] ) {
				$symbol = $s['currency_symbol_custom'];
			} elseif ( isset( self::SYMBOLS[ $s['currency_symbol'] ] ) ) {
				$symbol = self::SYMBOLS[ $s['currency_symbol'] ];
			}
		}

		$parts    = explode( empty( $s['currency_format'] ) ? '.' : $s['currency_format'], $s['price'] );
		$integer  = $parts[0];
		$fraction = 2 === count( $parts ) ? $parts[1] : '';

		$this->add_render_attribute( 'button_text', 'class', array( 'elementor-price-table__button', 'elementor-button', 'elementor-size-' . $s['button_size'] ) );
		if ( ! empty( $s['link']['url'] ) ) {
			$this->add_link_attributes( 'button_text', $s['link'] );
		}
		if ( ! empty( $s['button_hover_animation'] ) ) {
			$this->add_render_attribute( 'button_text', 'class', 'elementor-animation-' . $s['button_hover_animation'] );
		}

		$this->add_render_attribute( 'heading', 'class', 'elementor-price-table__heading' );
		$this->add_render_attribute( 'sub_heading', 'class', 'elementor-price-table__subheading' );
		$this->add_render_attribute( 'period', 'class', array( 'elementor-price-table__period', 'elementor-typo-excluded' ) );
		$this->add_render_attribute( 'footer_additional_info', 'class', 'elementor-price-table__additional_info' );
		$this->add_inline_editing_attributes( 'heading', 'none' );
		$this->add_inline_editing_attributes( 'sub_heading', 'none' );
		$this->add_inline_editing_attributes( 'period', 'none' );
		$this->add_inline_editing_attributes( 'footer_additional_info' );
		$this->add_inline_editing_attributes( 'button_text' );

		$period      = '<span ' . $this->get_render_attribute_string( 'period' ) . '>' . wp_kses_post( $s['period'] ) . '</span>';
		$has_period  = ! empty( $s['period'] );
		$beside      = $has_period && 'beside' === $s['period_position'];
		$heading_tag = Utils::validate_html_tag( $s['heading_tag'] );
		?>

		<div class="elementor-price-table">
			<?php if ( $s['heading'] || $s['sub_heading'] ) : ?>
				<div class="elementor-price-table__header">
					<?php if ( ! empty( $s['heading'] ) ) : ?>
						<<?php Utils::print_validated_html_tag( $heading_tag ); ?> <?php $this->print_render_attribute_string( 'heading' ); ?>>
						<?php echo wp_kses_post( $s['heading'] ); ?>
						</<?php Utils::print_validated_html_tag( $heading_tag ); ?>>
					<?php endif; ?>

					<?php if ( ! empty( $s['sub_heading'] ) ) : ?>
						<span <?php $this->print_render_attribute_string( 'sub_heading' ); ?>>
							<?php echo wp_kses_post( $s['sub_heading'] ); ?>
						</span>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<div class="elementor-price-table__price">
				<?php if ( 'yes' === $s['sale'] && ! empty( $s['original_price'] ) ) : ?>
					<div class="elementor-price-table__original-price elementor-typo-excluded">
						<?php
						$this->print_symbol( $symbol, 'before' );
						echo wp_kses_post( $s['original_price'] );
						$this->print_symbol( $symbol, 'after' );
						?>
					</div>
				<?php endif; ?>
				<?php $this->print_symbol( $symbol, 'before' ); ?>
				<?php if ( ! empty( $integer ) || 0 <= $integer ) : ?>
					<span class="elementor-price-table__integer-part">
						<?php echo $integer; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Widget text, printed as saved. ?>
					</span>
				<?php endif; ?>

				<?php if ( '' !== $fraction || $beside ) : ?>
					<div class="elementor-price-table__after-price">
						<span class="elementor-price-table__fractional-part">
							<?php echo $fraction; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Widget text, printed as saved. ?>
						</span>

						<?php
						if ( $beside ) {
							echo $period; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
						}
						?>
					</div>
				<?php endif; ?>

				<?php $this->print_symbol( $symbol, 'after' ); ?>

				<?php
				if ( $has_period && 'below' === $s['period_position'] ) {
					echo $period; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
				}
				?>
			</div>

			<?php $this->print_features( $s ); ?>

			<?php if ( ! empty( $s['button_text'] ) || ! empty( $s['footer_additional_info'] ) ) : ?>
				<div class="elementor-price-table__footer">
					<?php if ( ! empty( $s['button_text'] ) ) : ?>
						<a <?php $this->print_render_attribute_string( 'button_text' ); ?>>
							<?php echo wp_kses_post( $s['button_text'] ); ?>
						</a>
					<?php endif; ?>

					<?php if ( ! empty( $s['footer_additional_info'] ) ) : ?>
						<div <?php $this->print_render_attribute_string( 'footer_additional_info' ); ?>>
							<?php echo wp_kses_post( $s['footer_additional_info'] ); ?>
						</div>
					<?php endif; ?>
				</div>
			<?php endif; ?>
		</div>

		<?php
		$this->print_ribbon( $s );
	}
}
