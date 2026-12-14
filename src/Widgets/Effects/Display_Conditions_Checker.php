<?php
/**
 * Evaluates display condition rules.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Effects;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One method per rule type. Rule names, option keys, comparator names and the
 * way values are compared follow the saved format, so rules made before the
 * switch keep giving the same answer. Unknown rules pass. Rules named with
 * the `ob_` prefix are answered by the Conditions\Ob_Conditions class.
 */
class Display_Conditions_Checker {

	const DATE_FORMAT = 'm-d-Y';

	/**
	 * Rule name => method.
	 *
	 * @var array<string, string>
	 */
	private $rules = array(
		'page_title'             => 'title',
		'post_title'             => 'title',
		'page_parent'            => 'page_parent',
		'page_author'            => 'author',
		'post_author'            => 'author',
		'in_categories'          => 'in_categories',
		'in_tags'                => 'in_tags',
		'date_of_modification'   => 'date_of_modification',
		'date_of_publish'        => 'date_of_publish',
		'number_of_comments'     => 'number_of_comments',
		'featured_image'         => 'featured_image',
		'login_status'           => 'login_status',
		'user_role'              => 'user_role',
		'user_registration_date' => 'user_registration_date',
		'day_of_the_week'        => 'day_of_the_week',
		'time_of_the_day'        => 'time_of_the_day',
		'current_date'           => 'current_date',
		'archive_of_categories'  => 'archive_of_categories',
		'archive_of_tags'        => 'archive_of_tags',
		'archive_of_authors'     => 'archive_of_authors',
		'from_url'               => 'from_url',
		'dynamic_tags'           => 'dynamic_tags',
	);

	/**
	 * Values that dynamic tag rules can read: key => tag name and settings.
	 *
	 * @var array<string, array>
	 */
	private $dynamic_values = array(
		'archive_title'               => array( 'archive-title', array( 'include_context' => 'no' ) ),
		'featured_image_data_title'   => array( 'featured-image-data', array( 'attachment_data' => 'title' ) ),
		'featured_image_data_alt'     => array( 'featured-image-data', array( 'attachment_data' => 'alt' ) ),
		'featured_image_data_caption' => array( 'featured-image-data', array( 'attachment_data' => 'caption' ) ),
		'author_info_bio'             => array( 'author-info', array( 'key' => 'description' ) ),
		'author_info_email'           => array( 'author-info', array( 'key' => 'email' ) ),
		'author_info_website'         => array( 'author-info', array( 'key' => 'url' ) ),
	);

	/**
	 * True when any OR group passes (or there are none).
	 *
	 * @param array $groups Groups of rules.
	 * @return bool
	 */
	public function check_groups( array $groups ) {
		if ( empty( $groups ) ) {
			return true;
		}
		foreach ( $groups as $group ) {
			if ( $this->check_group( (array) $group ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * True when every rule of the group passes.
	 *
	 * @param array $group Rules.
	 * @return bool
	 */
	private function check_group( array $group ) {
		foreach ( $group as $rule ) {
			if ( ! $this->check_rule( $rule ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Checks one rule.
	 *
	 * @param mixed $rule Rule options.
	 * @return bool
	 */
	public function check_rule( $rule ) {
		if ( ! is_array( $rule ) || ! isset( $rule['condition'] ) || ! is_string( $rule['condition'] ) ) {
			return true;
		}

		$rule += array( 'comparator' => '' );

		if ( isset( $this->rules[ $rule['condition'] ] ) ) {
			$result = (bool) call_user_func( array( $this, $this->rules[ $rule['condition'] ] ), $rule );
		} elseif ( 0 === strpos( $rule['condition'], 'ob_' ) ) {
			$result = Conditions\Ob_Conditions::check( $rule['condition'], $rule );
		} else {
			// A rule an add-on registered runs there; any other unknown rule passes.
			$custom = $this->check_registered( $rule );
			$result = null === $custom ? true : $custom;
		}

		/**
		 * Filters the result of a display condition rule, so add-ons can
		 * answer rules this plugin does not know.
		 *
		 * @param bool  $result Whether the rule passes.
		 * @param array $rule   Rule options, `condition` holds its name.
		 */
		return (bool) apply_filters( 'openbuilder/display_conditions/check', $result, $rule );
	}

	/**
	 * Whether a rule name belongs to OpenBuilder, so an add-on cannot take it over.
	 *
	 * @param string $name Rule name.
	 * @return bool
	 */
	public static function is_builtin( $name ) {
		return 0 === strpos( (string) $name, 'ob_' ) || array_key_exists( $name, ( new self() )->rules );
	}

	/**
	 * Runs a rule registered on `elementor/display_conditions/register`.
	 *
	 * @param array $rule Saved rule.
	 * @return bool|null Null when no add-on registered the rule.
	 */
	private function check_registered( array $rule ) {
		$manager = \OpenBuilder\Compat\ProHooks::display_conditions();
		return $manager ? $manager->check_rule( $rule ) : null;
	}

	/* Comparators. */

	/**
	 * Compares dates or times.
	 *
	 * @param string $comparator Comparator.
	 * @param mixed  $value      Value being checked.
	 * @param mixed  $set        Value from the rule.
	 * @return bool
	 */
	private function compare_date( $comparator, $value, $set ) {
		switch ( $comparator ) {
			case 'is':
				return $set == $value; // phpcs:ignore Universal.Operators.StrictComparisons -- DateTime objects compare by value.
			case 'is_not':
				return $set != $value; // phpcs:ignore Universal.Operators.StrictComparisons
			case 'is_after':
				return $set < $value;
			case 'is_before':
				return $set > $value;
			case 'is_after_inclusive':
				return $set <= $value;
			case 'is_before_inclusive':
				return $set >= $value;
		}
		return false;
	}

	/**
	 * Whether two lists share a value.
	 *
	 * @param string $comparator Comparator.
	 * @param array  $expected   Values to look for.
	 * @param array  $values     Values present.
	 * @return bool
	 */
	private function compare_lists( $comparator, array $expected, array $values ) {
		$found = ! empty( array_intersect( $expected, $values ) );
		switch ( $comparator ) {
			case 'is':
			case 'is_one_of':
				return $found;
			case 'is_not':
			case 'is_none_of':
				return ! $found;
		}
		return false;
	}

	/**
	 * Case insensitive text comparison.
	 *
	 * @param string $comparator Comparator.
	 * @param string $expected   Text from the rule.
	 * @param string $actual     Text being checked.
	 * @return bool
	 */
	private function compare_text( $comparator, $expected, $actual ) {
		$expected = strtolower( (string) $expected );
		$actual   = strtolower( (string) $actual );
		switch ( $comparator ) {
			case 'is':
				return $expected === $actual;
			case 'is_not':
				return $expected !== $actual;
			case 'contains':
				return '' === $expected || false !== strpos( $actual, $expected );
			case 'not_contain':
				return ! ( '' === $expected || false !== strpos( $actual, $expected ) );
		}
		return false;
	}

	/**
	 * Equality of two flags, compared the way strings compare.
	 *
	 * @param string $comparator Comparator.
	 * @param bool   $value      First flag.
	 * @param bool   $other      Second flag.
	 * @return bool
	 */
	private function compare_flags( $comparator, $value, $other ) {
		$value = (string) $value;
		$other = (string) $other;
		switch ( $comparator ) {
			case 'is':
				return $value === $other;
			case 'is_not':
				return $value !== $other;
		}
		return false;
	}

	/**
	 * Numeric comparison.
	 *
	 * @param string $comparator Comparator.
	 * @param int    $set        Number from the rule.
	 * @param int    $actual     Number being checked.
	 * @return bool
	 */
	private function compare_numbers( $comparator, $set, $actual ) {
		switch ( $comparator ) {
			case 'is':
				return $actual === $set;
			case 'is_not':
				return $actual !== $set;
			case 'is_less_than_inclusive':
				return $actual <= $set;
			case 'is_greater_than_inclusive':
				return $actual >= $set;
		}
		return false;
	}

	/**
	 * IDs from a list of `{ id }` items.
	 *
	 * @param array  $rule Rule.
	 * @param string $key  Option key.
	 * @return array
	 */
	private function ids( array $rule, $key ) {
		return isset( $rule[ $key ] ) && is_array( $rule[ $key ] ) ? array_column( $rule[ $key ], 'id' ) : array();
	}

	/**
	 * Date rules: compares a date with the rule's date (m-d-Y).
	 *
	 * @param array          $rule  Rule.
	 * @param \DateTime|bool $check Date being checked.
	 * @return bool
	 */
	private function check_date( array $rule, $check ) {
		$comparator = $rule['comparator'];
		$text       = isset( $rule['date'] ) ? (string) $rule['date'] : '';
		$set        = date_create_from_format( self::DATE_FORMAT, $text );

		if ( ! $set || ! $check || ! $comparator || $set->format( self::DATE_FORMAT ) !== $text ) {
			return false;
		}

		return $this->compare_date( $comparator, $check, $set );
	}

	/* Rules. */

	/**
	 * Page or post title.
	 *
	 * @param array $rule Rule.
	 * @return bool
	 */
	private function title( array $rule ) {
		$titles = array_map( 'get_the_title', $this->ids( $rule, 'titles' ) );
		return $this->compare_lists( $rule['comparator'], array( get_the_title() ), $titles );
	}

	/**
	 * Parent page.
	 *
	 * @param array $rule Rule.
	 * @return bool
	 */
	private function page_parent( array $rule ) {
		if ( empty( $rule['pages'] ) ) {
			return true;
		}
		$post = get_post();
		return $this->compare_lists( $rule['comparator'], array( $post ? $post->post_parent : null ), $this->ids( $rule, 'pages' ) );
	}

	/**
	 * Page or post author.
	 *
	 * @param array $rule Rule.
	 * @return bool
	 */
	private function author( array $rule ) {
		if ( empty( $rule['authors'] ) ) {
			return true;
		}
		$post = get_post();
		if ( ! $post ) {
			return true;
		}
		return $this->compare_lists( $rule['comparator'], array( $post->post_author ), $this->ids( $rule, 'authors' ) );
	}

	/**
	 * Post categories.
	 *
	 * @param array $rule Rule.
	 * @return bool
	 */
	private function in_categories( array $rule ) {
		if ( empty( $rule['categories'] ) ) {
			return true;
		}
		$terms = wp_get_post_categories( get_the_ID(), array( 'fields' => 'ids' ) );
		if ( empty( $terms ) || ! is_array( $terms ) ) {
			return 'is' !== $rule['comparator'];
		}
		return $this->compare_lists( $rule['comparator'], $this->ids( $rule, 'categories' ), $terms );
	}

	/**
	 * Post tags.
	 *
	 * @param array $rule Rule.
	 * @return bool
	 */
	private function in_tags( array $rule ) {
		if ( empty( $rule['tags'] ) ) {
			return true;
		}
		$terms = wp_get_post_tags( get_the_ID(), array( 'fields' => 'ids' ) );
		return $this->compare_lists( $rule['comparator'], $this->ids( $rule, 'tags' ), is_array( $terms ) ? $terms : array() );
	}

	/**
	 * Last modified date.
	 *
	 * @param array $rule Rule.
	 * @return bool
	 */
	private function date_of_modification( array $rule ) {
		return $this->check_date( $rule, date_create_from_format( self::DATE_FORMAT, (string) get_the_modified_date( self::DATE_FORMAT, get_the_ID() ) ) );
	}

	/**
	 * Publish date.
	 *
	 * @param array $rule Rule.
	 * @return bool
	 */
	private function date_of_publish( array $rule ) {
		return $this->check_date( $rule, date_create_from_format( self::DATE_FORMAT, (string) get_the_date( self::DATE_FORMAT, get_the_ID() ) ) );
	}

	/**
	 * Number of comments.
	 *
	 * @param array $rule Rule.
	 * @return bool
	 */
	private function number_of_comments( array $rule ) {
		$set = isset( $rule['number_of_comments'] ) ? (int) $rule['number_of_comments'] : 0;
		return $this->compare_numbers( $rule['comparator'], $set, (int) get_comments_number() );
	}

	/**
	 * Featured image set or not.
	 *
	 * @param array $rule Rule.
	 * @return bool
	 */
	private function featured_image( array $rule ) {
		$status = isset( $rule['status'] ) ? $rule['status'] : '';
		return $this->compare_flags( $rule['comparator'], 'set' === $status, has_post_thumbnail() );
	}

	/**
	 * Logged in or out.
	 *
	 * @param array $rule Rule.
	 * @return bool
	 */
	private function login_status( array $rule ) {
		$status = isset( $rule['status'] ) ? $rule['status'] : '';
		return $this->compare_flags( $rule['comparator'], 'logged_in' === $status, is_user_logged_in() );
	}

	/**
	 * User roles.
	 *
	 * @param array $rule Rule.
	 * @return bool
	 */
	private function user_role( array $rule ) {
		$user  = wp_get_current_user();
		$roles = $user ? (array) $user->roles : array();
		return $this->compare_lists( $rule['comparator'], $roles, isset( $rule['roles'] ) ? (array) $rule['roles'] : array() );
	}

	/**
	 * Registration date of the visitor.
	 *
	 * @param array $rule Rule.
	 * @return bool
	 */
	private function user_registration_date( array $rule ) {
		$registered = date_create( (string) wp_get_current_user()->user_registered );
		$date       = $registered ? date_create_from_format( self::DATE_FORMAT, $registered->format( self::DATE_FORMAT ) ) : false;
		return $this->check_date( $rule, $date );
	}

	/**
	 * Day of the week (server time, UTC).
	 *
	 * @param array $rule Rule.
	 * @return bool
	 */
	private function day_of_the_week( array $rule ) {
		return $this->compare_lists( $rule['comparator'], array( strtolower( gmdate( 'l' ) ) ), isset( $rule['days'] ) ? (array) $rule['days'] : array() );
	}

	/**
	 * Time of the day (server time, UTC). The rule stores `m-d-Y H:i`.
	 *
	 * @param array $rule Rule.
	 * @return bool
	 */
	private function time_of_the_day( array $rule ) {
		if ( empty( $rule['time'] ) ) {
			return false;
		}

		$text     = (string) $rule['time'];
		$time     = \DateTime::createFromFormat( 'm-d-Y H:i', $text );
		$expected = ( $time && $time->format( 'm-d-Y H:i' ) === $text ) ? $time->format( 'H:i' ) : '';

		return $this->compare_date( $rule['comparator'], gmdate( 'H:i' ), $expected );
	}

	/**
	 * Today's date (server time, UTC).
	 *
	 * @param array $rule Rule.
	 * @return bool
	 */
	private function current_date( array $rule ) {
		return $this->check_date( $rule, date_create_from_format( self::DATE_FORMAT, gmdate( self::DATE_FORMAT ) ) );
	}

	/**
	 * Is or is not one of the comparators that archive rules accept.
	 *
	 * @param array $rule  Rule.
	 * @param bool  $match Whether the archive matches.
	 * @return bool
	 */
	private function archive_result( array $rule, $match ) {
		if ( 'is' === $rule['comparator'] ) {
			return $match;
		}
		if ( 'is_not' === $rule['comparator'] ) {
			return ! $match;
		}
		return false;
	}

	/**
	 * Category archive.
	 *
	 * @param array $rule Rule.
	 * @return bool
	 */
	private function archive_of_categories( array $rule ) {
		return $this->archive_result( $rule, is_category( $this->ids( $rule, 'categories' ) ) );
	}

	/**
	 * Tag archive.
	 *
	 * @param array $rule Rule.
	 * @return bool
	 */
	private function archive_of_tags( array $rule ) {
		return $this->archive_result( $rule, is_tag( $this->ids( $rule, 'tags' ) ) );
	}

	/**
	 * Author archive.
	 *
	 * @param array $rule Rule.
	 * @return bool
	 */
	private function archive_of_authors( array $rule ) {
		if ( empty( $rule['authors'] ) ) {
			return true;
		}
		return $this->archive_result( $rule, is_author( $this->ids( $rule, 'authors' ) ) );
	}

	/**
	 * Referrer URL.
	 *
	 * @param array $rule Rule.
	 * @return bool
	 */
	private function from_url( array $rule ) {
		return $this->compare_text( $rule['comparator'], isset( $rule['from_url'] ) ? $rule['from_url'] : '', (string) wp_get_raw_referer() );
	}

	/**
	 * Dynamic value or custom field.
	 *
	 * @param array $rule Rule.
	 * @return bool
	 */
	private function dynamic_tags( array $rule ) {
		$key   = isset( $rule['dynamic_tag'] ) ? (string) $rule['dynamic_tag'] : '';
		$value = $this->dynamic_value( $key );

		if ( ! $value ) {
			$value = ( '' !== $key && metadata_exists( 'post', get_the_ID(), $key ) ) ? get_post_meta( get_the_ID(), $key, true ) : false;
		}

		if ( false === $value ) {
			return false;
		}

		$value    = is_scalar( $value ) ? (string) $value : '';
		$expected = isset( $rule['dynamic_tag_value'] ) ? (string) $rule['dynamic_tag_value'] : '';

		if ( $this->compare_text( $rule['comparator'], $expected, $value ) ) {
			return true;
		}
		if ( 'is_empty' === $rule['comparator'] ) {
			return empty( $value );
		}
		if ( 'is_not_empty' === $rule['comparator'] ) {
			return ! empty( $value );
		}
		return false;
	}

	/**
	 * Value of one of the dynamic data keys.
	 *
	 * @param string $key Key.
	 * @return string|false
	 */
	private function dynamic_value( $key ) {
		if ( ! isset( $this->dynamic_values[ $key ] ) ) {
			return false;
		}

		list( $tag, $settings ) = $this->dynamic_values[ $key ];

		$tags = \Elementor\Plugin::$instance->dynamic_tags;
		if ( 'archive-title' === $tag && $tags->get_tag_info( $tag ) ) {
			$value = $tags->get_tag_data_content( null, $tag, $settings );
			return null === $value ? false : $value;
		}

		switch ( $tag ) {
			case 'archive-title':
				return class_exists( '\\OpenBuilder\\DynamicTags\\Module' ) ? wp_kses_post( \OpenBuilder\DynamicTags\Module::get_page_title( false ) ) : wp_kses_post( wp_get_document_title() );

			case 'featured-image-data':
				$attachment = get_post( get_post_thumbnail_id() );
				if ( ! get_post_thumbnail_id() || ! $attachment ) {
					return '';
				}
				switch ( $settings['attachment_data'] ) {
					case 'alt':
						return wp_kses_post( (string) get_post_meta( $attachment->ID, '_wp_attachment_image_alt', true ) );
					case 'caption':
						return wp_kses_post( $attachment->post_excerpt );
				}
				return wp_kses_post( $attachment->post_title );

			case 'author-info':
				$field = $settings['key'];
				if ( 'email' === $field && ! $this->email_allowed() ) {
					return '';
				}
				return wp_kses_post( (string) get_the_author_meta( $field ) );
		}

		return false;
	}

	/**
	 * Author email is readable by admins or on posts written by an admin.
	 *
	 * @return bool
	 */
	private function email_allowed() {
		if ( current_user_can( 'manage_options' ) ) {
			return true;
		}
		$post = get_post();
		return $post && user_can( (int) $post->post_author, 'manage_options' );
	}
}
