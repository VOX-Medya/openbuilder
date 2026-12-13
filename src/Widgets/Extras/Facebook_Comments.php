<?php
/**
 * Facebook comments widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Extras;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Facebook comments box.
 */
class Facebook_Comments extends Facebook_Base {

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'facebook-comments';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Facebook Comments', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_icon() {
		return 'eicon-facebook-comments';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_keywords() {
		return array( 'facebook', 'comments', 'embed' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function render() {
		$s = $this->get_settings_for_display();

		if ( 'current_page' === $s['url_type'] ) {
			$url = self::current_url( $s );
		} elseif ( filter_var( $s['url'], FILTER_VALIDATE_URL ) ) {
			$url = esc_url( $s['url'] );
		} else {
			$this->print_invalid_url();
			return;
		}

		$this->add_render_attribute(
			'embed_div',
			array(
				'class'         => 'elementor-facebook-widget fb-comments',
				'data-href'     => $url,
				'data-width'    => '100%',
				'data-numposts' => $s['comments_number'],
				'data-order-by' => $s['order_by'],
				'style'         => 'min-height: 1px',
			)
		);
		?>
		<div <?php $this->print_render_attribute_string( 'embed_div' ); ?>></div>
		<?php
	}
}
