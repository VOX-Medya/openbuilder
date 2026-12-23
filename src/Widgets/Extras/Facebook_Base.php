<?php
/**
 * Shared base of the Facebook widgets.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Extras;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Facebook social plugins: the markup is a placeholder that Facebook's SDK
 * (loaded from Facebook at runtime) turns into the embed.
 */
abstract class Facebook_Base extends Base {

	/**
	 * Option that keeps the site's Facebook App ID.
	 */
	const APP_ID_OPTION = 'elementor_pro_facebook_app_id';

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
		return array( 'widget-social' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_script_depends() {
		return array( 'ob-facebook' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_group_name() {
		return 'social';
	}

	/**
	 * {@inheritdoc}
	 */
	public function render_plain_content() {}

	/**
	 * Address of the current post: plain (`?p=ID`, survives permalink
	 * changes) unless the pretty format was chosen.
	 *
	 * @param array $s Settings.
	 * @return string
	 */
	protected static function current_url( array $s ) {
		$post_id = get_the_ID();
		if ( isset( $s['url_format'] ) && 'pretty' === $s['url_format'] ) {
			return get_permalink( $post_id );
		}
		return add_query_arg( 'p', $post_id, home_url() );
	}

	/**
	 * Prints the embed placeholder.
	 *
	 * @param array $attributes Attributes.
	 */
	protected function print_embed( array $attributes ) {
		$this->add_render_attribute( 'embed_div', $attributes );
		echo '<div ' . $this->get_render_attribute_string( 'embed_div' ) . '></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Attributes are escaped.
	}

	/**
	 * Prints the invalid URL notice (with the widget title in front when
	 * `$with_title` is true).
	 *
	 * @param bool $with_title Whether to prefix the widget title.
	 */
	protected function print_invalid_url( $with_title = true ) {
		echo ( $with_title ? esc_html( $this->get_title() ) . ': ' : '' ) . esc_html__( 'Please enter a valid URL', 'openbuilder' );
	}
}
