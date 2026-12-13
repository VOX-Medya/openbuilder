<?php
/**
 * Saved template embedding: shortcode, Template widget and sidebar widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Library;

use Elementor\TemplateLibrary\Source_Local;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Keeps `[elementor-template id="…"]`, the `template` widget and the
 * `elementor-library` sidebar widget working with the same saved data.
 */
class Module {

	const SHORTCODE = 'elementor-template';

	/**
	 * Hooks into WordPress and Elementor.
	 */
	public function register() {
		add_shortcode( self::SHORTCODE, array( $this, 'shortcode' ) );
		add_action( 'elementor/widgets/register', array( $this, 'register_widgets' ) );
		add_action( 'widgets_init', array( $this, 'register_sidebar_widget' ) );
		add_filter( 'elementor/widgets/black_list', array( $this, 'hide_sidebar_widget_from_editor' ) );

		if ( is_admin() ) {
			add_filter( 'manage_' . Source_Local::CPT . '_posts_columns', array( $this, 'add_column' ) );
			add_action( 'manage_' . Source_Local::CPT . '_posts_custom_column', array( $this, 'render_column' ), 10, 2 );
		}
	}

	/**
	 * Renders a saved template.
	 *
	 * @param array|string $attributes Shortcode attributes.
	 * @return string
	 */
	public function shortcode( $attributes = array() ) {
		if ( ! is_array( $attributes ) || empty( $attributes['id'] ) ) {
			return '';
		}

		if ( ! Access::can_render( $attributes['id'] ) ) {
			return '';
		}

		/** Lets other code know a template is being rendered by shortcode. */
		do_action( 'elementor/shortcode/render', self::SHORTCODE, $attributes );

		$with_css = false;
		if ( isset( $attributes['css'] ) && 'false' !== $attributes['css'] ) {
			$with_css = (bool) $attributes['css'];
		}

		return \Elementor\Plugin::$instance->frontend->get_builder_content_for_display( $attributes['id'], $with_css );
	}

	/**
	 * Registers the Template widget.
	 *
	 * @param \Elementor\Widgets_Manager $widgets Widgets manager.
	 */
	public function register_widgets( $widgets ) {
		$widgets->register( new Widgets\Template() );
	}

	/**
	 * Registers the classic sidebar widget.
	 */
	public function register_sidebar_widget() {
		register_widget( Sidebar_Widget::class );
	}

	/**
	 * Keeps the sidebar widget out of the page editor's WordPress widget list.
	 *
	 * @param array $list Blocked widget classes.
	 * @return array
	 */
	public function hide_sidebar_widget_from_editor( $list ) {
		$list[] = Sidebar_Widget::class;
		return $list;
	}

	/**
	 * Adds the shortcode column to the template list.
	 *
	 * @param array $columns Columns.
	 * @return array
	 */
	public function add_column( $columns ) {
		$columns['shortcode'] = esc_html__( 'Shortcode', 'openbuilder' );
		return $columns;
	}

	/**
	 * Prints the copyable shortcode.
	 *
	 * @param string $column  Column.
	 * @param int    $post_id Template.
	 */
	public function render_column( $column, $post_id ) {
		if ( 'shortcode' !== $column ) {
			return;
		}

		if ( apply_filters( 'openbuilder/admin/is_screen', false ) ) {
			$shortcode = sprintf( '[%s id="%d"]', self::SHORTCODE, $post_id );
			printf(
				'<span class="ob-shortcode"><code>%1$s</code><button type="button" class="ob-shortcode__copy" data-ob-copy="%2$s" aria-label="%3$s">%4$s</button></span>',
				esc_html( $shortcode ),
				esc_attr( $shortcode ),
				/* translators: %d: template ID. */
				esc_attr( sprintf( __( 'Copy the shortcode of template %d', 'openbuilder' ), $post_id ) ),
				esc_html__( 'Copy', 'openbuilder' )
			);
			return;
		}

		$field_id = 'elementor-template-' . (int) $post_id . '-shortcode';
		printf(
			'<label class="screen-reader-text" for="%1$s">%2$s</label><textarea class="elementor-shortcode-textarea" id="%1$s" readonly rows="1" onfocus="this.select()">%3$s</textarea>',
			esc_attr( $field_id ),
			/* translators: %d: template ID. */
			esc_html( sprintf( __( 'Shortcode for template %d', 'openbuilder' ), $post_id ) ),
			esc_textarea( sprintf( '[%s id="%d"]', self::SHORTCODE, $post_id ) )
		);
	}

	/**
	 * Saved templates for pickers, id => "Title (type)".
	 *
	 * @return array<int, string>
	 */
	public static function template_options() {
		$options = array();
		$source  = \Elementor\Plugin::$instance->templates_manager->get_source( 'local' );
		if ( ! $source ) {
			return $options;
		}
		foreach ( (array) $source->get_items() as $item ) {
			$options[ $item['template_id'] ] = $item['title'] . ' (' . $item['type'] . ')';
		}
		return $options;
	}
}
