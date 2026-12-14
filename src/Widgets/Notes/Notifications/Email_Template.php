<?php
/**
 * HTML of a Notes notification e-mail.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Notes\Notifications;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Builds the e-mail body. Every value is escaped here; the heading format is a translated
 * string whose placeholders receive already escaped, emphasised values.
 */
class Email_Template {

	/**
	 * Longest note text shown in an e-mail, in characters.
	 */
	const MAX_EXCERPT = 600;

	/**
	 * Renders the e-mail.
	 *
	 * @param array $args Keys: actor, heading (a format with %1$s actor, %2$s page, %3$s site),
	 *                    page, site_name, note_content, note_url.
	 * @return string
	 */
	public static function render( array $args ) {
		$direction = is_rtl() ? 'rtl' : 'ltr';

		$heading = sprintf(
			$args['heading'],
			'<strong>' . esc_html( $args['actor'] ) . '</strong><br/>',
			'"<strong>' . esc_html( $args['page'] ) . '</strong>"<br/>',
			esc_html( $args['site_name'] )
		);

		$content = html_entity_decode( (string) $args['note_content'], ENT_QUOTES, 'UTF-8' );
		if ( function_exists( 'mb_strimwidth' ) ) {
			$content = mb_strimwidth( $content, 0, self::MAX_EXCERPT, '...', 'UTF-8' );
		}

		$profile = sprintf(
			/* translators: 1: Link opening tag, 2: Link closing tag. */
			esc_html__( 'Contact the site admin or turn off notifications for Notes in your %1$suser profile%2$s.', 'openbuilder' ),
			'<a href="' . esc_url( admin_url( 'profile.php' ) ) . '" rel="noopener noreferrer" style="text-decoration: underline; color: #000;">',
			'</a>'
		);

		$html  = '<div style="background-color: #E5E5E5; text-align: center; padding: 60px 0; direction: ' . esc_attr( $direction ) . '; font-family: Arial, Helvetica, sans-serif;">';
		$html .= '<div style="box-sizing: border-box; width: 90%; max-width: 640px; padding: 60px; margin: auto; background-color: #FFF;">';
		$html .= '<h1 style="padding: 0; margin: 0 0 40px 0; font-weight: normal; font-size: 25px; line-height: 1.35;">' . $heading . '</h1>';
		$html .= '<p style="padding: 0; margin: 0 0 60px 0; font-size: 20px; line-height: 1.35;">&quot;' . nl2br( esc_html( $content ) ) . '&quot;</p>';
		$html .= '<a href="' . esc_url( $args['note_url'] ) . '" target="_blank" rel="noopener noreferrer" style="display: inline-block; font-weight: bold; font-size: 18px; line-height: 1.35; border-radius: 3px; text-decoration: none; padding: 12px 20px; color: #FFF; background-color: #2271B1;">' . esc_html__( 'Take me there', 'openbuilder' ) . '</a>';
		$html .= '</div>';
		$html .= '<div style="box-sizing: border-box; width: 90%; max-width: 640px; padding: 40px 60px; margin: 1px auto 0 auto; background-color: #FFF;">';
		$html .= '<p style="font-size: 12px; padding: 0; margin: 0; line-height: 1.5;">' . esc_html__( 'Don\'t want to receive these notifications?', 'openbuilder' ) . '<br />' . $profile . '</p>';
		$html .= '</div></div>';

		return wp_kses(
			$html,
			array(
				'div'    => array( 'style' => true ),
				'h1'     => array( 'style' => true ),
				'p'      => array( 'style' => true ),
				'a'      => array(
					'href'   => true,
					'target' => true,
					'rel'    => true,
					'style'  => true,
				),
				'strong' => array(),
				'br'     => array(),
			)
		);
	}
}
