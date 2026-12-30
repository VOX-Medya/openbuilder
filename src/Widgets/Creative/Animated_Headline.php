<?php
/**
 * Animated Headline widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Creative;

use Elementor\Utils;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Headline with a highlighted (marker shape) or rotating part.
 */
class Animated_Headline extends Base {

	/**
	 * Rotation types animated letter by letter.
	 */
	const LETTER_TYPES = array( 'typing', 'swirl', 'blinds', 'wave' );

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'animated-headline';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Animated Headline', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_icon() {
		return 'eicon-animated-headline';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_keywords() {
		return array( 'headline', 'heading', 'animation', 'title', 'text', 'rotate', 'highlight' );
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
		return array( 'widget-animated-headline' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_script_depends(): array {
		return array( 'ob-animated-headline' );
	}

	/**
	 * Filters a rotating word and replaces spaces outside HTML tags.
	 *
	 * @param string $word Rotating word.
	 * @return string
	 */
	private static function format_rotating_word( $word ) {
		$word  = wp_kses_post( $word );
		$parts = preg_split( '/(<(?:[^<>"\']++|"[^"]*"|\'[^\']*\')*>)/', $word, -1, PREG_SPLIT_DELIM_CAPTURE );
		if ( false === $parts ) {
			return $word;
		}
		foreach ( $parts as $index => $part ) {
			if ( 0 === $index % 2 ) {
				$parts[ $index ] = str_replace( ' ', '&nbsp;', $part );
			}
		}
		return implode( '', $parts );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function render() {
		$s   = $this->get_settings_for_display();
		$tag = Utils::validate_html_tag( $s['tag'] );

		$this->add_render_attribute( 'headline', 'class', 'elementor-headline' );
		if ( 'rotate' === $s['headline_style'] ) {
			$this->add_render_attribute( 'headline', 'class', 'elementor-headline-animation-type-' . $s['animation_type'] );
			if ( in_array( $s['animation_type'], self::LETTER_TYPES, true ) ) {
				$this->add_render_attribute( 'headline', 'class', 'elementor-headline-letters' );
			}
		}

		$linked = ! empty( $s['link']['url'] );
		if ( $linked ) {
			$this->add_link_attributes( 'url', $s['link'] );
			?>
			<a <?php $this->print_render_attribute_string( 'url' ); ?>>

			<?php
		}
		?>
		<<?php Utils::print_validated_html_tag( $tag ); ?> <?php $this->print_render_attribute_string( 'headline' ); ?>>
		<?php if ( ! empty( $s['before_text'] ) ) : ?>
			<span class="elementor-headline-plain-text elementor-headline-text-wrapper"><?php echo wp_kses_post( $s['before_text'] ); ?></span>
		<?php endif; ?>
		<span class="elementor-headline-dynamic-wrapper elementor-headline-text-wrapper">
		<?php
		if ( 'rotate' === $s['headline_style'] && $s['rotating_text'] ) :
			foreach ( explode( "\n", $s['rotating_text'] ) as $i => $word ) :
				?>
			<span class="elementor-headline-dynamic-text<?php echo 0 === $i ? ' elementor-headline-text-active' : ''; ?>">
				<?php echo self::format_rotating_word( $word ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The formatter filters the word before replacing spaces in text. ?>
			</span>
				<?php
			endforeach;
		elseif ( 'highlight' === $s['headline_style'] && ! empty( $s['highlighted_text'] ) ) :
			?>
			<span class="elementor-headline-dynamic-text elementor-headline-text-active"><?php echo wp_kses_post( $s['highlighted_text'] ); ?></span>
		<?php endif; ?>
		</span>
		<?php if ( ! empty( $s['after_text'] ) ) : ?>
			<span class="elementor-headline-plain-text elementor-headline-text-wrapper"><?php echo wp_kses_post( $s['after_text'] ); ?></span>
		<?php endif; ?>
		</<?php Utils::print_validated_html_tag( $tag ); ?>>
		<?php
		if ( $linked ) {
			echo '</a>';
		}
	}
}
