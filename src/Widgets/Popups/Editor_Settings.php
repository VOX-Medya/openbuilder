<?php
/**
 * Popup display settings and conditions in the Elementor editor.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Popups;

use Elementor\Controls_Manager;
use Elementor\Repeater;
use OpenBuilder\ThemeBuilder\Module as ThemeBuilder;
use OpenBuilder\Widgets\Popups\Display_Settings\Timing;
use OpenBuilder\Widgets\Popups\Display_Settings\Triggers;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shows where and when a popup opens as panels in the popup's Settings tab.
 *
 * The values are not page settings: they live in `_elementor_conditions` and
 * `_elementor_popup_display_settings`, where saved popups keep them. While the
 * editor loads, they are merged into the page settings it reads; when the
 * editor saves, they are split out again and written to their own meta.
 */
class Editor_Settings {

	const TRIGGERS_PREFIX = 'ob_triggers__';
	const TIMING_PREFIX   = 'ob_timing__';
	const CONDITIONS      = 'ob_conditions';

	/**
	 * Whether this request may show or save the editor panels.
	 *
	 * @return bool
	 */
	public static function is_editor_request() {
		return is_admin() || \Elementor\Plugin::$instance->preview->is_preview_mode();
	}

	/**
	 * Whether this is the editor's save request.
	 *
	 * @return bool
	 */
	private static function is_editor_save() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Elementor checks the nonce of its own AJAX request.
		return wp_doing_ajax() && isset( $_POST['action'] ) && 'elementor_ajax' === $_POST['action'];
	}

	/**
	 * Adds the panels to a popup document.
	 *
	 * @param Document $document Popup.
	 */
	public static function register_controls( Document $document ) {
		if ( ! self::is_editor_request() ) {
			return;
		}

		self::register_conditions( $document );

		$document->start_controls_section(
			'ob_section_triggers',
			array(
				'label' => __( 'Open when', 'openbuilder' ),
				'tab'   => Controls_Manager::TAB_SETTINGS,
			)
		);
		self::mirror(
			$document,
			new Triggers(
				array(
					'id'       => 0,
					'settings' => array(),
				)
			),
			self::TRIGGERS_PREFIX
		);
		$document->end_controls_section();

		$document->start_controls_section(
			'ob_section_timing',
			array(
				'label' => __( 'Show only if', 'openbuilder' ),
				'tab'   => Controls_Manager::TAB_SETTINGS,
			)
		);
		self::mirror(
			$document,
			new Timing(
				array(
					'id'       => 0,
					'settings' => array(),
				)
			),
			self::TIMING_PREFIX
		);
		$document->end_controls_section();
	}

	/**
	 * Copies the rule controls into the document under a prefix.
	 *
	 * @param Document                  $document Popup.
	 * @param \Elementor\Controls_Stack $stack    Triggers or timing.
	 * @param string                    $prefix   Control ID prefix.
	 */
	private static function mirror( Document $document, $stack, $prefix ) {
		$keep = array( 'type', 'label', 'default', 'options', 'min', 'max', 'step', 'placeholder', 'multiple', 'picker_options', 'select2options', 'description' );

		foreach ( $stack->get_controls() as $name => $control ) {
			if ( in_array( $control['type'], array( Controls_Manager::SECTION, Controls_Manager::HIDDEN ), true ) ) {
				continue;
			}

			$args = array_intersect_key( $control, array_flip( $keep ) );
			if ( Controls_Manager::HEADING === $control['type'] ) {
				$args['separator'] = 'before';
			}
			if ( Controls_Manager::SWITCHER === $control['type'] ) {
				$args['label'] = __( 'On', 'openbuilder' );
			}
			if ( ! empty( $control['condition'] ) ) {
				$args['condition'] = array();
				foreach ( $control['condition'] as $key => $value ) {
					$args['condition'][ $prefix . $key ] = $value;
				}
			}
			$args['export'] = false;

			$document->add_control( $prefix . $name, $args );
		}
	}

	/**
	 * Conditions as a list of include/exclude rules.
	 *
	 * @param Document $document Popup.
	 */
	private static function register_conditions( Document $document ) {
		$document->start_controls_section(
			'ob_section_conditions',
			array(
				'label' => __( 'Show on', 'openbuilder' ),
				'tab'   => Controls_Manager::TAB_SETTINGS,
			)
		);

		$repeater = new Repeater();
		$repeater->add_control(
			'type',
			array(
				'label'   => __( 'Rule', 'openbuilder' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'include',
				'options' => array(
					'include' => __( 'Show on', 'openbuilder' ),
					'exclude' => __( 'Hide on', 'openbuilder' ),
				),
			)
		);
		$repeater->add_control(
			'condition',
			array(
				'label'   => __( 'Where', 'openbuilder' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'general',
				'options' => self::condition_options(),
			)
		);
		$repeater->add_control(
			'sub_id',
			array(
				'label'       => __( 'Only this ID', 'openbuilder' ),
				'type'        => Controls_Manager::TEXT,
				'description' => __( 'Optional post, term or author ID.', 'openbuilder' ),
				'condition'   => array( 'condition!' => array( 'general', 'singular', 'archive' ) ),
			)
		);

		$document->add_control(
			self::CONDITIONS,
			array(
				'label'       => __( 'Display conditions', 'openbuilder' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'default'     => array(),
				'title_field' => '{{{ type }}}: {{{ condition }}} {{{ sub_id }}}',
				'export'      => false,
			)
		);

		$document->end_controls_section();
	}

	/**
	 * "name/sub_name" => label for every registered condition.
	 *
	 * @return array<string, string>
	 */
	private static function condition_options() {
		$manager = ThemeBuilder::instance()->get_conditions_manager();
		$options = array();
		$general = $manager->get_condition( 'general' );
		if ( ! $general ) {
			return array( 'general' => __( 'Entire site', 'openbuilder' ) );
		}

		$options['general'] = $general->get_all_label();
		foreach ( $general->get_sub_conditions() as $top_name ) {
			$top = $manager->get_condition( $top_name );
			if ( ! $top ) {
				continue;
			}
			$options[ $top_name ] = $top->get_all_label();
			self::add_descendants( $manager, $top, $top_name, $options, 0 );
		}

		return $options;
	}

	/**
	 * Adds the conditions below a top level one.
	 *
	 * @param \OpenBuilder\ThemeBuilder\Conditions\ConditionsManager $manager  Conditions.
	 * @param \OpenBuilder\ThemeBuilder\Conditions\Condition         $parent   Parent.
	 * @param string                                                 $top_name Top level name.
	 * @param array                                                  $options  Options.
	 * @param int                                                    $depth    Nesting depth.
	 */
	private static function add_descendants( $manager, $parent, $top_name, array &$options, $depth ) {
		foreach ( $parent->get_sub_conditions() as $name ) {
			$condition = $manager->get_condition( $name );
			if ( ! $condition || isset( $options[ $top_name . '/' . $name ] ) ) {
				continue;
			}
			$options[ $top_name . '/' . $name ] = str_repeat( '— ', $depth + 1 ) . $condition->get_all_label();
			if ( $depth < 3 ) {
				self::add_descendants( $manager, $condition, $top_name, $options, $depth + 1 );
			}
		}
	}

	/**
	 * Values of the panels for a popup, from its meta.
	 *
	 * @param int $post_id Popup ID.
	 * @return array
	 */
	public static function stored_values( $post_id ) {
		$values = array();

		$display = get_post_meta( $post_id, Document::DISPLAY_SETTINGS_META_KEY, true );
		if ( is_array( $display ) ) {
			foreach ( array(
				'triggers' => self::TRIGGERS_PREFIX,
				'timing'   => self::TIMING_PREFIX,
			) as $group => $prefix ) {
				if ( ! empty( $display[ $group ] ) && is_array( $display[ $group ] ) ) {
					foreach ( $display[ $group ] as $key => $value ) {
						$values[ $prefix . $key ] = $value;
					}
				}
			}
		}

		$items      = array();
		$conditions = get_post_meta( $post_id, '_elementor_conditions', true );
		foreach ( is_array( $conditions ) ? $conditions : array() as $condition ) {
			list( $type, $name, $sub_name, $sub_id ) = array_pad( explode( '/', (string) $condition ), 4, '' );
			$items[]                                 = array(
				'_id'       => substr( md5( $condition ), 0, 7 ),
				'type'      => $type,
				'condition' => $sub_name ? $name . '/' . $sub_name : $name,
				'sub_id'    => $sub_id,
			);
		}
		$values[ self::CONDITIONS ] = $items;

		return $values;
	}

	/**
	 * Takes the panel values out of the settings the editor saves and stores
	 * them in their own meta.
	 *
	 * @param Document $document Popup (or its autosave).
	 * @param array    $settings Page settings being saved.
	 * @return array Settings without the panel values.
	 */
	public static function split_on_save( Document $document, array $settings ) {
		$display    = array(
			'triggers' => array(),
			'timing'   => array(),
		);
		$conditions = null;

		foreach ( $settings as $key => $value ) {
			if ( 0 === strpos( $key, self::TRIGGERS_PREFIX ) ) {
				$display['triggers'][ substr( $key, strlen( self::TRIGGERS_PREFIX ) ) ] = $value;
				unset( $settings[ $key ] );
			} elseif ( 0 === strpos( $key, self::TIMING_PREFIX ) ) {
				$display['timing'][ substr( $key, strlen( self::TIMING_PREFIX ) ) ] = $value;
				unset( $settings[ $key ] );
			} elseif ( self::CONDITIONS === $key ) {
				$conditions = is_array( $value ) ? $value : array();
				unset( $settings[ $key ] );
			}
		}

		if ( ! self::is_editor_save() || ! current_user_can( 'edit_post', $document->get_main_id() ) ) {
			return $settings;
		}

		$main = \Elementor\Plugin::$instance->documents->get( $document->get_main_id() );
		if ( $main instanceof Document ) {
			$main->save_display_settings_data( Module::sanitize_display_settings( $display ) );
		}

		$list = array();
		foreach ( (array) $conditions as $item ) {
			if ( empty( $item['condition'] ) ) {
				continue;
			}
			$parts  = explode( '/', sanitize_text_field( $item['condition'] ), 2 );
			$list[] = array(
				'type'     => isset( $item['type'] ) && 'exclude' === $item['type'] ? 'exclude' : 'include',
				'name'     => $parts[0],
				'sub_name' => isset( $parts[1] ) ? $parts[1] : '',
				'sub_id'   => isset( $item['sub_id'] ) && '' !== $item['sub_id'] && isset( $parts[1] ) ? (string) absint( $item['sub_id'] ) : '',
			);
		}
		ThemeBuilder::instance()->get_conditions_manager()->save_conditions( $document->get_main_id(), $list );

		return $settings;
	}
}
