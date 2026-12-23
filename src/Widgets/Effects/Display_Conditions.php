<?php
/**
 * Display conditions: hide elements on render when their rules fail.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Effects;

use Elementor\Controls_Manager;
use OpenBuilder\Compat\ProHooks;
use OpenBuilder\Widgets\Effects\Conditions\Ob_Conditions;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Keeps the saved `e_display_conditions` setting (an array whose first item is
 * a JSON string: a list of OR groups, each a list of AND rules; or an older flat
 * list of rules) and evaluates it before each element renders on the front end.
 */
class Display_Conditions {

	const SETTING = 'e_display_conditions';

	/**
	 * Elements hidden during this request.
	 *
	 * @var string[]
	 */
	private $hidden = array();

	/**
	 * Rule checker.
	 *
	 * @var Display_Conditions_Checker|null
	 */
	private $checker = null;

	/**
	 * Hooks into Elementor.
	 */
	public function register() {
		Elementor_Ready::run( array( $this, 'add_hooks' ) );
	}

	/**
	 * Adds the element and render hooks.
	 */
	public function add_hooks() {
		$hooks = array(
			'elementor/element/section/section_advanced/after_section_end' => 'css_classes',
			'elementor/element/column/section_advanced/after_section_end'  => 'css_classes',
			'elementor/element/common/_section_style/after_section_end'    => '_css_classes',
			'elementor/element/container/section_layout/after_section_end' => 'css_classes',
		);

		foreach ( $hooks as $hook => $after ) {
			add_action(
				$hook,
				function ( $element ) use ( $after ) {
					$this->add_controls( $element, $after );
				}
			);
		}

		add_action( 'elementor/editor/after_enqueue_scripts', array( $this, 'enqueue_editor_script' ) );
		add_action( 'elementor/editor/after_enqueue_styles', array( $this, 'enqueue_editor_style' ) );

		add_action( 'elementor/frontend/before_render', array( $this, 'before_render' ) );
		add_action( 'elementor/frontend/after_render', array( $this, 'after_render' ) );
		add_filter( 'elementor/element/is_dynamic_content', array( $this, 'is_dynamic_content' ), 10, 2 );
	}

	/**
	 * Adds the hidden setting after the CSS classes field.
	 *
	 * @param \Elementor\Controls_Stack $element Element.
	 * @param string                    $after   Control to inject after.
	 */
	private function add_controls( $element, $after ) {
		// The free plugin's upgrade teaser for this feature.
		$controls = $element->get_controls();
		if ( isset( $controls['display_conditions_pro'] ) ) {
			$element->remove_control( 'display_conditions_pro' );
		}

		$element->start_injection(
			array(
				'of' => $after,
			)
		);

		$element->add_control(
			'e_display_conditions_trigger',
			array(
				'type'      => Controls_Manager::RAW_HTML,
				'separator' => 'before',
				'raw'       => '<div class="ob-display-conditions__control"><span>' . esc_html__( 'Display Conditions', 'openbuilder' ) . '</span><button type="button" class="ob-display-conditions__open elementor-button">' . esc_html__( 'Edit', 'openbuilder' ) . '</button><span class="ob-display-conditions__summary" aria-live="polite">' . esc_html__( 'No rules', 'openbuilder' ) . '</span></div>',
			)
		);

		$element->add_control(
			self::SETTING,
			array(
				'type' => Controls_Manager::HIDDEN,
			)
		);

		$element->end_injection();
	}

	/** Enqueues the standalone editor and its condition schema. */
	public function enqueue_editor_script() {
		wp_enqueue_script( 'ob-display-conditions-editor', \OpenBuilder\Support\Assets::src( 'assets/js/frontend/display-conditions-editor.js' ), array( 'elementor-editor', 'wp-i18n' ), OPENBUILDER_VERSION, true );
		wp_set_script_translations( 'ob-display-conditions-editor', 'openbuilder' );
		wp_localize_script( 'ob-display-conditions-editor', 'obDisplayConditions', $this->editor_schema() );
	}

	/** Enqueues editor-only styles. */
	public function enqueue_editor_style() {
		wp_enqueue_style( 'ob-display-conditions-editor', \OpenBuilder\Support\Assets::src( 'assets/css/display-conditions-editor.css' ), array( 'elementor-editor' ), OPENBUILDER_VERSION );
	}

	/**
	 * Choices of the Dynamic Tags rule, grouped as in the premium add-on: the dynamic data keys, then the
	 * site's custom fields (post meta keys and the field names of ACF or Secure Custom Fields).
	 *
	 * @return array[] Options with value, label and group.
	 */
	private function dynamic_tag_options() {
		$groups = array(
			array(
				__( 'Archive', 'openbuilder' ),
				array( 'archive_title' => __( 'Archive title', 'openbuilder' ) ),
			),
			array(
				__( 'Featured Image', 'openbuilder' ),
				array(
					'featured_image_data_title'   => __( 'Featured image title', 'openbuilder' ),
					'featured_image_data_alt'     => __( 'Featured image alt text', 'openbuilder' ),
					'featured_image_data_caption' => __( 'Featured image caption', 'openbuilder' ),
				),
			),
			array(
				__( 'Author', 'openbuilder' ),
				array(
					'author_info_bio'     => __( 'Author biography', 'openbuilder' ),
					'author_info_email'   => __( 'Author email', 'openbuilder' ),
					'author_info_website' => __( 'Author website', 'openbuilder' ),
				),
			),
		);
		$fields = self::custom_field_keys();
		if ( $fields ) {
			$groups[] = array( __( 'Custom Field', 'openbuilder' ), array_combine( $fields, $fields ) );
		}

		$options = array();
		foreach ( $groups as $group ) {
			foreach ( $group[1] as $value => $label ) {
				$options[] = array(
					'value' => (string) $value,
					'label' => (string) $label,
					'group' => $group[0],
				);
			}
		}
		return $options;
	}

	/**
	 * Custom field keys for the Dynamic Tags rule: post meta keys that do not start with an underscore and the
	 * field names of ACF or Secure Custom Fields (both store fields as acf-field posts), sorted and unique.
	 *
	 * @return string[]
	 */
	public static function custom_field_keys() {
		global $wpdb;

		/**
		 * Filters how many post meta keys the Dynamic Tags rule lists while the pro-hooks module is active.
		 *
		 * @param int $limit Number of keys.
		 */
		$limit = (int) ProHooks::filter( 'elementor_pro/display_conditions/dynamic_tags/custom_fields_meta_limit', 500 );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- editor only, once per load.
		$meta = (array) $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT meta_key FROM {$wpdb->postmeta} WHERE meta_key NOT LIKE %s ORDER BY meta_key LIMIT %d", $wpdb->esc_like( '_' ) . '%', max( 1, $limit ) ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- editor only, once per load.
		$acf = (array) $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT post_excerpt FROM {$wpdb->posts} WHERE post_type = %s AND post_status = %s AND post_excerpt <> ''", 'acf-field', 'publish' ) );

		$keys = array_values( array_unique( array_filter( array_map( 'strval', array_merge( $meta, $acf ) ), 'strlen' ) ) );
		sort( $keys, SORT_NATURAL | SORT_FLAG_CASE );
		return $keys;
	}

	/**
	 * Describes the checker's public storage fields without a Pro dependency.
	 *
	 * @return array
	 */
	private function editor_schema() {
		$options     = static function ( $labels ) {
			$result = array();
			foreach ( $labels as $value => $label ) {
				$result[] = array(
					'value' => $value,
					'label' => $label,
				);
			}
			return $result;
		};
		$comparators = array(
			'is'                        => __( 'Is', 'openbuilder' ),
			'is_not'                    => __( 'Is not', 'openbuilder' ),
			'is_one_of'                 => __( 'Is one of', 'openbuilder' ),
			'is_none_of'                => __( 'Is none of', 'openbuilder' ),
			'contains'                  => __( 'Contains', 'openbuilder' ),
			'not_contain'               => __( 'Does not contain', 'openbuilder' ),
			'is_before'                 => __( 'Is before', 'openbuilder' ),
			'is_after'                  => __( 'Is after', 'openbuilder' ),
			'is_before_inclusive'       => __( 'Is on or before', 'openbuilder' ),
			'is_after_inclusive'        => __( 'Is on or after', 'openbuilder' ),
			'is_less_than_inclusive'    => __( 'Less than or equal', 'openbuilder' ),
			'is_greater_than_inclusive' => __( 'Greater than or equal', 'openbuilder' ),
			'is_empty'                  => __( 'Is empty', 'openbuilder' ),
			'is_not_empty'              => __( 'Is not empty', 'openbuilder' ),
		);
		$equal       = array( 'is', 'is_not' );
		$lists       = array( 'is_one_of', 'is_none_of' );
		$dates       = array_merge( $equal, array( 'is_before', 'is_after', 'is_before_inclusive', 'is_after_inclusive' ) );
		$text        = array_merge( $equal, array( 'contains', 'not_contain' ) );
		$field       = static function ( $key, $label, $type, $extra = array() ) {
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
		$query       = static function ( $key, $label, $object, $args = array() ) use ( $field ) {
			return $field(
				$key,
				$label,
				'autocomplete',
				array(
					'autocomplete' => array(
						'object' => $object,
						'query'  => $args,
					),
				)
			);
		};
		$roles       = array();
		foreach ( wp_roles()->roles as $slug => $role ) {
			$roles[ $slug ] = translate_user_role( $role['name'] );
		}
		$weekdays   = $options(
			array(
				'monday'    => __( 'Monday', 'openbuilder' ),
				'tuesday'   => __( 'Tuesday', 'openbuilder' ),
				'wednesday' => __( 'Wednesday', 'openbuilder' ),
				'thursday'  => __( 'Thursday', 'openbuilder' ),
				'friday'    => __( 'Friday', 'openbuilder' ),
				'saturday'  => __( 'Saturday', 'openbuilder' ),
				'sunday'    => __( 'Sunday', 'openbuilder' ),
			)
		);
		$conditions = array();
		$add        = static function ( $name, $label, $group, $compare, $fields ) use ( &$conditions, $comparators, $options ) {
			$conditions[] = array(
				'name'        => $name,
				'label'       => $label,
				'group'       => $group,
				'comparators' => $options( array_intersect_key( $comparators, array_flip( $compare ) ) ),
				'fields'      => $fields,
			);
		};
		$add(
			'page_title',
			__( 'Page Title', 'openbuilder' ),
			'page',
			$equal,
			array(
				$query(
					'titles',
					__( 'Pages', 'openbuilder' ),
					'post',
					array(
						'post_type'   => 'page',
						'post_status' => 'publish',
					)
				),
			)
		);
		$add(
			'post_title',
			__( 'Post Title', 'openbuilder' ),
			'post',
			$equal,
			array(
				$query(
					'titles',
					__( 'Posts', 'openbuilder' ),
					'post',
					array(
						'post_type'   => 'post',
						'post_status' => 'publish',
					)
				),
			)
		);
		$add(
			'page_parent',
			__( 'Page Parent', 'openbuilder' ),
			'page',
			$lists,
			array(
				$query(
					'pages',
					__( 'Pages', 'openbuilder' ),
					'post',
					array(
						'post_type'   => 'page',
						'post_status' => 'publish',
					)
				),
			)
		);
		$authors = array( $query( 'authors', __( 'Authors', 'openbuilder' ), 'author' ) );
		$add( 'page_author', __( 'Page Author', 'openbuilder' ), 'page', $equal, $authors );
		$add( 'post_author', __( 'Post Author', 'openbuilder' ), 'post', $equal, $authors );
		$categories = array( $query( 'categories', __( 'Categories', 'openbuilder' ), 'tax', array( 'taxonomy' => 'category' ) ) );
		$tags       = array( $query( 'tags', __( 'Tags', 'openbuilder' ), 'tax', array( 'taxonomy' => 'post_tag' ) ) );
		$add( 'in_categories', __( 'In Categories', 'openbuilder' ), 'post', $equal, $categories );
		$add( 'in_tags', __( 'In Tags', 'openbuilder' ), 'post', $equal, $tags );
		$date = array( $field( 'date', __( 'Date (MM-DD-YYYY)', 'openbuilder' ), 'date' ) );
		$add( 'date_of_modification', __( 'Date Modified', 'openbuilder' ), 'post', $dates, $date );
		$add( 'date_of_publish', __( 'Date of Publish', 'openbuilder' ), 'post', $dates, $date );
		$add( 'number_of_comments', __( 'Number of Comments', 'openbuilder' ), 'post', array_merge( $equal, array( 'is_less_than_inclusive', 'is_greater_than_inclusive' ) ), array( $field( 'number_of_comments', __( 'Number of Comments', 'openbuilder' ), 'number' ) ) );
		$add(
			'featured_image',
			__( 'Featured Image', 'openbuilder' ),
			'post',
			array( 'is' ),
			array(
				$field(
					'status',
					__( 'Status', 'openbuilder' ),
					'select',
					array(
						'options' => $options(
							array(
								'set'     => __( 'Set', 'openbuilder' ),
								'not_set' => __( 'Not set', 'openbuilder' ),
							)
						),
					)
				),
			)
		);
		$add(
			'login_status',
			__( 'Login Status', 'openbuilder' ),
			'user',
			array( 'is' ),
			array(
				$field(
					'status',
					__( 'Status', 'openbuilder' ),
					'select',
					array(
						'options' => $options(
							array(
								'logged_in'  => __( 'Logged in', 'openbuilder' ),
								'logged_out' => __( 'Logged out', 'openbuilder' ),
							)
						),
					)
				),
			)
		);
		$add( 'user_role', __( 'Role', 'openbuilder' ), 'user', $lists, array( $field( 'roles', __( 'Roles', 'openbuilder' ), 'multi-select', array( 'options' => $options( $roles ) ) ) ) );
		$add( 'user_registration_date', __( 'Registration Date', 'openbuilder' ), 'user', $dates, $date );
		$add( 'day_of_the_week', __( 'Day of the week', 'openbuilder' ), 'date', $lists, array( $field( 'days', __( 'Days', 'openbuilder' ), 'multi-select', array( 'options' => $weekdays ) ) ) );
		$add( 'time_of_the_day', __( 'Time of the day', 'openbuilder' ), 'date', $dates, array( $field( 'time', __( 'Time (UTC)', 'openbuilder' ), 'time' ) ) );
		$add( 'current_date', __( 'Current Date (UTC)', 'openbuilder' ), 'date', $dates, $date );
		$add( 'archive_of_categories', __( 'Of Categories', 'openbuilder' ), 'archive', $equal, $categories );
		$add( 'archive_of_tags', __( 'Of Tags', 'openbuilder' ), 'archive', $equal, $tags );
		$add( 'archive_of_authors', __( 'Of Authors', 'openbuilder' ), 'archive', $equal, $authors );
		$add( 'from_url', __( 'From URL', 'openbuilder' ), 'other', $text, array( $field( 'from_url', __( 'URL', 'openbuilder' ), 'text' ) ) );
		$dynamic_options = $this->dynamic_tag_options();
		$add(
			'dynamic_tags',
			__( 'Dynamic Tags', 'openbuilder' ),
			'other',
			array_merge( $text, array( 'is_empty', 'is_not_empty' ) ),
			array(
				$field( 'dynamic_tag', __( 'Dynamic tag or custom field', 'openbuilder' ), 'select', array( 'options' => $dynamic_options ) ),
				$field( 'dynamic_tag_value', __( 'Value', 'openbuilder' ), 'text', array( 'optionalWhen' => array( 'is_empty', 'is_not_empty' ) ) ),
			)
		);
		// OpenBuilder additions (ob_ prefix): rules Pro ignores.
		$conditions = array_merge( $conditions, Ob_Conditions::schema() );
		// Term pickers search lazily through openbuilder_query_search; the
		// endpoint answers term_id when the autocomplete names a taxonomy.
		$group_labels = array(
			'page'    => __( 'Page', 'openbuilder' ),
			'post'    => __( 'Post', 'openbuilder' ),
			'archive' => __( 'Archive', 'openbuilder' ),
			'user'    => __( 'User', 'openbuilder' ),
			'date'    => __( 'Date', 'openbuilder' ),
			'other'   => __( 'Other', 'openbuilder' ),
		);
		foreach ( Ob_Conditions::groups() as $value => $label ) {
			$group_labels[ $value ] = $label;
		}
		$known_groups = array_keys( $group_labels );
		$registered   = \OpenBuilder\Compat\ProHooks::display_conditions();
		if ( $registered ) {
			// Rules and groups that add-ons registered; "other" stays where it is.
			$extra      = $registered->get_editor_schema();
			$conditions = array_merge( $conditions, $extra['conditions'] );
			foreach ( $extra['groups'] as $group ) {
				if ( ! in_array( $group['value'], $known_groups, true ) ) {
					$group_labels[ $group['value'] ] = $group['label'];
				}
			}
			// Pro lists "other" last.
			if ( isset( $group_labels['other'] ) ) {
				$other = $group_labels['other'];
				unset( $group_labels['other'] );
				$group_labels['other'] = $other;
			}
		}
		return array(
			'conditions' => $conditions,
			'groups'     => $options( $group_labels ),
			'roles'      => $options( $roles ),
			'weekdays'   => $weekdays,
			'formats'    => array(
				'date'     => 'm-d-Y',
				'time'     => 'H:i',
				'datetime' => 'm-d-Y H:i',
			),
		);
	}

	/**
	 * Decodes the saved rules into OR groups of AND rules.
	 *
	 * @param mixed $value Saved setting.
	 * @return array
	 */
	public static function parse( $value ) {
		if ( empty( $value ) || ! is_array( $value ) || ! isset( $value[0] ) || ! is_string( $value[0] ) ) {
			return array();
		}

		$json = $value[0];

		$groups = json_decode( $json, true );
		if ( empty( $groups ) || ! is_array( $groups ) ) {
			return array();
		}

		// Older data: one flat list of rules forms a single AND group.
		foreach ( $groups as $rule ) {
			if ( ! is_array( $rule ) || ! isset( $rule['condition'] ) ) {
				return $groups;
			}
		}

		return array( $groups );
	}

	/**
	 * Hides the element (and its children) when its rules fail.
	 *
	 * @param \Elementor\Element_Base $element Element.
	 */
	public function before_render( $element ) {
		if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
			return;
		}

		$settings = $element->get_settings_for_display();
		$groups   = self::parse( isset( $settings[ self::SETTING ] ) ? $settings[ self::SETTING ] : null );
		if ( empty( $groups ) ) {
			return;
		}

		if ( null === $this->checker ) {
			$this->checker = new Display_Conditions_Checker();
		}

		if ( $this->checker->check_groups( $groups ) ) {
			return;
		}

		add_filter( 'elementor/element/get_child_type', '__return_false' );
		add_filter( 'elementor/frontend/' . $element->get_type() . '/should_render', '__return_false' );

		$this->hidden[] = $element->get_id();
	}

	/**
	 * Restores rendering after a hidden element.
	 *
	 * @param \Elementor\Element_Base $element Element.
	 */
	public function after_render( $element ) {
		if ( ! in_array( $element->get_id(), $this->hidden, true ) ) {
			return;
		}

		remove_filter( 'elementor/element/get_child_type', '__return_false' );
		remove_filter( 'elementor/frontend/' . $element->get_type() . '/should_render', '__return_false' );
	}

	/**
	 * Elements with rules must not be served from the element cache.
	 *
	 * @param bool  $is_dynamic Whether the element is dynamic.
	 * @param array $raw_data   Element data.
	 * @return bool
	 */
	public function is_dynamic_content( $is_dynamic, $raw_data ) {
		if ( ! empty( $raw_data['settings'][ self::SETTING ] ) ) {
			return true;
		}
		return $is_dynamic;
	}
}
