<?php
/**
 * Loop item template.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Loop;

use Elementor\Controls_Manager;
use Elementor\Core\Base\Document;
use OpenBuilder\ThemeBuilder\Documents\Theme_Document;
use OpenBuilder\Widgets\Loop\Css\Loop_Css;
use OpenBuilder\Widgets\Loop\Css\Loop_Css_Preview;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The master item that loop widgets print once per post (or term). Saved as
 * the `loop-item` template type; `_elementor_source` keeps what it lists.
 */
class Loop_Document extends Theme_Document {

	const PREVIEW_TYPE = 'preview_type';
	const PREVIEW_ID   = 'preview_id';

	/**
	 * Widgets that make no sense inside an item.
	 */
	const HIDDEN_WIDGETS = array( 'loop-grid', 'loop-carousel', 'woocommerce-product-data-tabs' );

	/**
	 * Widgets offered first for post items.
	 */
	const RECOMMENDED_WIDGETS = array( 'theme-post-title', 'theme-post-excerpt', 'theme-post-featured-image', 'theme-post-content', 'post-info' );

	/**
	 * {@inheritdoc}
	 */
	public static function get_type() {
		return Loop_Builder::TEMPLATE_TYPE;
	}

	/**
	 * {@inheritdoc}
	 */
	public static function get_title() {
		return __( 'Loop Item', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public static function get_plural_title() {
		return __( 'Loop Items', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public static function get_properties() {
		$properties                       = parent::get_properties();
		$properties['support_conditions'] = false;
		return $properties;
	}

	/**
	 * Keeps the source type in its meta.
	 *
	 * @param array $data Document data.
	 * @return bool
	 */
	public function save( $data ) {
		if ( isset( $data['settings']['source'] ) ) {
			update_post_meta( $this->get_main_id(), '_elementor_source', sanitize_key( $data['settings']['source'] ) );
		}
		return parent::save( $data );
	}

	/**
	 * Id of the post or term the item is printed for.
	 *
	 * @return int
	 */
	private function get_data_id() {
		global $wp_query;
		if ( ! empty( $wp_query->is_loop_taxonomy ) ) {
			return isset( $wp_query->loop_term->term_id ) ? (int) $wp_query->loop_term->term_id : 0;
		}
		return get_the_ID();
	}

	/**
	 * Wrapper attributes: the item classes and the post classes of the
	 * printed post. Location classes do not apply to items.
	 *
	 * @return array
	 */
	public function get_container_attributes() {
		$attributes = Document::get_container_attributes();
		$id         = $this->get_data_id();

		$attributes['class'] .= ' e-loop-item';
		$attributes['class'] .= ' e-loop-item-' . $id;
		$attributes['class'] .= ' ' . esc_attr( implode( ' ', get_post_class( array(), $id ) ) );

		$attributes['data-custom-edit-handle'] = true;

		return $attributes;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_initial_config() {
		$config = parent::get_initial_config();

		if ( 'post' === Loop_Builder::source_type( $this->get_main_id() ) ) {
			foreach ( self::RECOMMENDED_WIDGETS as $name ) {
				$config['panel']['widgets_settings'][ $name ] = array(
					'categories'    => array( 'recommended' ),
					'show_in_panel' => true,
				);
			}
		}

		$config['panel']['widgets_settings']['container'] = array( 'categories' => array( 'layout' ) );

		foreach ( self::HIDDEN_WIDGETS as $name ) {
			$config['panel']['widgets_settings'][ $name ] = array( 'show_in_panel' => false );
		}

		$config['container_attributes'] = $this->get_container_attributes();

		return $config;
	}

	/**
	 * {@inheritdoc}
	 */
	public static function get_site_editor_config() {
		$config                   = parent::get_site_editor_config();
		$config['show_instances'] = false;
		return $config;
	}

	/**
	 * Items have no location.
	 *
	 * @return string
	 */
	public function get_location_label() {
		return '';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_css_wrapper_selector() {
		return '.e-loop-item-' . $this->get_main_id();
	}

	/**
	 * Preview as one post of each public post type.
	 *
	 * @return array
	 */
	public static function get_preview_as_options() {
		$options = array();
		foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $type => $object ) {
			if ( 'attachment' === $type || 'elementor_library' === $type ) {
				continue;
			}
			$options[ 'single/' . $type ] = $object->labels->singular_name;
		}

		return array(
			'single' => array(
				'label'   => __( 'Single', 'openbuilder' ),
				'options' => $options,
			),
		);
	}

	/**
	 * The item wrapper is always a `div`.
	 *
	 * @return false
	 */
	public function get_wrapper_tags() {
		return false;
	}

	/**
	 * Prints an empty, editable item in the editor.
	 *
	 * @param array|null $elements_data Elements.
	 */
	public function print_elements_with_wrapper( $elements_data = null ) {
		if ( isset( $elements_data['empty_loop_template'] ) ) {
			$id = (int) $elements_data['empty_loop_template_id'];
			?>
			<div data-elementor-type="<?php echo esc_attr( static::get_type() ); ?>" data-elementor-post-type="<?php echo esc_attr( $this->get_post()->post_type ); ?>" data-elementor-id="<?php echo esc_attr( $id ); ?>" class="elementor elementor-<?php echo esc_attr( $id ); ?> elementor-edit-area elementor-edit-mode elementor-edit-area-active e-loop-first-edit" data-elementor-title="<?php echo esc_attr( ucfirst( static::get_type() ) ); ?>">
				<div class="elementor-section-wrap ui-sortable"></div>
			</div>
			<?php
			return;
		}
		parent::print_elements_with_wrapper( $elements_data );
	}

	/**
	 * Item markup. The template CSS is printed inline once, before the first
	 * item, instead of in the page head.
	 *
	 * @param bool $with_css Unused.
	 * @return string
	 */
	public function get_content( $with_css = false ) {
		if ( ! Loop_Context::enter_template( $this->get_main_id() ) ) {
			return '';
		}
		$plugin    = \Elementor\Plugin::$instance;
		$edit_mode = $plugin->editor->is_edit_mode();
		$state     = Loop_Context::capture_postdata();
		$current   = $plugin->documents->get_current();
		$switch    = $current && self::get_type() !== $current::get_type();

		if ( $switch ) {
			$plugin->documents->switch_to_document( $this );
		}

		add_filter( 'elementor/frontend/builder_content/before_print_css', array( $this, 'no_inline_css' ) );
		try {
			$css = $this->is_autosave() ? Loop_Css_Preview::create( $this->post->ID ) : Loop_Css::create( $this->post->ID );
			$css->print_all_css( $this->post->ID );

			$plugin->editor->set_edit_mode( false );
			return parent::get_content();
		} finally {
			remove_filter( 'elementor/frontend/builder_content/before_print_css', array( $this, 'no_inline_css' ) );
			$plugin->editor->set_edit_mode( $edit_mode );
			if ( $switch ) {
				$plugin->documents->restore_document();
			}
			Loop_Context::restore_postdata( $state );
			Loop_Context::leave_template();
		}
	}

	/**
	 * `elementor/frontend/builder_content/before_print_css`: the loop prints the CSS itself.
	 *
	 * @return bool
	 */
	public function no_inline_css() {
		return false;
	}

	/**
	 * {@inheritdoc}
	 */
	protected function register_controls() {
		parent::register_controls();

		$this->update_preview_controls();
		$this->add_width_control();
		$this->add_query_section();

		\Elementor\Plugin::$instance->controls_manager->add_custom_css_controls( $this );
	}

	/**
	 * Preview defaults: the newest post of the source type, or a term.
	 */
	private function update_preview_controls() {
		$source = Loop_Builder::source_type( $this->get_main_id() );

		if ( Taxonomy\Taxonomy_Loop_Provider::is_source_type_taxonomy( $source ) ) {
			$taxonomy = Taxonomy\Taxonomy_Loop_Provider::get_default_source_type( $source );
			$prefix   = $source . '/';
			$options  = array();
			foreach ( Taxonomy\Taxonomy_Loop_Provider::get_supported_cpts( str_replace( '_taxonomy', '', $source ) ) as $post_type ) {
				foreach ( get_object_taxonomies( $post_type, 'objects' ) as $name => $object ) {
					if ( $object->public && $object->show_ui ) {
						$options[ $prefix . $name ] = $object->label;
					}
				}
			}
			$this->update_control(
				self::PREVIEW_TYPE,
				array(
					'default' => $prefix . $taxonomy,
					'groups'  => array(
						'archive' => array(
							'label'   => __( 'Archive', 'openbuilder' ),
							'options' => $options,
						),
					),
				)
			);
			$terms = get_terms(
				array(
					'taxonomy'   => $taxonomy,
					'hide_empty' => false,
					'number'     => 1,
				)
			);
			if ( is_array( $terms ) && $terms ) {
				$this->update_control( self::PREVIEW_ID, array( 'default' => $terms[0]->term_id ) );
			}
			return;
		}

		$this->update_control( self::PREVIEW_TYPE, array( 'default' => 'single/' . $source ) );

		$latest = get_posts(
			array(
				'posts_per_page' => 1,
				'post_type'      => $source,
			)
		);
		if ( $latest ) {
			$this->update_control( self::PREVIEW_ID, array( 'default' => $latest[0]->ID ) );
		}
	}

	/**
	 * Width of the item while it is edited.
	 */
	private function add_width_control() {
		$this->start_injection(
			array(
				'type' => 'section',
				'at'   => 'start',
				'of'   => 'preview_settings',
			)
		);

		$this->add_responsive_control(
			'preview_width',
			array(
				'label'      => __( 'Width', 'openbuilder' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
				'range'      => array(
					'px'  => array(
						'min' => 200,
						'max' => 1140,
					),
					'em'  => array(
						'min' => 20,
						'max' => 100,
					),
					'rem' => array(
						'min' => 20,
						'max' => 100,
					),
				),
				'selectors'  => array( '{{WRAPPER}}' => '--preview-width: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->end_injection();
	}

	/**
	 * What the item lists: posts or the terms of a post type.
	 */
	private function add_query_section() {
		$this->start_controls_section(
			'_section_query',
			array(
				'label' => __( 'Query', 'openbuilder' ),
				'tab'   => Controls_Manager::TAB_SETTINGS,
			)
		);

		$this->add_control(
			'source',
			array(
				'label'        => __( 'Source Type', 'openbuilder' ),
				'type'         => Controls_Manager::SELECT,
				'options'      => array(
					'post'          => __( 'Posts', 'openbuilder' ),
					'post_taxonomy' => __( 'Post Taxonomy', 'openbuilder' ),
				),
				'default'      => Loop_Builder::source_type( $this->get_main_id() ),
				'prefix_class' => 'elementor-view-',
			)
		);

		// Premium callbacks run first; the WooCommerce sources below are added to whatever they leave.
		\OpenBuilder\Compat\ProHooks::fire( 'elementor-pro/modules/loop-builder/documents/loop/query_settings', $this );

		/**
		 * Fires after the source control of a loop template.
		 *
		 * @param Loop_Document $document Document whose controls are being registered.
		 */
		do_action( 'openbuilder/loop/document/query_settings', $this );

		$this->add_control(
			'query_source_description',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => __( 'The source decides which widgets and dynamic tags the item can use. Save and reload the editor after changing it.', 'openbuilder' ),
				'content_classes' => 'elementor-descriptor',
			)
		);

		$this->end_controls_section();
	}
}
