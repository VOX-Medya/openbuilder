<?php
/**
 * Share Buttons widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Creative;

use Elementor\Icons_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Buttons that share the page on social networks (share counts are not used).
 */
class Share_Buttons extends Base {

	/**
	 * Networks the widget knows, with their display names.
	 */
	const NETWORKS = array(
		'facebook'      => 'Facebook',
		'twitter'       => 'Twitter',
		'linkedin'      => 'LinkedIn',
		'pinterest'     => 'Pinterest',
		'reddit'        => 'Reddit',
		'vk'            => 'VK',
		'odnoklassniki' => 'OK',
		'tumblr'        => 'Tumblr',
		'digg'          => 'Digg',
		'skype'         => 'Skype',
		'stumbleupon'   => 'StumbleUpon',
		'mix'           => 'Mix',
		'telegram'      => 'Telegram',
		'pocket'        => 'Pocket',
		'xing'          => 'XING',
		'whatsapp'      => 'WhatsApp',
		'email'         => 'Email',
		'print'         => 'Print',
		'x-twitter'     => 'X',
		'threads'       => 'Threads',
	);

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'share-buttons';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Share Buttons', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_icon() {
		return 'eicon-share';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_keywords() {
		return array( 'share', 'social', 'icon', 'button', 'network' );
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
		$styles = array( 'widget-share-buttons', 'e-apple-webkit' );
		if ( Icons_Manager::is_migration_allowed() ) {
			$styles[] = 'elementor-icons-fa-solid';
			$styles[] = 'elementor-icons-fa-brands';
		}
		return $styles;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_script_depends(): array {
		return array( 'ob-share-buttons' );
	}

	/**
	 * Icon of a network.
	 *
	 * @param string $network Network key.
	 * @return array Icon value and library.
	 */
	private static function icon( $network ) {
		if ( Icons_Manager::is_migration_allowed() ) {
			$special = array(
				'pocket' => array( 'fab fa-get-pocket', 'fa-brands' ),
				'email'  => array( 'fas fa-envelope', 'fa-solid' ),
				'print'  => array( 'fas fa-print', 'fa-solid' ),
			);
			if ( isset( $special[ $network ] ) ) {
				return array(
					'value'   => $special[ $network ][0],
					'library' => $special[ $network ][1],
				);
			}
			return array(
				'value'   => 'fab fa-' . $network,
				'library' => 'fa-brands',
			);
		}
		$legacy = array(
			'pocket' => 'fa fa-get-pocket',
			'email'  => 'fa fa-envelope',
		);
		return isset( $legacy[ $network ] ) ? array( 'value' => $legacy[ $network ] ) : array(
			'value'   => 'fa fa-' . $network,
			'library' => '',
		);
	}

	/**
	 * Prints a network icon.
	 *
	 * @param string $network Network key.
	 */
	private static function print_icon( $network ) {
		$icon = self::icon( $network );
		if ( \Elementor\Plugin::$instance->experiments->is_feature_active( 'e_font_icon_svg' ) ) {
			echo Icons_Manager::render_font_icon( $icon, array( 'aria-hidden' => 'true' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		} else {
			printf( '<i class="%s" aria-hidden="true"></i>', esc_attr( $icon['value'] ) );
		}
	}

	/**
	 * {@inheritdoc}
	 */
	protected function render() {
		$s = $this->get_settings_for_display();
		if ( empty( $s['share_buttons'] ) ) {
			return;
		}

		$this->add_render_attribute( 'wrapper', 'class', 'elementor-grid' );
		$this->add_render_attribute( 'item_wrapper', 'class', 'elementor-grid-item' );
		if ( count( $s['share_buttons'] ) > 1 ) {
			$this->add_render_attribute( 'wrapper', 'role', 'list' );
			$this->add_render_attribute( 'item_wrapper', 'role', 'listitem' );
		}

		$with_icon  = in_array( $s['view'], array( 'icon', 'icon-text' ), true );
		$with_title = 'text' === $s['view'] || 'yes' === $s['show_label'];
		?>
		<div <?php $this->print_render_attribute_string( 'wrapper' ); ?>>
			<?php
			foreach ( $s['share_buttons'] as $index => $button ) {
				$network = $button['button'];
				if ( ! isset( self::NETWORKS[ $network ] ) ) {
					continue; // Network no longer offered.
				}
				$this->add_render_attribute(
					'item_link_' . $index,
					array(
						'class'      => array( 'elementor-share-btn', 'elementor-share-btn_' . $network ),
						'role'       => 'button',
						'tabindex'   => '0',
						/* translators: %s: network key. */
						'aria-label' => sprintf( esc_attr( self::text( 'Share on %s' ) ), esc_attr( $network ) ),
					)
				);
				?>
					<div <?php $this->print_render_attribute_string( 'item_wrapper' ); ?>>
						<div <?php $this->print_render_attribute_string( 'item_link_' . $index ); ?>>
							<?php if ( $with_icon ) : ?>
								<span class="elementor-share-btn__icon">
								<?php self::print_icon( $network ); ?>
							</span>
							<?php endif; ?>
							<?php if ( $with_title ) : ?>
								<div class="elementor-share-btn__text">
										<span class="elementor-share-btn__title">
										<?php echo $button['text'] ? $button['text'] : esc_html( self::NETWORKS[ $network ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Widget text, printed as saved. ?>
									</span>
								</div>
							<?php endif; ?>
						</div>
					</div>
				<?php
			}
			?>
		</div>
		<?php
	}
}
