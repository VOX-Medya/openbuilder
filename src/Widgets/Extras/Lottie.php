<?php
/**
 * Lottie animation widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Extras;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Plays a Lottie (Bodymovin JSON) animation with lottie-web.
 */
class Lottie extends Base {

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'lottie';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Lottie', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_icon() {
		return 'eicon-lottie';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_keywords() {
		return array( 'lottie', 'animation', 'json', 'bodymovin' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_script_depends() {
		return array( 'lottie', 'ob-lottie' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_style_depends(): array {
		return array( 'widget-lottie', 'e-lottie' );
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
	 * Only users who may publish pages can point the widget to another site.
	 *
	 * @return bool
	 */
	private static function can_use_external_source() {
		return current_user_can( 'publish_pages' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function filter_spec( array $spec ) {
		if ( self::can_use_external_source() ) {
			return $spec;
		}
		foreach ( $spec as $i => $entry ) {
			if ( 'control' !== $entry[0] ) {
				continue;
			}
			if ( 'source' === $entry[1] ) {
				unset( $spec[ $i ][2]['options']['external_url'] );
			} elseif ( 'source_external_url' === $entry[1] ) {
				$spec[ $i ][2]['type'] = 'hidden';
			}
		}
		return $spec;
	}

	/**
	 * Caption text for the chosen caption source.
	 *
	 * @param array $s Settings.
	 * @return string
	 */
	private function caption( array $s ) {
		$external = 'external_url' === $s['source'];

		if ( $external && '' !== $s['caption'] ) {
			return $s['caption'];
		}
		if ( 'custom' === $s['caption_source'] ) {
			return 'media_file' === $s['source'] ? $s['caption'] : '';
		}

		$id = isset( $s['source_json']['id'] ) ? (int) $s['source_json']['id'] : 0;
		if ( 'caption' === $s['caption_source'] ) {
			return $this->can_read( $id ) ? (string) wp_get_attachment_caption( $id ) : '';
		}
		if ( 'title' === $s['caption_source'] ) {
			return $this->can_read( $id ) ? get_the_title( $id ) : '';
		}
		return '';
	}

	/**
	 * Whether the visitor may see the attachment's caption or title.
	 *
	 * @param int $id Attachment ID.
	 * @return bool
	 */
	private function can_read( $id ) {
		return current_user_can( 'manage_options' ) || current_user_can( 'edit_post', $id ) || current_user_can( 'read_post', $id );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function render() {
		$s       = $this->get_settings_for_display();
		$caption = $this->caption( $s );
		$html    = '<div class="e-lottie__container"><div class="e-lottie__animation"></div>';
		if ( $caption ) {
			$html .= '<p class="e-lottie__caption"> ' . esc_html( $caption ) . '</p>';
		}
		$html .= '</div>';

		if ( 'custom' === $s['link_to'] && ! empty( $s['custom_link']['url'] ) ) {
			$this->add_link_attributes( 'url', $s['custom_link'] );
			$html = '<a class="e-lottie__container__link" ' . $this->get_render_attribute_string( 'url' ) . '>' . $html . '</a>';
		}

		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
	}
}
