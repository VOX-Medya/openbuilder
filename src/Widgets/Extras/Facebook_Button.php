<?php
/**
 * Facebook button widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Extras;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Facebook like or recommend button.
 */
class Facebook_Button extends Facebook_Base {

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'facebook-button';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Facebook Button', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_icon() {
		return 'eicon-facebook-like-box';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_keywords() {
		return array( 'facebook', 'social', 'embed', 'button', 'like', 'share', 'recommend', 'follow' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function render() {
		$s        = $this->get_settings();
		$by_url   = in_array( $s['type'], array( 'like', 'recommend' ), true );
		$is_valid = 'custom' !== $s['url_type'] || filter_var( $s['url'], FILTER_VALIDATE_URL );

		if ( $by_url && ! $is_valid ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				$this->print_invalid_url();
			}
			return;
		}

		$attributes = array(
			'data-layout'      => $s['layout'],
			'data-colorscheme' => $s['color_scheme'],
			'data-size'        => $s['size'],
			'data-show-faces'  => $s['show_faces'] ? 'true' : 'false',
		);

		if ( $by_url ) {
			$attributes['class']       = 'elementor-facebook-widget fb-like';
			$attributes['data-href']   = 'current_page' === $s['url_type'] ? self::current_url( $s ) : esc_url( $s['url'] );
			$attributes['data-share']  = $s['show_share'] ? 'true' : 'false';
			$attributes['data-action'] = $s['type'];
		}

		$this->add_render_attribute( 'embed_div', $attributes );
		?>
		<div <?php $this->print_render_attribute_string( 'embed_div' ); ?>></div>
		<?php
	}
}
