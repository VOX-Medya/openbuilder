<?php
/**
 * Code highlight widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Extras;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Source code with Prism syntax highlighting.
 */
class Code_Highlight extends Base {

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'code-highlight';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Code Highlight', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_icon() {
		return 'eicon-code-highlight';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_keywords() {
		return array( 'code', 'highlight', 'syntax', 'highlighter', 'javascript', 'css', 'php', 'html', 'java', 'js' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_style_depends() {
		return array( 'widget-code-highlight' );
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
	 * Prism core and the plugins the widget's options need (all of them in
	 * the editor preview).
	 *
	 * {@inheritdoc}
	 */
	public function get_script_depends() {
		$scripts = array(
			'prismjs_core'              => true,
			'prismjs_loader'            => true,
			'prismjs_normalize'         => true,
			'ob-code-highlight'         => true,
			'prismjs_line_numbers'      => true,
			'prismjs_line_highlight'    => true,
			'prismjs_copy_to_clipboard' => true,
		);

		if ( ! \Elementor\Plugin::$instance->preview->is_preview_mode() ) {
			$s = $this->get_settings_for_display();
			if ( ! $s['line_numbers'] ) {
				unset( $scripts['prismjs_line_numbers'] );
			}
			if ( ! $s['highlight_lines'] ) {
				unset( $scripts['prismjs_line_highlight'] );
			}
			if ( ! $s['copy_to_clipboard'] ) {
				unset( $scripts['prismjs_copy_to_clipboard'] );
			}
		}

		return array_keys( $scripts );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function render() {
		$s = $this->get_settings_for_display();

		if ( empty( $s['code'] ) ) {
			return;
		}

		$language = esc_attr( $s['language'] );
		?>
		<div class="<?php echo 'prismjs-' . esc_attr( $s['theme'] ); ?> <?php echo esc_attr( $s['copy_to_clipboard'] ); ?> <?php echo esc_attr( $s['word_wrap'] ); ?>">
			<pre data-line="<?php echo esc_attr( $s['highlight_lines'] ); ?>" class="highlight-height language-<?php echo $language; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above. ?> <?php echo esc_attr( $s['line_numbers'] ); ?>">
				<code readonly="true" class="language-<?php echo $language; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above. ?>">
					<xmp><?php $this->print_unescaped_setting( 'code' ); ?></xmp>
				</code>
			</pre>
		</div>
		<?php
	}
}
