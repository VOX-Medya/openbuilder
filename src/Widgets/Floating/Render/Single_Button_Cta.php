<?php
/**
 * Link in bio renderer with one call to action button.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Floating\Render;

use Elementor\Modules\LinkInBio\Classes\Render\Core_Render;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The single button's settings are rendered as a one-item link list.
 */
class Single_Button_Cta extends Core_Render {

	/**
	 * {@inheritdoc}
	 */
	public function render_ctas(): void {
		$keys = array( 'type', 'url', 'mail', 'mail_subject', 'mail_body', 'number', 'location', 'username', 'file' );
		$cta  = array( 'cta_link_text' => isset( $this->settings['cta_section_button_text'] ) ? $this->settings['cta_section_button_text'] : '' );
		foreach ( $keys as $key ) {
			$cta[ 'cta_link_' . $key ] = isset( $this->settings[ 'cta_link_' . $key ] ) ? $this->settings[ 'cta_link_' . $key ] : null;
		}
		$this->settings['cta_link'] = array( $cta );
		parent::render_ctas();
	}
}
