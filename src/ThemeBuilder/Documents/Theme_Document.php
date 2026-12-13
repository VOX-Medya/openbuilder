<?php
/**
 * Base class for theme templates.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\ThemeBuilder\Documents;

use Elementor\Controls_Manager;
use Elementor\Modules\Library\Documents\Library_Document;
use Elementor\TemplateLibrary\Source_Local;
use Elementor\Utils;
use OpenBuilder\ThemeBuilder\Module;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A template that prints in a theme location (header, footer, single, archive...).
 *
 * The document type names, the `_elementor_location` meta and the wrapper markup
 * follow the format of templates saved on existing sites.
 */
abstract class Theme_Document extends Library_Document {

	const LOCATION_META_KEY = '_elementor_location';

	/**
	 * Kit export group: theme templates travel apart from saved site templates.
	 */
	const EXPORT_GROUP = 'theme-builder';

	/**
	 * {@inheritdoc}
	 */
	public static function get_properties() {
		$properties                       = parent::get_properties();
		$properties['admin_tab_group']    = Module::ADMIN_LIBRARY_TAB_GROUP;
		$properties['support_kit']        = true;
		$properties['support_conditions'] = true;
		return $properties;
	}

	/**
	 * Admin URL that creates a new template of this type.
	 *
	 * @return string
	 */
	public static function get_create_url() {
		$base = \Elementor\Plugin::$instance->documents->get_create_new_post_url( Source_Local::CPT );
		return add_query_arg( array( 'template_type' => static::get_type() ), $base );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return static::get_type();
	}

	/**
	 * Default wrapper tag when the template has no choice saved.
	 *
	 * @return string
	 */
	protected function get_default_wrapping_html_tag() {
		return 'div';
	}

	/**
	 * Tags the template may use instead of `div`.
	 *
	 * @return string[]
	 */
	public function get_wrapper_tags() {
		return array( 'main', 'article', 'header', 'footer', 'section', 'aside', 'nav' );
	}

	/**
	 * Location label for the template list, with an "Unsupported" note when needed.
	 *
	 * @return string
	 */
	public function get_location_label() {
		$location   = $this->get_location();
		$settings   = Module::instance()->get_locations_manager()->get_location( $location );
		$is_section = 'section' === $this->get_name();
		$label      = '';

		if ( $location && $is_section ) {
			$label .= isset( $settings['label'] ) ? $settings['label'] : $location;
		}

		$supported = true;
		if ( $is_section ) {
			$supported = ! ( $location && ! $settings );
		} elseif ( ! $location || ! $settings ) {
			$supported = false;
		}

		if ( ! $supported ) {
			$label .= ' (' . __( 'Unsupported', 'openbuilder' ) . ')';
		}

		return $label;
	}

	/**
	 * Runs before the content renders: switches to the preview query in the editor.
	 */
	public function before_get_content() {
		Module::instance()->get_preview()->switch_to_preview_query();
	}

	/**
	 * Restores the main query.
	 */
	public function after_get_content() {
		Module::instance()->get_preview()->restore_current_query();
	}

	/**
	 * {@inheritdoc}
	 *
	 * @param bool $with_css Whether to inline CSS.
	 */
	public function get_content( $with_css = false ) {
		$this->before_get_content();
		$content = parent::get_content( $with_css );
		$this->after_get_content();
		return $content;
	}

	/**
	 * Prints the template in its location.
	 */
	public function print_content() {
		$plugin = \Elementor\Plugin::$instance;
		if ( $plugin->preview->is_preview_mode( $this->get_main_id() ) ) {
			echo $plugin->preview->builder_wrapper( '' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor builds this markup.
		} else {
			echo $this->get_content(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor builds this markup.
		}
	}

	/**
	 * Default for "Preview dynamic content as".
	 *
	 * @return string
	 */
	public static function get_preview_as_default() {
		return '';
	}

	/**
	 * Options for "Preview dynamic content as".
	 *
	 * @return array
	 */
	public static function get_preview_as_options() {
		return array();
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_container_attributes() {
		$attributes = parent::get_container_attributes();
		$location   = Module::instance()->get_locations_manager()->get_current_location();
		if ( $location ) {
			$attributes['class'] .= ' elementor-location-' . $location;
		}
		return $attributes;
	}

	/**
	 * {@inheritdoc}
	 *
	 * @param array|null $elements_data Elements.
	 */
	public function print_elements_with_wrapper( $elements_data = null ) {
		$settings    = $this->get_settings_for_display();
		$wrapper_tag = 'div';

		if ( $this->get_wrapper_tags() ) {
			$saved       = isset( $settings['content_wrapper_html_tag'] ) ? $settings['content_wrapper_html_tag'] : $this->get_default_wrapping_html_tag();
			$wrapper_tag = Utils::validate_html_tag( $saved );
		}

		if ( ! $elements_data ) {
			$elements_data = $this->get_elements_data();
		}
		?>
		<<?php Utils::print_validated_html_tag( $wrapper_tag ); ?> <?php Utils::print_html_attributes( $this->get_container_attributes() ); ?>>
			<?php $this->print_elements( $elements_data ); ?>
		</<?php Utils::print_validated_html_tag( $wrapper_tag ); ?>>
		<?php
	}

	/**
	 * {@inheritdoc}
	 *
	 * @param array|null $data              Data.
	 * @param bool       $with_html_content Whether to include rendered HTML.
	 */
	public function get_elements_raw_data( $data = null, $with_html_content = false ) {
		Module::instance()->get_preview()->switch_to_preview_query();
		$editor_data = parent::get_elements_raw_data( $data, $with_html_content );
		Module::instance()->get_preview()->restore_current_query();
		return $editor_data;
	}

	/**
	 * {@inheritdoc}
	 *
	 * @param array $data Element data.
	 */
	public function render_element( $data ) {
		Module::instance()->get_preview()->switch_to_preview_query();
		$html = parent::render_element( $data );
		Module::instance()->get_preview()->restore_current_query();
		return $html;
	}

	/**
	 * Query used to preview dynamic content in the editor.
	 *
	 * @return array
	 */
	public function get_preview_as_query_args() {
		$preview_id                     = (int) $this->get_settings( 'preview_id' );
		list( $category, $object_type ) = array_pad( explode( '/', (string) $this->get_settings( 'preview_type' ) ), 2, '' );
		$query_args                     = array();

		switch ( $category ) {
			case 'archive':
				if ( 'author' === $object_type ) {
					$query_args = array( 'author' => $preview_id ? $preview_id : get_current_user_id() );
				} elseif ( 'date' === $object_type ) {
					$query_args = array( 'year' => gmdate( 'Y' ) );
				} elseif ( 'recent_posts' === $object_type ) {
					$query_args = array( 'post_type' => 'post' );
				}
				break;
			case 'search':
				$query_args = array( 's' => (string) $this->get_settings( 'preview_search_term' ) );
				break;
			case 'taxonomy':
			case 'post_taxonomy':
				$term = $preview_id ? get_term( $preview_id ) : null;
				if ( ! $term ) {
					$terms = get_terms( array( 'taxonomy' => $object_type ) );
					$term  = is_array( $terms ) ? reset( $terms ) : null;
				}
				if ( $term && ! is_wp_error( $term ) ) {
					$query_args = array(
						'tax_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_query_tax_query
							array(
								'taxonomy' => $term->taxonomy,
								'terms'    => array( $term->term_id ),
								'field'    => 'id',
							),
						),
					);
				}
				break;
			case 'page':
				if ( 'front' === $object_type ) {
					$query_args = array(
						'p'         => get_option( 'page_on_front' ),
						'post_type' => 'page',
					);
				} elseif ( '404' === $object_type ) {
					$query_args = array( 'p' => -1 );
				}
				break;
			case 'post_type_archive':
				if ( post_type_exists( $object_type ) ) {
					$query_args = array( 'post_type' => $object_type );
				}
				break;
			case 'single':
				$query_args = array(
					'post_type' => $object_type,
					'p'         => $preview_id,
				);
				break;
		}

		if ( empty( $query_args ) ) {
			$query_args = array(
				'p'         => $this->get_main_id(),
				'post_type' => $this->get_main_post()->post_type,
			);
		}

		return $query_args;
	}

	/**
	 * Adjusts the switched query for "recent posts" previews.
	 */
	public function after_preview_switch_to_query() {
		global $wp_query;
		if ( 'archive/recent_posts' === $this->get_settings( 'preview_type' ) ) {
			$wp_query->is_archive = true; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		}
	}

	/**
	 * Location where this template prints.
	 *
	 * @return string
	 */
	public function get_location() {
		$value = self::get_property( 'location' );
		if ( ! $value ) {
			$value = $this->get_main_meta( self::LOCATION_META_KEY );
		}
		return (string) $value;
	}

	/**
	 * {@inheritdoc}
	 */
	protected function register_controls() {
		parent::register_controls();

		$this->start_controls_section(
			'preview_settings',
			array(
				'label' => __( 'Preview Settings', 'openbuilder' ),
				'tab'   => Controls_Manager::TAB_SETTINGS,
			)
		);

		$this->add_control(
			'preview_type',
			array(
				'label'       => __( 'Preview Dynamic Content as', 'openbuilder' ),
				'label_block' => true,
				'type'        => Controls_Manager::SELECT,
				'default'     => $this::get_preview_as_default(),
				'groups'      => $this::get_preview_as_options(),
				'export'      => false,
			)
		);

		// With the query control (module "widgets") the preview item is searched by name; without it the ID is typed.
		$picker = class_exists( '\\OpenBuilder\\Widgets\\Site\\Query\\Query_Control' ) && \Elementor\Plugin::$instance->controls_manager->get_control( 'query' );
		$this->add_control(
			'preview_id',
			array_merge(
				array(
					'label'       => $picker ? __( 'Search & Select', 'openbuilder' ) : __( 'Preview ID', 'openbuilder' ),
					'type'        => $picker ? 'query' : Controls_Manager::NUMBER,
					'label_block' => true,
					'export'      => false,
					'condition'   => array( 'preview_type!' => array( '', 'search' ) ),
				),
				$picker ? array(
					'options'      => array(),
					'autocomplete' => array( 'object' => 'ob_preview' ),
				) : array()
			)
		);

		$this->add_control(
			'preview_search_term',
			array(
				'label'     => __( 'Search Term', 'openbuilder' ),
				'export'    => false,
				'condition' => array( 'preview_type' => 'search' ),
			)
		);

		$this->add_control(
			'apply_preview',
			array(
				'type'        => Controls_Manager::BUTTON,
				'label'       => __( 'Apply & Preview', 'openbuilder' ),
				'label_block' => true,
				'show_label'  => false,
				'text'        => __( 'Apply & Preview', 'openbuilder' ),
				'event'       => 'elementorThemeBuilder:ApplyPreview',
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'ob_conditions_section',
			array(
				'label' => __( 'Display Conditions', 'openbuilder' ),
				'tab'   => Controls_Manager::TAB_SETTINGS,
			)
		);

		$this->add_control(
			'ob_conditions_button',
			array(
				'type'        => Controls_Manager::BUTTON,
				'label'       => __( 'Where this template shows', 'openbuilder' ),
				'text'        => __( 'Edit conditions', 'openbuilder' ),
				'event'       => 'openbuilder:conditions:open',
				'label_block' => true,
			)
		);

		$this->end_controls_section();

		$wrapper_tags = $this->get_wrapper_tags();
		if ( $wrapper_tags ) {
			array_unshift( $wrapper_tags, 'div' );
			$this->start_injection(
				array(
					'of'       => 'post_status',
					'fallback' => array( 'of' => 'post_title' ),
				)
			);
			$this->add_control(
				'content_wrapper_html_tag',
				array(
					'label'   => __( 'HTML Tag', 'openbuilder' ),
					'type'    => Controls_Manager::SELECT,
					'default' => $this->get_default_wrapping_html_tag(),
					'options' => array_combine( $wrapper_tags, $wrapper_tags ),
				)
			);
			$this->end_injection();
		}
	}
}
