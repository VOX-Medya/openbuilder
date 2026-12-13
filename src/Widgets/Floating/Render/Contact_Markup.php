<?php
/**
 * Markup helpers shared by the contact button renderers.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Floating\Render;

use Elementor\Core\Base\Providers\Social_Network_Provider as Networks;
use Elementor\Icons_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class names, link attributes and platform icons used by the variants.
 * Used inside Elementor's contact button renderers ($this->widget and
 * $this->settings come from there).
 */
trait Contact_Markup {

	/**
	 * Setting value or `$default` when missing.
	 *
	 * @param string $key     Setting key.
	 * @param mixed  $default Default.
	 * @return mixed
	 */
	protected function setting( $key, $default = '' ) {
		return isset( $this->settings[ $key ] ) ? $this->settings[ $key ] : $default;
	}

	/**
	 * Class list of the layout wrapper. `$parts` lists, in output order:
	 * platform, corners, h, v, animations, mobile, custom.
	 *
	 * @param string[] $parts Parts to add when set.
	 * @return string
	 */
	protected function layout_classes( array $parts ) {
		$classes  = 'e-contact-buttons e-' . $this->widget->get_name();
		$platform = $this->setting( 'chat_button_platform' );

		foreach ( $parts as $part ) {
			switch ( $part ) {
				case 'platform':
					if ( ! empty( $platform ) ) {
						$classes .= ' has-platform-' . Networks::get_name_mapping( $platform );
					}
					break;
				case 'corners':
					if ( ! empty( $this->settings['style_chat_box_corners'] ) ) {
						$classes .= ' has-corners-' . $this->settings['style_chat_box_corners'];
					}
					break;
				case 'h':
					if ( ! empty( $this->settings['advanced_horizontal_position'] ) ) {
						$classes .= ' has-h-alignment-' . $this->settings['advanced_horizontal_position'];
					}
					break;
				case 'v':
					if ( ! empty( $this->settings['advanced_vertical_position'] ) ) {
						$classes .= ' has-v-alignment-' . $this->settings['advanced_vertical_position'];
					}
					break;
				case 'animations':
					if ( ! empty( $this->settings['style_chat_box_exit_animation'] ) || ! empty( $this->settings['style_chat_box_entrance_animation'] ) ) {
						$classes .= ' has-animations';
					}
					break;
				case 'mobile':
					if ( ! empty( $this->settings['advanced_mobile_full_width'] ) ) {
						$classes .= ' has-mobile-full-width';
					}
					break;
				case 'custom':
					if ( $this->setting( 'advanced_custom_css_classes' ) ) {
						$classes .= ' ' . $this->settings['advanced_custom_css_classes'];
					}
					break;
			}
		}

		return $classes;
	}

	/**
	 * Class list of a floating button: base, size, hover animation and the
	 * entrance animation flags.
	 *
	 * @param string $base     Base classes.
	 * @param bool   $entrance Whether to add entrance animation flags.
	 * @return string
	 */
	protected function button_classes( $base, $entrance = true ) {
		$classes = $base;

		if ( ! empty( $this->settings['style_chat_button_size'] ) ) {
			$classes .= ' has-size-' . $this->settings['style_chat_button_size'];
		}
		if ( ! empty( $this->settings['style_button_color_hover_animation'] ) ) {
			$classes .= ' elementor-animation-' . $this->settings['style_button_color_hover_animation'];
		}
		if ( $entrance ) {
			$animation = $this->settings['style_chat_button_animation'];
			if ( ! empty( $animation ) && 'none' !== $animation ) {
				$classes .= ' has-entrance-animation';
			}
			if ( ! empty( $this->settings['style_chat_button_animation_delay'] ) ) {
				$classes .= ' has-entrance-animation-delay';
			}
			if ( ! empty( $this->settings['style_chat_button_animation_duration'] ) ) {
				$classes .= ' has-entrance-animation-duration-' . $this->settings['style_chat_button_animation_duration'];
			}
		}

		return $classes;
	}

	/**
	 * Link data of a contact repeater row. Variants that never offered a
	 * plain link leave the URL out (such a row then links to "#").
	 *
	 * @param array $row      Repeater row.
	 * @param bool  $with_url Whether to include the URL.
	 * @return array
	 */
	protected function row_link( array $row, $with_url = true ) {
		$link = array(
			'platform'     => $row['contact_icon_platform'],
			'number'       => isset( $row['contact_icon_number'] ) ? $row['contact_icon_number'] : '',
			'username'     => isset( $row['contact_icon_username'] ) ? $row['contact_icon_username'] : '',
			'email_data'   => array(
				'contact_icon_mail'         => isset( $row['contact_icon_mail'] ) ? $row['contact_icon_mail'] : '',
				'contact_icon_mail_subject' => isset( $row['contact_icon_mail_subject'] ) ? $row['contact_icon_mail_subject'] : '',
				'contact_icon_mail_body'    => isset( $row['contact_icon_mail_body'] ) ? $row['contact_icon_mail_body'] : '',
			),
			'viber_action' => isset( $row['contact_icon_viber_action'] ) ? $row['contact_icon_viber_action'] : '',
			'url'          => isset( $row['contact_icon_url'] ) ? $row['contact_icon_url'] : '',
			'location'     => isset( $row['contact_icon_waze'] ) ? $row['contact_icon_waze'] : '',
		);
		if ( ! $with_url ) {
			$link['url'] = array( 'url' => '' );
		}
		return $link;
	}

	/**
	 * Link data of the main (chat) button.
	 *
	 * @param bool $with_url Whether to include the URL.
	 * @return array
	 */
	protected function chat_link( $with_url = true ) {
		$link = array(
			'platform'     => $this->setting( 'chat_button_platform' ),
			'number'       => $this->setting( 'chat_button_number' ),
			'username'     => $this->setting( 'chat_button_username' ),
			'email_data'   => array(
				'chat_button_mail'         => $this->setting( 'chat_button_mail' ),
				'chat_button_mail_subject' => $this->setting( 'chat_button_mail_subject' ),
				'chat_button_mail_body'    => $this->setting( 'chat_button_mail_body' ),
			),
			'viber_action' => $this->setting( 'chat_button_viber_action' ),
			'location'     => $this->setting( 'chat_button_waze' ),
			'url'          => $this->setting( 'chat_button_url' ),
		);
		if ( ! $with_url ) {
			$link['url'] = array( 'url' => '' );
		}
		return $link;
	}

	/**
	 * Adds the link attributes of a contact link.
	 *
	 * Website and Waze links use the URL control's attributes; the others get
	 * a formatted href that opens in a new tab. `$label_first` puts the
	 * platform name as aria-label in front; otherwise `$label` (if any) goes
	 * last.
	 *
	 * @param string      $key         Render attribute key.
	 * @param array       $link        Link data.
	 * @param string      $prefix      Setting prefix (contact_icon or chat_button).
	 * @param string      $classes     Class list.
	 * @param bool        $label_first Whether the aria-label comes first.
	 * @param string|null $label       Aria label for the last position.
	 */
	protected function link_attributes( $key, array $link, $prefix, $classes, $label_first, $label = null ) {
		if ( $this->is_url_link( $link['platform'] ) ) {
			$this->render_link_attributes( $link, $key );
			$attributes = array( 'class' => $classes );
		} else {
			$attributes = array();
			if ( $label_first ) {
				$attributes['aria-label'] = esc_attr( $link['platform'] );
			}
			$attributes += array(
				'class'  => $classes,
				'href'   => $this->get_formatted_link( $link, $prefix ),
				'rel'    => 'noopener noreferrer',
				'target' => '_blank',
			);
		}
		if ( ! $label_first && null !== $label ) {
			$attributes['aria-label'] = $label;
		}
		$this->widget->add_render_attribute( $key, $attributes );
	}

	/**
	 * Prints the platform's brand or solid icon.
	 *
	 * @param string $platform Platform.
	 */
	protected function platform_icon( $platform ) {
		$value = Networks::get_icon_mapping( $platform );
		$parts = explode( ' ', $value );
		Icons_Manager::render_icon(
			array(
				'library' => 'fab' === $parts[0] ? 'fa-brands' : 'fa-solid',
				'value'   => $value,
			),
			array( 'aria-hidden' => 'true' )
		);
	}

	/**
	 * Prints the custom icon of the main button.
	 */
	protected function custom_icon() {
		Icons_Manager::render_icon( $this->setting( 'chat_button_icon' ) );
	}

	/**
	 * Text from the original add-on's translations (aria labels).
	 *
	 * @param string $text   Text with a %1$s placeholder.
	 * @param string ...$args Values.
	 * @return string
	 */
	protected static function label( $text, ...$args ) {
		if ( 0 !== strpos( get_locale(), 'en_' ) ) {
			$text = translate( $text, 'elementor-pro' ); // phpcs:ignore WordPress.WP.I18n
		}
		return esc_attr( vsprintf( $text, $args ) );
	}
}
