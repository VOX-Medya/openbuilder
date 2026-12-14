<?php
/**
 * Global widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Forms;

use Elementor\Widget_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders a saved `global` element from its `widget` library template: the
 * settings of the template win over the page copy, so editing the template
 * updates every page that uses it.
 */
class Global_Widget extends Widget_Base {

	/**
	 * Template content (first element), when the template could be read.
	 *
	 * @var array|null
	 */
	private $template = null;

	/**
	 * Widget type the template holds.
	 *
	 * @var Widget_Base|null
	 */
	private $original_type = null;

	/**
	 * Element data with the template settings.
	 *
	 * @var array
	 */
	private $resolved = array();

	/**
	 * Widget instance that renders the content.
	 *
	 * @var Widget_Base|null
	 */
	private $original = null;

	/**
	 * Constructor.
	 *
	 * @param array      $data Element data.
	 * @param array|null $args Arguments.
	 */
	public function __construct( $data = array(), $args = null ) {
		if ( $data ) {
			if ( empty( $data['templateID'] ) || ! $this->load_template( $data ) ) {
				$this->resolve_type( $data );
			}
		}
		parent::__construct( $data, $args );
	}

	/**
	 * Reads the template and swaps in its settings.
	 *
	 * @param array $data Element data, updated in place.
	 * @return bool
	 */
	private function load_template( array &$data ) {
		$template = \Elementor\Plugin::$instance->templates_manager->get_template_data(
			array(
				'source'            => 'local',
				'template_id'       => $data['templateID'],
				'check_permissions' => false,
			)
		);
		if ( is_wp_error( $template ) || empty( $template['content'][0]['widgetType'] ) ) {
			return false;
		}

		$type = \Elementor\Plugin::$instance->widgets_manager->get_widget_types( $template['content'][0]['widgetType'] );
		if ( ! $type ) {
			return false;
		}

		$this->template = $template['content'][0];
		if ( empty( $data['draft'] ) ) {
			if ( empty( $data['originalWidgetType'] ) ) {
				$data['widgetType'] = $this->template['widgetType'];
			}
			// A draft or autosave save keeps the settings the page shows (its snapshot), like Pro: the
			// shared template only changes with a published or private save.
			if ( ! self::is_draft_or_autosave_process() ) {
				$data['settings'] = isset( $this->template['settings'] ) ? $this->template['settings'] : array();
			}
		}
		$this->original_type = $type;
		$this->resolved      = $data;
		return true;
	}

	/**
	 * Falls back to the widget type stored on the page copy.
	 *
	 * @param array $data Element data.
	 */
	private function resolve_type( array $data ) {
		$name = isset( $data['originalWidgetType'] ) ? $data['originalWidgetType'] : null;
		if ( ! $name && ! empty( $data['widgetType'] ) && 'global' !== $data['widgetType'] ) {
			$name = $data['widgetType'];
		}
		if ( ! $name ) {
			return;
		}
		$type = \Elementor\Plugin::$instance->widgets_manager->get_widget_types( $name );
		if ( $type ) {
			$this->original_type = $type;
			$this->resolved      = $data;
		}
	}

	/**
	 * Whether there is a widget to delegate to.
	 *
	 * @return bool
	 */
	private function can_resolve() {
		return ! $this->is_type_instance() && $this->original_type;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'global';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return esc_html__( 'Global', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function show_in_panel() {
		return false;
	}

	/**
	 * {@inheritdoc}
	 */
	public function has_widget_inner_wrapper(): bool {
		return ! \Elementor\Plugin::$instance->experiments->is_feature_active( 'e_optimized_markup' );
	}

	/**
	 * The widget that renders the content.
	 *
	 * @return Widget_Base|null
	 */
	public function get_original_element_instance() {
		if ( ! $this->can_resolve() ) {
			return null;
		}
		if ( ! $this->original ) {
			$class = $this->original_type->get_class_name();
			if ( $this->template && empty( $this->resolved['draft'] ) ) {
				$content = $this->template;
			} else {
				$content = $this->resolved;
				if ( $this->template ) {
					$content['widgetType'] = $this->template['widgetType'];
				}
			}
			$content['id']  = $this->get_id();
			$this->original = new $class( $content, $this->original_type->get_default_args() );
		}
		return $this->original;
	}

	/**
	 * Whether the editor is saving the page as a draft or an autosave.
	 *
	 * @return bool
	 */
	public static function is_draft_or_autosave_process() {
		$common = \Elementor\Plugin::$instance->common;
		if ( ! $common ) {
			return false;
		}
		$ajax = $common->get_component( 'ajax' );
		$call = $ajax ? $ajax->get_current_action_data() : null;
		if ( ! $call || ! isset( $call['action'] ) || 'save_builder' !== $call['action'] ) {
			return false;
		}
		$status = isset( $call['data']['status'] ) ? $call['data']['status'] : '';
		return in_array( $status, array( \Elementor\Core\Base\Document::STATUS_DRAFT, \Elementor\Core\Base\Document::STATUS_AUTOSAVE ), true );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_raw_data( $with_html_content = false ) {
		$raw               = parent::get_raw_data( $with_html_content );
		$raw['templateID'] = $this->get_data( 'templateID' );

		if ( self::is_draft_or_autosave_process() ) {
			// Keep the current snapshot, just mark it as a draft.
			$raw['draft'] = true;
			return $raw;
		}

		if ( $this->get_data( 'draft' ) ) {
			$raw['widgetType'] = $this->template ? $this->template['widgetType'] : ( isset( $this->resolved['originalWidgetType'] ) ? $this->resolved['originalWidgetType'] : $this->get_name() );
		} elseif ( apply_filters( 'elementor/element/should_render_shortcode', false ) ) {
			// Cached elements are rebuilt from this data: keep them global.
			$raw['widgetType'] = $this->get_name();
		}
		return $raw;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_unique_selector() {
		return '.elementor-global-' . $this->get_data( 'templateID' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_controls( $control_id = null ) {
		$original = $this->get_original_element_instance();
		if ( ! $original ) {
			return array();
		}
		return $original->get_controls( $control_id );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_script_depends() {
		$original = $this->get_original_element_instance();
		return $original ? $original->get_script_depends() : array();
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_style_depends() {
		$original = $this->get_original_element_instance();
		return $original ? $original->get_style_depends() : array();
	}

	/**
	 * {@inheritdoc}
	 */
	public function render_content() {
		$original = $this->get_original_element_instance();
		if ( $original ) {
			$original->render_content();
		}
	}

	/**
	 * {@inheritdoc}
	 */
	public function render_plain_content() {
		$original = $this->get_original_element_instance();
		if ( $original ) {
			$original->render_plain_content();
		}
	}

	/**
	 * Wrapper classes and widget type of the original widget.
	 */
	protected function add_render_attributes() {
		parent::add_render_attributes();

		$original = $this->get_original_element_instance();
		if ( ! $original ) {
			return;
		}

		$skin = $this->get_settings( '_skin' );
		$type = $original->get_data( 'widgetType' );

		$this->set_render_attribute( '_wrapper', 'data-widget_type', $type . '.' . ( $skin ? $skin : 'default' ) );
		$this->add_render_attribute(
			'_wrapper',
			array(
				'class' => array( 'elementor-global-' . $this->get_data( 'templateID' ), 'elementor-widget-' . $type ),
			)
		);
	}

	/**
	 * Export returns the template content.
	 *
	 * A kit that carries the global widgets too asks (the filter) for the link to be kept: the content is
	 * still the plain widget, so a site without the link shows the same thing, with `globalWidgetRef` naming
	 * the template the kit imports it as. The kit never carries a real `templateID`: on another site that
	 * ID would point at an unrelated post.
	 *
	 * @return array
	 */
	public function on_export() {
		$content = $this->template ? $this->template : $this->resolved;
		$id      = (int) $this->get_data( 'templateID' );
		if ( $id && is_array( $content ) && isset( $content['widgetType'] ) && 'global' !== $content['widgetType'] && apply_filters( 'openbuilder/global_widget/export_reference', false, $id ) ) {
			$content['id']              = $this->get_id();
			$content['globalWidgetRef'] = $id;
			unset( $content['templateID'], $content['originalWidgetType'] );
		}
		return $content;
	}
}
