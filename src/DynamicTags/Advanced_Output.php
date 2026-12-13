<?php
/**
 * Shared, opt-in formatting for text dynamic tags.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\DynamicTags;

use Elementor\Controls_Manager;

/**
 * Formats the rendered value before Elementor's Advanced wrappers and fallback.
 */
trait Advanced_Output {

	/**
	 * Adds only namespaced settings; saved Pro settings remain untouched.
	 */
	public function add_advanced_output_controls() {
		$this->add_control(
			'ob_fallback_meta',
			array(
				'label'     => __( 'Fallback custom field', 'openbuilder' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => '',
				'separator' => 'before',
			)
		);
		$this->add_control(
			'ob_strip_html',
			array(
				'label'   => __( 'Strip HTML', 'openbuilder' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => '',
			)
		);
		$this->add_control(
			'ob_case',
			array(
				'label'   => __( 'Letter case', 'openbuilder' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'none',
				'options' => array(
					'none'     => __( 'None', 'openbuilder' ),
					'upper'    => __( 'Uppercase', 'openbuilder' ),
					'lower'    => __( 'Lowercase', 'openbuilder' ),
					'title'    => __( 'Title case', 'openbuilder' ),
					'sentence' => __( 'Sentence case', 'openbuilder' ),
				),
			)
		);
		$this->add_control(
			'ob_find',
			array(
				'label'   => __( 'Find', 'openbuilder' ),
				'type'    => Controls_Manager::TEXT,
				'default' => '',
			)
		);
		$this->add_control(
			'ob_replace',
			array(
				'label'     => __( 'Replace with', 'openbuilder' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => '',
				'condition' => array( 'ob_find!' => '' ),
			)
		);
		$this->add_control(
			'ob_truncate',
			array(
				'label'   => __( 'Truncate length', 'openbuilder' ),
				'type'    => Controls_Manager::NUMBER,
				'default' => '',
				'min'     => 0,
				'step'    => 1,
			)
		);
		$truncate_condition = array(
			'terms' => array(
				array(
					'name'     => 'ob_truncate',
					'operator' => '>',
					'value'    => 0,
				),
			),
		);
		$this->add_control(
			'ob_truncate_unit',
			array(
				'label'      => __( 'Truncate by', 'openbuilder' ),
				'type'       => Controls_Manager::SELECT,
				'default'    => 'characters',
				'options'    => array(
					'characters' => __( 'Characters', 'openbuilder' ),
					'words'      => __( 'Words', 'openbuilder' ),
				),
				'conditions' => $truncate_condition,
			)
		);
		$this->add_control(
			'ob_truncate_more',
			array(
				'label'      => __( 'Truncation suffix', 'openbuilder' ),
				'type'       => Controls_Manager::TEXT,
				'default'    => '…',
				'conditions' => $truncate_condition,
			)
		);
		$this->add_control(
			'ob_date_format',
			array(
				'label'   => __( 'Date format', 'openbuilder' ),
				'type'    => Controls_Manager::TEXT,
				'default' => '',
			)
		);
		$this->add_control(
			'ob_number_decimals',
			array(
				'label'   => __( 'Number decimal places', 'openbuilder' ),
				'type'    => Controls_Manager::NUMBER,
				'default' => '',
				'min'     => 0,
				'max'     => 100,
				'step'    => 1,
			)
		);
		$this->add_control(
			'ob_number_thousands',
			array(
				'label'     => __( 'Thousands separator', 'openbuilder' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => ',',
				'condition' => array( 'ob_number_decimals!' => '' ),
			)
		);
		$this->add_control(
			'ob_number_point',
			array(
				'label'     => __( 'Decimal separator', 'openbuilder' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => '.',
				'condition' => array( 'ob_number_decimals!' => '' ),
			)
		);
		$this->add_control(
			'ob_empty_hide',
			array(
				'label'   => __( 'Hide when empty', 'openbuilder' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => '',
			)
		);
	}

	/**
	 * Renders this tag's own implementation, then applies Advanced settings.
	 *
	 * @param array $options Rendering options, as in Elementor's Tag API.
	 * @return string
	 */
	public function get_content( array $options = array() ) {
		$settings = $this->get_settings();
		$enabled  = false;
		foreach ( array( 'ob_fallback_meta', 'ob_strip_html', 'ob_find', 'ob_date_format', 'ob_empty_hide' ) as $key ) {
			if ( '' !== (string) ( $settings[ $key ] ?? '' ) ) {
				$enabled = true;
			}
		}
		$enabled = $enabled || ! in_array( $settings['ob_case'] ?? 'none', array( '', 'none' ), true )
			|| (int) ( $settings['ob_truncate'] ?? 0 ) > 0
			|| '' !== (string) ( $settings['ob_number_decimals'] ?? '' );
		if ( ! $enabled ) {
			return parent::get_content( $options );
		}
		ob_start();
		try {
			$this->render();
			$value = ob_get_contents();
		} finally {
			ob_end_clean();
		}

		$value = self::transform_output( $value, $settings, 'wp_date', time() );
		if ( '' === $value && '' !== (string) ( $settings['ob_fallback_meta'] ?? '' ) ) {
			$meta_key = (string) $settings['ob_fallback_meta'];
			// Same limits as the custom field tags: no protected or secret keys.
			$meta = ( is_protected_meta( $meta_key, 'post' ) || preg_match( '/pass|token|secret|session|api_?key/i', $meta_key ) ) ? '' : get_post_meta( get_the_ID(), $meta_key, true );
			if ( is_scalar( $meta ) ) {
				$value = self::transform_output( (string) $meta, $settings, 'wp_date', time() );
			}
		}
		if ( '' === $value && 'yes' === ( $settings['ob_empty_hide'] ?? '' ) ) {
			return '';
		}

		// Same kses as Elementor's Tag::get_content() for the shared Advanced fields.
		if ( '' !== $value ) {
			$value = wp_kses_post( (string) ( $settings['before'] ?? '' ) ) . $value . wp_kses_post( (string) ( $settings['after'] ?? '' ) );
			if ( defined( 'static::WRAPPED_TAG' ) && static::WRAPPED_TAG ) {
				$value = '<span id="elementor-tag-' . esc_attr( $this->get_id() ) . '" class="elementor-tag">' . $value . '</span>';
			}
		} else {
			$value = wp_kses_post_deep( $settings['fallback'] ?? '' );
		}
		return (string) $value;
	}

	/**
	 * Transforms strings without WordPress state or output side effects.
	 *
	 * Date formatting is injected so production uses wp_date and tests need no WP.
	 * Transform order: strip, case, replace, truncate, date, number.
	 *
	 * @param string        $value          Raw rendered string.
	 * @param array         $settings       Tag settings.
	 * @param callable|null $date_formatter Date formatter accepting format and timestamp.
	 * @param int           $date_base      Explicit base timestamp for relative dates.
	 * @return string
	 */
	public static function transform_output( $value, array $settings, $date_formatter = null, $date_base = 0 ) {
		$value = (string) $value;
		if ( 'yes' === ( $settings['ob_strip_html'] ?? '' ) ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags -- Keep this transformation independent of WordPress.
			$value = strip_tags( $value );
		}
		switch ( $settings['ob_case'] ?? 'none' ) {
			case 'upper':
				$value = mb_strtoupper( $value, 'UTF-8' );
				break;
			case 'lower':
				$value = mb_strtolower( $value, 'UTF-8' );
				break;
			case 'title':
				$value = mb_convert_case( $value, MB_CASE_TITLE, 'UTF-8' );
				break;
			case 'sentence':
				$value = mb_strtolower( $value, 'UTF-8' );
				$value = preg_replace_callback(
					'/(^|[.!?]\s+)([^\p{L}]*\p{L})/u',
					function ( $matches ) {
						return $matches[1] . mb_strtoupper( $matches[2], 'UTF-8' );
					},
					$value
				);
				break;
		}
		$find = (string) ( $settings['ob_find'] ?? '' );
		if ( '' !== $find ) {
			$value = str_replace( $find, (string) ( $settings['ob_replace'] ?? '' ), $value );
		}
		$length = max( 0, (int) ( $settings['ob_truncate'] ?? 0 ) );
		if ( $length > 0 ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags -- Keep this transformation independent of WordPress.
			$value = strip_tags( $value );
			$more  = (string) ( $settings['ob_truncate_more'] ?? '…' );
			if ( 'words' === ( $settings['ob_truncate_unit'] ?? 'characters' ) ) {
				$words = preg_split( '/\s+/u', trim( $value ), -1, PREG_SPLIT_NO_EMPTY );
				if ( count( $words ) > $length ) {
					$value = implode( ' ', array_slice( $words, 0, $length ) ) . $more;
				}
			} elseif ( mb_strlen( $value, 'UTF-8' ) > $length ) {
				$value = mb_substr( $value, 0, $length, 'UTF-8' ) . $more;
			}
		}
		$format = (string) ( $settings['ob_date_format'] ?? '' );
		if ( '' !== $format && null !== $date_formatter ) {
			$timestamp = strtotime( $value, $date_base );
			if ( false !== $timestamp ) {
				$value = (string) call_user_func( $date_formatter, $format, $timestamp );
			}
		}
		$decimals = $settings['ob_number_decimals'] ?? '';
		if ( '' !== $decimals && is_numeric( $decimals ) && is_numeric( $value ) ) {
			$value = number_format( (float) $value, max( 0, min( 100, (int) $decimals ) ), (string) ( $settings['ob_number_point'] ?? '.' ), (string) ( $settings['ob_number_thousands'] ?? ',' ) );
		}
		return $value;
	}
}
