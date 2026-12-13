<?php
/**
 * Facebook page widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Extras;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Facebook page plugin (timeline, events, messages).
 */
class Facebook_Page extends Facebook_Base {

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'facebook-page';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Facebook Page', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_icon() {
		return 'eicon-fb-feed';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_keywords() {
		return array( 'facebook', 'social', 'embed', 'page' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function render() {
		$s = $this->get_settings_for_display();

		if ( empty( $s['url'] ) ) {
			$this->print_invalid_url();
			return;
		}

		$height = $s['height']['size'] . $s['height']['unit'];

		$this->print_embed(
			array(
				'class'              => 'elementor-facebook-widget fb-page',
				'data-href'          => $s['url'],
				'data-tabs'          => implode( ',', (array) $s['tabs'] ),
				'data-height'        => $height,
				'data-width'         => '500px',
				'data-small-header'  => $s['small_header'] ? 'true' : 'false',
				'data-hide-cover'    => $s['show_cover'] ? 'false' : 'true',
				'data-show-facepile' => $s['show_facepile'] ? 'true' : 'false',
				'data-hide-cta'      => $s['show_cta'] ? 'false' : 'true',
				'style'              => 'min-height: 1px;height:' . $height,
			)
		);
	}
}
