<?php
/**
 * OpenBuilder display conditions (ob_ prefix).
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Effects\Conditions;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Conditions this plugin adds on top of the Pro-compatible set. Their names
 * carry the `ob_` prefix, so Elementor Pro ignores them when it is active.
 *
 * Every rule method reads the current post, user or request at evaluation
 * time (get_post()/get_the_ID()/wp_get_current_user()), never a cached id,
 * so rules inside Loop Grid items answer for the item being rendered.
 *
 * Saved shape (JSON in e_display_conditions, same wrapper as the core rules):
 * - ob_custom_field: comparator, custom_field_key, custom_field_value
 * - ob_post_type:    comparator (is/is_not), post_types: string[]
 * - ob_user_meta:    comparator, user_meta_key, user_meta_value
 * - ob_device:       comparator (is/is_not), device: desktop|tablet|mobile
 * - ob_date_range:   comparator (is/is_not), start_date, end_date (m-d-Y)
 * - ob_weekday_time: comparator (is/is_not), weekdays: string[], start_time, end_time (H:i)
 * - ob_url_param:    comparator (is/is_not/exists/not_exists), url_param, url_param_value
 * - ob_referrer:     comparator (contains/not_contain), referrer
 */
class Ob_Conditions {

	/**
	 * Rule name => method. WooCommerce rules are merged in by rules().
	 *
	 * @var array<string, string>
	 */
	private static $rules = array(
		'ob_custom_field' => 'custom_field',
		'ob_post_type'    => 'post_type',
		'ob_user_meta'    => 'user_meta',
		'ob_device'       => 'device',
		'ob_date_range'   => 'date_range',
		'ob_weekday_time' => 'weekday_time',
		'ob_url_param'    => 'url_param',
		'ob_referrer'     => 'referrer',
	);

	/**
	 * Meta keys of the visitor's account that are never compared, because
	 * matching them would let a display condition probe them.
	 */
	const DENIED_USER_KEYS = '/pass|token|secret|session/i';

	/**
	 * All ob_ rules with their handler, WooCommerce included when it is
	 * active: name => array( class, method ).
	 *
	 * @return array<string, array>
	 */
	public static function rules() {
		$rules = array();
		foreach ( self::$rules as $name => $method ) {
			$rules[ $name ] = array( __CLASS__, $method );
		}
		foreach ( Ob_Woo_Conditions::rules() as $name => $method ) {
			$rules[ $name ] = array( Ob_Woo_Conditions::class, $method );
		}
		return $rules;
	}

	/**
	 * Evaluates one ob_ rule. Unknown ob_ names pass, like unknown core rules.
	 *
	 * @param string $name Condition name.
	 * @param array  $rule Rule options.
	 * @return bool
	 */
	public static function check( $name, array $rule ) {
		$rules   = self::rules();
		$handler = isset( $rules[ $name ] ) ? $rules[ $name ] : null;
		if ( ! $handler || ! method_exists( $handler[0], $handler[1] ) ) {
			return true;
		}
		return (bool) call_user_func( $handler, $rule );
	}

	/* Rules. */

	/**
	 * Post meta or ACF field of the current post (the loop item when rendered
	 * inside one) compared with a value.
	 *
	 * @param array $rule Rule.
	 * @return bool
	 */
	private static function custom_field( array $rule ) {
		$post = get_post();
		if ( ! $post ) {
			return false;
		}
		$key = self::text( $rule, 'custom_field_key' );
		if ( '' === $key ) {
			return false;
		}
		$raw = metadata_exists( 'post', $post->ID, $key ) ? get_post_meta( $post->ID, $key, true ) : null;
		return self::compare_meta( $rule['comparator'], $raw, self::text( $rule, 'custom_field_value' ) );
	}

	/**
	 * Post type of the current post.
	 *
	 * @param array $rule Rule.
	 * @return bool
	 */
	private static function post_type( array $rule ) {
		$selected = isset( $rule['post_types'] ) && is_array( $rule['post_types'] ) ? array_map( 'strval', $rule['post_types'] ) : array();
		if ( ! $selected ) {
			return true;
		}
		$post = get_post();
		if ( ! $post ) {
			return false;
		}
		$found = in_array( $post->post_type, $selected, true );
		return 'is_not' === $rule['comparator'] ? ! $found : $found;
	}

	/**
	 * Meta of the logged-in visitor. Keys that look like credentials or
	 * session data are treated as missing.
	 *
	 * @param array $rule Rule.
	 * @return bool
	 */
	private static function user_meta( array $rule ) {
		$user = wp_get_current_user();
		if ( ! $user || ! $user->ID ) {
			return false;
		}
		$key = self::text( $rule, 'user_meta_key' );
		if ( '' === $key || preg_match( self::DENIED_USER_KEYS, $key ) ) {
			$raw = null;
		} else {
			$raw = metadata_exists( 'user', $user->ID, $key ) ? get_user_meta( $user->ID, $key, true ) : null;
		}
		return self::compare_meta( $rule['comparator'], $raw, self::text( $rule, 'user_meta_value' ) );
	}

	/**
	 * Desktop, tablet or mobile. Best effort: `wp_is_mobile()` plus a
	 * user-agent tablet check. Page caches (and CDNs) often serve one variant
	 * to every device, so this can be unreliable on cached sites.
	 *
	 * @param array $rule Rule.
	 * @return bool
	 */
	private static function device( array $rule ) {
		$expected = isset( $rule['device'] ) ? (string) $rule['device'] : '';
		$match    = self::current_device() === $expected;
		return 'is_not' === $rule['comparator'] ? ! $match : $match;
	}

	/**
	 * Today (site timezone) between two dates, both ends inclusive.
	 *
	 * @param array $rule Rule.
	 * @return bool
	 */
	private static function date_range( array $rule ) {
		$start = self::rule_date( $rule, 'start_date' );
		$end   = self::rule_date( $rule, 'end_date' );
		if ( ! $start || ! $end ) {
			return false;
		}
		$end   = $end->setTime( 23, 59, 59 ); // Immutable: keep the returned copy.
		$now   = current_datetime();
		$found = $now >= $start && $now <= $end;
		return 'is_not' === $rule['comparator'] ? ! $found : $found;
	}

	/**
	 * Today's weekday (site timezone) and the time inside a window. A window
	 * whose start is after its end (22:00 - 06:00) wraps past midnight.
	 *
	 * @param array $rule Rule.
	 * @return bool
	 */
	private static function weekday_time( array $rule ) {
		$days  = isset( $rule['weekdays'] ) && is_array( $rule['weekdays'] ) ? array_map( 'strtolower', array_map( 'strval', $rule['weekdays'] ) ) : array();
		$start = self::rule_time( $rule, 'start_time' );
		$end   = self::rule_time( $rule, 'end_time' );
		if ( ! $days || null === $start || null === $end ) {
			return false;
		}

		$now     = current_datetime();
		$minutes = ( (int) $now->format( 'H' ) ) * 60 + (int) $now->format( 'i' );
		$in_time = $start <= $end ? ( $minutes >= $start && $minutes <= $end ) : ( $minutes >= $start || $minutes <= $end );
		$found   = in_array( strtolower( $now->format( 'l' ) ), $days, true ) && $in_time;

		return 'is_not' === $rule['comparator'] ? ! $found : $found;
	}

	/**
	 * URL query parameter: equals a value or exists.
	 *
	 * @param array $rule Rule.
	 * @return bool
	 */
	private static function url_param( array $rule ) {
		$name = self::text( $rule, 'url_param' );
		if ( '' === $name ) {
			return false;
		}

		$exists = array_key_exists( $name, $_GET ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only display condition; changes no state.
		$value  = $exists ? sanitize_text_field( wp_unslash( $_GET[ $name ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only display condition; changes no state.
		$set    = self::text( $rule, 'url_param_value' );

		switch ( $rule['comparator'] ) {
			case 'exists':
				return $exists;
			case 'not_exists':
				return ! $exists;
			case 'is':
				return $exists && $value === $set;
			case 'is_not':
				return ! $exists || $value !== $set;
		}
		return false;
	}

	/**
	 * Referrer URL contains (or does not contain) a piece of text.
	 *
	 * @param array $rule Rule.
	 * @return bool
	 */
	private static function referrer( array $rule ) {
		$needle   = self::text( $rule, 'referrer' );
		$referrer = (string) wp_get_raw_referer();
		$found    = '' !== $needle && false !== stripos( $referrer, $needle );
		switch ( $rule['comparator'] ) {
			case 'contains':
				return $found;
			case 'not_contain':
				return ! $found;
		}
		return false;
	}

	/* Helpers. */

	/**
	 * Device of the current request: tablet first (wp_is_mobile() calls most
	 * tablets mobile), then wp_is_mobile(), else desktop.
	 *
	 * @return string
	 */
	private static function current_device() {
		if ( self::is_tablet() ) {
			return 'tablet';
		}
		return wp_is_mobile() ? 'mobile' : 'desktop';
	}

	/**
	 * User-agent tablet check: iPad, Android without Mobile, Kindle/Silk,
	 * PlayBook/BB10 and the Nexus tablets. Touch laptops are left as desktops.
	 *
	 * @return bool
	 */
	private static function is_tablet() {
		if ( empty( $_SERVER['HTTP_USER_AGENT'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only display condition; changes no state.
			return false;
		}
		$ua = sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only display condition; changes no state.
		if ( false !== stripos( $ua, 'iPad' ) ) {
			return true;
		}
		if ( false !== stripos( $ua, 'Android' ) && false === stripos( $ua, 'Mobile' ) ) {
			return true;
		}
		foreach ( array( 'Kindle', 'Silk/', 'PlayBook', 'BB10', 'Nexus 7', 'Nexus 9', 'Nexus 10' ) as $agent ) {
			if ( false !== stripos( $ua, $agent ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Compares a meta value (null when the key is missing) with the rule value.
	 *
	 * `is` compares exactly (case sensitive); `contains` is case insensitive.
	 * `greater_than`/`less_than` compare numbers when both sides are numeric,
	 * else strings. `before_date`/`after_date` compare the meta value, parsed
	 * from any of the common formats, with the rule's m-d-Y date.
	 *
	 * @param string $comparator Comparator.
	 * @param mixed  $raw        Meta value or null when missing.
	 * @param string $set        Rule value.
	 * @return bool
	 */
	private static function compare_meta( $comparator, $raw, $set ) {
		$value   = is_scalar( $raw ) ? trim( (string) $raw ) : '';
		$missing = null === $raw;

		switch ( $comparator ) {
			case 'is':
				return ! $missing && $value === $set;
			case 'is_not':
				return $missing || $value !== $set;
			case 'contains':
				return ! $missing && '' !== $set && false !== stripos( $value, $set );
			case 'not_contains':
				return $missing || '' === $set || false === stripos( $value, $set );
			case 'greater_than':
				return ! $missing && '' !== $value && '' !== $set && self::compare_ordered( $value, $set ) > 0;
			case 'less_than':
				return ! $missing && '' !== $value && '' !== $set && self::compare_ordered( $value, $set ) < 0;
			case 'is_empty':
				return $missing || '' === $value;
			case 'is_not_empty':
				return ! $missing && '' !== $value;
			case 'before_date':
				return self::compare_meta_date( $raw, $set, '<' );
			case 'after_date':
				return self::compare_meta_date( $raw, $set, '>' );
		}
		return false;
	}

	/**
	 * Numeric comparison when both sides are numbers, else string order.
	 *
	 * @param string $value Meta value.
	 * @param string $set   Rule value.
	 * @return int
	 */
	private static function compare_ordered( $value, $set ) {
		if ( is_numeric( $value ) && is_numeric( $set ) ) {
			return (float) $value <=> (float) $set;
		}
		return strcmp( $value, $set );
	}

	/**
	 * Compares a meta value parsed as a date with the rule's date (m-d-Y).
	 * Both sides are compared by calendar date.
	 *
	 * @param mixed  $raw       Meta value.
	 * @param string $set       Rule date (m-d-Y).
	 * @param string $operator  '<' or '>'.
	 * @return bool
	 */
	private static function compare_meta_date( $raw, $set, $operator ) {
		if ( null === $raw || '' === trim( (string) $raw ) ) {
			return false;
		}
		$date = self::date_from_text( $set );
		$meta = self::parse_date( $raw );
		if ( ! $date || ! $meta ) {
			return false;
		}
		return '<' === $operator ? $meta < $date : $meta > $date;
	}

	/**
	 * Parses common date formats: MySQL datetimes, plain dates, m-d-Y,
	 * m/d/Y, d/m/Y and ACF's Ymd. Ambiguous slashed dates read month first.
	 * The time part is ignored: comparisons are by calendar date.
	 *
	 * @param mixed $value Text to parse.
	 * @return \DateTimeImmutable|null
	 */
	private static function parse_date( $value ) {
		$text = trim( (string) $value );
		if ( '' === $text || ( ctype_digit( $text ) && 8 !== strlen( $text ) ) ) {
			return null;
		}
		foreach ( array( 'Y-m-d H:i:s', 'Y-m-d H:i', 'Y-m-d', 'm-d-Y', 'Ymd', 'm/d/Y', 'd/m/Y' ) as $format ) {
			$date = date_create_from_format( $format, $text, wp_timezone() );
			if ( $date && $date->format( $format ) === $text ) {
				return self::midnight( $date );
			}
		}
		return null;
	}

	/**
	 * A date at midnight, immutable.
	 *
	 * @param \DateTime $date Date.
	 * @return \DateTimeImmutable
	 */
	private static function midnight( \DateTime $date ) {
		$date->setTime( 0, 0, 0 );
		return \DateTimeImmutable::createFromMutable( $date );
	}

	/**
	 * Trimmed text option of a rule.
	 *
	 * @param array  $rule Rule.
	 * @param string $key  Option key.
	 * @return string
	 */
	private static function text( array $rule, $key ) {
		return isset( $rule[ $key ] ) && is_scalar( $rule[ $key ] ) ? trim( (string) $rule[ $key ] ) : '';
	}

	/**
	 * A rule option parsed as an m-d-Y date at midnight, null when it does
	 * not round-trip.
	 *
	 * @param array  $rule Rule.
	 * @param string $key  Option key.
	 * @return \DateTimeImmutable|null
	 */
	private static function rule_date( array $rule, $key ) {
		return self::date_from_text( self::text( $rule, $key ) );
	}

	/**
	 * An m-d-Y text parsed as a date at midnight, null when it does not
	 * round-trip.
	 *
	 * @param string $text Date text.
	 * @return \DateTimeImmutable|null
	 */
	private static function date_from_text( $text ) {
		$text = trim( (string) $text );
		if ( '' === $text ) {
			return null;
		}
		$date = date_create_from_format( 'm-d-Y H:i:s', $text . ' 00:00:00', wp_timezone() );
		if ( ! $date || $date->format( 'm-d-Y' ) !== $text ) {
			return null;
		}
		return self::midnight( $date );
	}

	/**
	 * A rule option parsed as minutes since midnight, null when invalid.
	 *
	 * @param array  $rule Rule.
	 * @param string $key  Option key.
	 * @return int|null
	 */
	private static function rule_time( array $rule, $key ) {
		$text = self::text( $rule, $key );
		if ( ! preg_match( '/^([01]\d|2[0-3]):([0-5]\d)$/', $text, $match ) ) {
			return null;
		}
		return ( (int) $match[1] ) * 60 + (int) $match[2];
	}

	/* Editor schema. */

	/**
	 * Modal definitions of the ob_ conditions, in the same shape the
	 * Display_Conditions editor schema uses. WooCommerce rules are included
	 * only while WooCommerce is active.
	 *
	 * @return array
	 */
	public static function schema() {
		$options = static function ( array $labels ) {
			$result = array();
			foreach ( $labels as $value => $label ) {
				$result[] = array(
					'value' => $value,
					'label' => $label,
				);
			}
			return $result;
		};
		$field   = static function ( $key, $label, $type, $extra = array() ) {
			return array_merge(
				array(
					'key'     => $key,
					'label'   => $label,
					'type'    => $type,
					'options' => array(),
				),
				$extra
			);
		};
		$add     = static function ( array &$conditions, $name, $label, $group, array $comparators, array $fields, $note = '' ) use ( $options ) {
			$conditions[] = array_filter(
				array(
					'name'        => $name,
					'label'       => $label,
					'group'       => $group,
					'comparators' => $options( $comparators ),
					'fields'      => $fields,
					'note'        => $note,
				)
			);
		};

		$equal             = array(
			'is'     => __( 'Is', 'openbuilder' ),
			'is_not' => __( 'Is not', 'openbuilder' ),
		);
		$meta              = array(
			'is'           => __( 'Is', 'openbuilder' ),
			'is_not'       => __( 'Is not', 'openbuilder' ),
			'contains'     => __( 'Contains', 'openbuilder' ),
			'not_contains' => __( 'Does not contain', 'openbuilder' ),
			'greater_than' => __( 'Greater than', 'openbuilder' ),
			'less_than'    => __( 'Less than', 'openbuilder' ),
			'is_empty'     => __( 'Is empty', 'openbuilder' ),
			'is_not_empty' => __( 'Is not empty', 'openbuilder' ),
			'before_date'  => __( 'Is before date', 'openbuilder' ),
			'after_date'   => __( 'Is after date', 'openbuilder' ),
		);
		$date_comparators  = array( 'before_date', 'after_date' );
		$empty_comparators = array( 'is_empty', 'is_not_empty' );

		$post_types = array();
		foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $type ) {
			$post_types[ $type->name ] = $type->labels->singular_name;
		}
		$weekdays = array(
			'monday'    => __( 'Monday', 'openbuilder' ),
			'tuesday'   => __( 'Tuesday', 'openbuilder' ),
			'wednesday' => __( 'Wednesday', 'openbuilder' ),
			'thursday'  => __( 'Thursday', 'openbuilder' ),
			'friday'    => __( 'Friday', 'openbuilder' ),
			'saturday'  => __( 'Saturday', 'openbuilder' ),
			'sunday'    => __( 'Sunday', 'openbuilder' ),
		);

		$conditions  = array();
		$value_field = static function ( $key, $label ) use ( $field, $date_comparators, $empty_comparators ) {
			return $field(
				$key,
				$label,
				'text',
				array(
					'dateWhen'     => $date_comparators,
					'optionalWhen' => $empty_comparators,
				)
			);
		};
		$add(
			$conditions,
			'ob_custom_field',
			__( 'Custom Field', 'openbuilder' ),
			'post',
			$meta,
			array(
				$field( 'custom_field_key', __( 'Field key', 'openbuilder' ), 'text' ),
				$value_field( 'custom_field_value', __( 'Value', 'openbuilder' ) ),
			),
			__( 'Post meta or ACF field of the current post (loop item). Dates for the date comparators use MM-DD-YYYY; meta dates are parsed from common formats.', 'openbuilder' )
		);
		$add(
			$conditions,
			'ob_post_type',
			__( 'Post Type', 'openbuilder' ),
			'post',
			$equal,
			array(
				$field( 'post_types', __( 'Post types', 'openbuilder' ), 'multi-select', array( 'options' => $options( $post_types ) ) ),
			)
		);
		$add(
			$conditions,
			'ob_user_meta',
			__( 'User Meta', 'openbuilder' ),
			'user',
			$meta,
			array(
				$field( 'user_meta_key', __( 'Meta key', 'openbuilder' ), 'text' ),
				$value_field( 'user_meta_value', __( 'Value', 'openbuilder' ) ),
			),
			__( 'Meta of the logged-in user. Keys containing pass, token, secret or session are treated as missing.', 'openbuilder' )
		);
		$add(
			$conditions,
			'ob_device',
			__( 'Device', 'openbuilder' ),
			'other',
			$equal,
			array(
				$field(
					'device',
					__( 'Device', 'openbuilder' ),
					'select',
					array(
						'options' => $options(
							array(
								'desktop' => __( 'Desktop', 'openbuilder' ),
								'tablet'  => __( 'Tablet', 'openbuilder' ),
								'mobile'  => __( 'Mobile', 'openbuilder' ),
							)
						),
					)
				),
			),
			__( 'Best effort user-agent detection. Page caching plugins and CDNs can serve one cached page to every device, which makes this condition unreliable on cached sites.', 'openbuilder' )
		);
		$add(
			$conditions,
			'ob_date_range',
			__( 'Date Range', 'openbuilder' ),
			'date',
			array(
				'is'     => __( 'Between', 'openbuilder' ),
				'is_not' => __( 'Not between', 'openbuilder' ),
			),
			array(
				$field( 'start_date', __( 'Start date (MM-DD-YYYY)', 'openbuilder' ), 'date' ),
				$field( 'end_date', __( 'End date (MM-DD-YYYY)', 'openbuilder' ), 'date' ),
			),
			__( 'Both dates are inclusive and use the site timezone.', 'openbuilder' )
		);
		$add(
			$conditions,
			'ob_weekday_time',
			__( 'Weekday & Time', 'openbuilder' ),
			'date',
			array(
				'is'     => __( 'Matches', 'openbuilder' ),
				'is_not' => __( 'Does not match', 'openbuilder' ),
			),
			array(
				$field( 'weekdays', __( 'Days', 'openbuilder' ), 'multi-select', array( 'options' => $options( $weekdays ) ) ),
				$field( 'start_time', __( 'Start time (HH:MM)', 'openbuilder' ), 'time-of-day' ),
				$field( 'end_time', __( 'End time (HH:MM)', 'openbuilder' ), 'time-of-day' ),
			),
			__( 'Site timezone. A window that starts later than it ends (22:00 - 06:00) runs past midnight; both times are inclusive.', 'openbuilder' )
		);
		$add(
			$conditions,
			'ob_url_param',
			__( 'URL Parameter', 'openbuilder' ),
			'other',
			array(
				'is'         => __( 'Equals', 'openbuilder' ),
				'is_not'     => __( 'Does not equal', 'openbuilder' ),
				'exists'     => __( 'Exists', 'openbuilder' ),
				'not_exists' => __( 'Does not exist', 'openbuilder' ),
			),
			array(
				$field( 'url_param', __( 'Parameter name', 'openbuilder' ), 'text' ),
				$field( 'url_param_value', __( 'Value', 'openbuilder' ), 'text', array( 'optionalWhen' => array( 'exists', 'not_exists' ) ) ),
			)
		);
		$add(
			$conditions,
			'ob_referrer',
			__( 'Referrer', 'openbuilder' ),
			'other',
			array(
				'contains'    => __( 'Contains', 'openbuilder' ),
				'not_contain' => __( 'Does not contain', 'openbuilder' ),
			),
			array(
				$field( 'referrer', __( 'Referrer contains', 'openbuilder' ), 'text' ),
			)
		);

		foreach ( Ob_Woo_Conditions::schema() as $definition ) {
			$conditions[] = $definition;
		}
		return $conditions;
	}

	/**
	 * Extra modal groups of the ob_ conditions.
	 *
	 * @return array<string, string>
	 */
	public static function groups() {
		if ( ! Ob_Woo_Conditions::active() ) {
			return array();
		}
		return array( 'woo' => __( 'WooCommerce', 'openbuilder' ) );
	}
}
