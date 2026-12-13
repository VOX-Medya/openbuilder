<?php
/**
 * ACF tag: Text.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Tags\Acf;

use Elementor\Controls_Manager;
use Elementor\Modules\DynamicTags\Module as TagsModule;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Text-like ACF field.
 */
class Text extends \Elementor\Core\DynamicTags\Tag {

	use \OpenBuilder\DynamicTags\Advanced_Output;

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'acf-text';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'ACF', 'openbuilder' ) . ' ' . __( 'Field', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_group() {
		return Integration::GROUP;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_categories() {
		return array( TagsModule::TEXT_CATEGORY, TagsModule::POST_META_CATEGORY );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_panel_template_setting_key() {
		return 'key';
	}

	/**
	 * ACF field types this tag reads.
	 *
	 * @return string[]
	 */
	public function get_supported_fields() {
		return array( 'text', 'textarea', 'number', 'email', 'password', 'wysiwyg', 'select', 'checkbox', 'radio', 'true_false', 'oembed', 'google_map', 'date_picker', 'time_picker', 'date_time_picker', 'color_picker', 'range', 'button_group', 'link', 'user', 'icon_picker' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function register_controls() {
		Integration::add_key_control( $this );
	}

	/**
	 * Raw meta of the queried post or term.
	 *
	 * @param string $meta_key Meta key.
	 * @return mixed
	 */
	private function raw_meta( $meta_key ) {
		$parts  = explode( ':', (string) $this->get_settings( 'key' ) );
		$parent = acf_get_field( 'options' === $parts[0] ? ( $parts[1] ?? '' ) : $parts[0] );
		if ( 'options' === $parts[0] || get_queried_object() instanceof \WP_User || ( $parent && 'group' === $parent['type'] ) ) {
			return Integration::raw_value( $this->get_settings( 'key' ) );
		}
		if ( is_singular() ) {
			return get_post_meta( get_the_ID(), $meta_key, true );
		}
		if ( is_tax() || is_category() || is_tag() ) {
			return get_term_meta( get_queried_object_id(), $meta_key, true );
		}
		return '';
	}

	/**
	 * Labels for chosen values.
	 *
	 * @param array $field  Field.
	 * @param array $values Values.
	 * @return string
	 */
	private function labels( array $field, array $values ) {
		foreach ( $values as $i => $item ) {
			if ( is_array( $item ) ) {
				$values[ $i ] = is_scalar( $item['label'] ?? null ) ? $item['label'] : '';
			} elseif ( is_scalar( $item ) && isset( $field['choices'][ $item ] ) ) {
				$values[ $i ] = $field['choices'][ $item ];
			} elseif ( ! is_scalar( $item ) ) {
				$values[ $i ] = '';
			}
		}
		return implode( ', ', $values );
	}

	/**
	 * {@inheritdoc}
	 */
	public function render() {
		list( $field, $meta_key ) = Integration::field( $this->get_settings( 'key' ) ) + array( false, '' );

		if ( $field && ! empty( $field['type'] ) ) {
			$value = $field['value'];
			switch ( $field['type'] ) {
				case 'range':
					$value = is_scalar( $value ) ? (string) $value : '';
					break;
				case 'button_group':
					$value = is_array( $value ) ? ( $value['label'] ?? '' ) : $value;
					break;
				case 'link':
					$value = is_array( $value ) ? ( ! empty( $value['title'] ) ? $value['title'] : ( $value['url'] ?? '' ) ) : $value;
					break;
				case 'user':
					$value = implode(
						', ',
						array_map(
							static function ( $user ) {
								return $user->display_name;
							},
							Integration::users( $value )
						)
					);
					break;
				case 'icon_picker':
					$raw   = Integration::raw_value( $this->get_settings( 'key' ) );
					$value = is_array( $raw ) ? ( $raw['value'] ?? '' ) : $raw;
					$value = is_scalar( $value ) ? (string) $value : '';
					break;
				case 'radio':
					if ( is_array( $value ) ) {
						$value = $value['label'] ?? '';
					} elseif ( is_scalar( $value ) && isset( $field['choices'][ $value ] ) ) {
						$value = $field['choices'][ $value ];
					}
					break;
				case 'select':
				case 'checkbox':
					$value = is_array( $value ) && array_key_exists( 'label', $value ) ? $value['label'] : $this->labels( $field, (array) $value );
					break;
				case 'oembed':
					$value = $this->raw_meta( $meta_key );
					break;
				case 'google_map':
					$meta  = $this->raw_meta( $meta_key );
					$value = isset( $meta['address'] ) ? $meta['address'] : '';
					break;
				case 'true_false':
					$value = (string) $value;
					break;
			}
		} else {
			$value = get_field( $meta_key );
		}

		if ( is_string( $value ) ) {
			echo wp_kses_post( $value );
		}
	}
}
