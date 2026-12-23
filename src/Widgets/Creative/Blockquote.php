<?php
/**
 * Blockquote widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Creative;

use Elementor\Icons_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A quotation with author and an optional share-on-X button.
 */
class Blockquote extends Base {

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'blockquote';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Blockquote', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_icon() {
		return 'eicon-blockquote';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_keywords() {
		return array( 'blockquote', 'quote', 'citation', 'testimonial', 'tweet' );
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
		$styles = array( 'widget-blockquote' );
		if ( Icons_Manager::is_migration_allowed() ) {
			$styles[] = 'elementor-icons-fa-brands';
		}
		return $styles;
	}

	/**
	 * Share link for the quote.
	 *
	 * @param array $s Settings.
	 * @return string
	 */
	private function share_link( array $s ) {
		$text = rawurlencode( $s['blockquote_content'] );
		if ( ! empty( $s['author_name'] ) ) {
			$text .= ' — ' . $s['author_name'];
		}
		$link = add_query_arg( 'text', $text, 'https://twitter.com/intent/tweet' );

		if ( 'current_page' === $s['url_type'] ) {
			$link = add_query_arg( 'url', rawurlencode( home_url() . add_query_arg( false, false ) ), $link );
		} elseif ( 'custom' === $s['url_type'] ) {
			$link = add_query_arg( 'url', rawurlencode( $s['url'] ), $link );
		}

		if ( ! empty( $s['user_name'] ) ) {
			$link = add_query_arg( 'via', rawurlencode( ltrim( $s['user_name'], '@' ) ), $link );
		}
		return $link;
	}

	/**
	 * {@inheritdoc}
	 */
	protected function render() {
		$s      = $this->get_settings_for_display();
		$button = 'yes' === $s['tweet_button'];

		if ( empty( $s['blockquote_content'] ) && empty( $s['author_name'] ) && ! $button ) {
			return;
		}

		$view = $s['tweet_button_view'];

		$this->add_render_attribute( 'blockquote_content', 'class', 'elementor-blockquote__content' );
		$this->add_render_attribute( 'author_name', 'class', 'elementor-blockquote__author' );
		$this->add_render_attribute( 'tweet_button_label', 'class', 'elementor-blockquote__tweet-label' );
		$this->add_inline_editing_attributes( 'blockquote_content' );
		$this->add_inline_editing_attributes( 'author_name', 'none' );
		$this->add_inline_editing_attributes( 'tweet_button_label', 'none' );

		?>
		<blockquote class="elementor-blockquote">
			<p <?php $this->print_render_attribute_string( 'blockquote_content' ); ?>>
				<?php echo wp_kses_post( $s['blockquote_content'] ); ?>
			</p>
			<?php if ( ! empty( $s['author_name'] ) || $button ) : ?>
				<div class="e-q-footer">
					<?php if ( ! empty( $s['author_name'] ) ) : ?>
						<cite <?php $this->print_render_attribute_string( 'author_name' ); ?>><?php echo wp_kses_post( $s['author_name'] ); ?></cite>
					<?php endif; ?>
					<?php if ( $button ) : ?>
						<a href="<?php echo esc_attr( $this->share_link( $s ) ); ?>" class="elementor-blockquote__tweet-button" target="_blank">
							<?php
							if ( 'text' !== $view ) {
								$this->print_tweet_icon();
								if ( 'icon-text' !== $view ) {
									echo "\n" . '<span class="elementor-screen-only">' . esc_html( __( 'Tweet', 'openbuilder' ) ) . '</span>';
								}
							}
							if ( 'icon-text' === $view || 'text' === $view ) {
								?>
								<span <?php $this->print_render_attribute_string( 'tweet_button_label' ); ?>><?php echo wp_kses_post( $s['tweet_button_label'] ); ?></span>
								<?php
							}
							?>
						</a>
					<?php endif; ?>
				</div>
			<?php endif; ?>
		</blockquote>
		<?php
	}

	/**
	 * Prints the X (Twitter) icon.
	 */
	private function print_tweet_icon() {
		$printed = Icons_Manager::is_migration_allowed() && Icons_Manager::render_icon(
			array(
				'value'   => 'fab fa-twitter',
				'library' => 'fa-brands',
			),
			array( 'aria-hidden' => 'true' )
		);
		if ( ! $printed ) {
			echo '<i class="fa fa-twitter" aria-hidden="true"></i>';
		}
	}
}
