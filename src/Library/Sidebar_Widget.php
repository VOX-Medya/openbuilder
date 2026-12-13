<?php
/**
 * Classic sidebar widget that shows a saved template.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Library;

use Elementor\Core\Base\Document;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Uses the `elementor-library` id base so widgets already placed in sidebars
 * keep their settings.
 */
class Sidebar_Widget extends \WP_Widget {

	/**
	 * Sidebar being rendered.
	 *
	 * @var string|null
	 */
	private $sidebar_id = null;

	/**
	 * Constructor.
	 */
	public function __construct() {
		parent::__construct(
			'elementor-library',
			esc_html__( 'Saved Template', 'openbuilder' ),
			array( 'description' => esc_html__( 'Show one of your saved templates.', 'openbuilder' ) )
		);
	}

	/**
	 * Front end output.
	 *
	 * @param array $args     Sidebar arguments.
	 * @param array $instance Settings.
	 */
	public function widget( $args, $instance ) {
		echo $args['before_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Theme markup.

		if ( ! empty( $instance['title'] ) ) {
			$title = apply_filters( 'widget_title', $instance['title'], $instance, $this->id_base );
			echo $args['before_title'] . esc_html( $title ) . $args['after_title']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Theme markup.
		}

		if ( ! empty( $instance['template_id'] ) && 'publish' === get_post_status( $instance['template_id'] ) ) {
			$this->sidebar_id = isset( $args['id'] ) ? $args['id'] : null;
			add_filter( 'elementor/frontend/builder_content_data', array( $this, 'avoid_nesting' ) );
			echo \Elementor\Plugin::$instance->frontend->get_builder_content_for_display( $instance['template_id'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Builder output.
			remove_filter( 'elementor/frontend/builder_content_data', array( $this, 'avoid_nesting' ) );
			$this->sidebar_id = null;
		}

		echo $args['after_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Theme markup.
	}

	/**
	 * Stops a template from showing the sidebar it is placed in.
	 *
	 * @param array $data Elements.
	 * @return array
	 */
	public function avoid_nesting( $data ) {
		if ( empty( $data ) ) {
			return $data;
		}
		return \Elementor\Plugin::$instance->db->iterate_data(
			$data,
			function ( $element ) {
				if ( isset( $element['widgetType'] ) && 'widget' === $element['elType'] && 'sidebar' === $element['widgetType']
					&& isset( $element['settings']['sidebar'] ) && $this->sidebar_id === $element['settings']['sidebar'] ) {
					$element['settings']['sidebar'] = null;
				}
				return $element;
			}
		);
	}

	/**
	 * Settings form.
	 *
	 * @param array $instance Settings.
	 * @return void
	 */
	public function form( $instance ) {
		$instance  = array_merge( array( 'title' => '', 'template_id' => '' ), (array) $instance );
		$templates = Module::template_options();

		if ( ! $templates ) {
			echo '<p>' . esc_html__( 'No saved templates yet. Save a section or page as a template first.', 'openbuilder' ) . '</p>';
			return;
		}
		?>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"><?php esc_html_e( 'Title', 'openbuilder' ); ?>:</label>
			<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>" type="text" value="<?php echo esc_attr( $instance['title'] ); ?>">
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'template_id' ) ); ?>"><?php esc_html_e( 'Template', 'openbuilder' ); ?>:</label>
			<select class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'template_id' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'template_id' ) ); ?>">
				<option value="">— <?php esc_html_e( 'Select', 'openbuilder' ); ?> —</option>
				<?php foreach ( $templates as $id => $label ) : ?>
					<option value="<?php echo esc_attr( $id ); ?>" <?php selected( (string) $id, (string) $instance['template_id'] ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>
		<?php
		if ( $instance['template_id'] && 'page' === get_post_meta( $instance['template_id'], Document::TYPE_META_KEY, true ) ) {
			printf(
				'<p><a target="_blank" href="%s">%s</a></p>',
				esc_url( add_query_arg( 'elementor', '', get_permalink( $instance['template_id'] ) ) ),
				esc_html__( 'Edit template', 'openbuilder' )
			);
		}
	}

	/**
	 * Saves settings.
	 *
	 * @param array $new_instance New settings.
	 * @param array $old_instance Old settings.
	 * @return array
	 */
	public function update( $new_instance, $old_instance ) {
		return array(
			'title'       => isset( $new_instance['title'] ) ? sanitize_text_field( $new_instance['title'] ) : '',
			'template_id' => isset( $new_instance['template_id'] ) ? absint( $new_instance['template_id'] ) : '',
		);
	}
}
