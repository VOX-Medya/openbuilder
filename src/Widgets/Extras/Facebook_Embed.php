<?php
/**
 * Facebook embed widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Extras;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Embedded Facebook post, video or comment.
 */
class Facebook_Embed extends Facebook_Base {

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'facebook-embed';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Facebook Embed', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_icon() {
		return 'eicon-fb-embed';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_keywords() {
		return array( 'facebook', 'social', 'embed', 'video', 'post', 'comment' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function render() {
		$s    = $this->get_settings_for_display();
		$type = $s['type'];

		if ( empty( $type ) ) {
			echo esc_html__( 'Please set the embed type', 'openbuilder' );
			return;
		}

		$url_key = array(
			'comment' => 'comment_url',
			'post'    => 'post_url',
			'video'   => 'video_url',
		);
		if ( isset( $url_key[ $type ] ) && empty( $s[ $url_key[ $type ] ] ) ) {
			$this->print_invalid_url( false );
			return;
		}

		$attributes = array( 'style' => 'min-height: 1px' );
		$flag       = static function ( $value ) {
			return 'yes' === $value ? 'true' : 'false';
		};

		if ( 'comment' === $type ) {
			$attributes['class']               = 'elementor-facebook-widget fb-comment-embed';
			$attributes['data-href']           = esc_url( $s['comment_url'] );
			$attributes['data-include-parent'] = $flag( $s['include_parent'] );
		} elseif ( 'post' === $type ) {
			$attributes['class']          = 'elementor-facebook-widget fb-post';
			$attributes['data-href']      = esc_url( $s['post_url'] );
			$attributes['data-show-text'] = $flag( $s['show_text'] );
		} elseif ( 'video' === $type ) {
			$attributes['class']                = 'elementor-facebook-widget fb-video';
			$attributes['data-href']            = esc_url( $s['video_url'] );
			$attributes['data-show-text']       = $flag( $s['show_text'] );
			$attributes['data-allowfullscreen'] = $flag( $s['video_allowfullscreen'] );
			$attributes['data-autoplay']        = $flag( $s['video_autoplay'] );
			$attributes['data-show-captions']   = $flag( $s['video_show_captions'] );
		}

		$this->print_embed( $attributes );
	}
}
