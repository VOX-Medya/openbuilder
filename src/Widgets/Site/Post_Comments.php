<?php
/**
 * Post comments widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Site;

use Elementor\Controls_Manager;
use Elementor\Widget_Base;
use OpenBuilder\Widgets\Site\Query\Query_Control;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Prints the theme's comments template for the current post or another one.
 */
class Post_Comments extends Widget_Base {

	use Widget_Helpers;

	const SOURCE_CURRENT = 'current_post';
	const SOURCE_CUSTOM  = 'custom';

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'post-comments';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Post Comments', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_icon() {
		return 'eicon-comments';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_categories() {
		return array( 'theme-elements-single' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_keywords() {
		return array( 'comments', 'post', 'response', 'form' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function has_widget_inner_wrapper(): bool {
		return ! $this->is_optimized_markup();
	}

	/**
	 * {@inheritdoc}
	 */
	public function render_plain_content() {}

	/**
	 * {@inheritdoc}
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_content', array( 'label' => __( 'Comments', 'openbuilder' ) ) );

		// Pages saved with older versions may carry a skin; only the theme design is printed.
		$this->add_control( '_skin', array( 'type' => Controls_Manager::HIDDEN ) );

		$this->add_control(
			'skin_temp',
			array(
				'label'       => __( 'Skin', 'openbuilder' ),
				'type'        => Controls_Manager::SELECT,
				'options'     => array( '' => __( 'Theme Comments', 'openbuilder' ) ),
				'description' => __( 'Uses the comment list and form of the active theme.', 'openbuilder' ),
			)
		);

		$this->add_control(
			'source_type',
			array(
				'label'     => __( 'Source', 'openbuilder' ),
				'type'      => Controls_Manager::SELECT,
				'options'   => array(
					self::SOURCE_CURRENT => __( 'Current Post', 'openbuilder' ),
					self::SOURCE_CUSTOM  => __( 'Custom', 'openbuilder' ),
				),
				'default'   => self::SOURCE_CURRENT,
				'separator' => 'before',
			)
		);

		$this->add_control(
			'source_custom',
			array(
				'label'        => __( 'Search & Select', 'openbuilder' ),
				'type'         => Query_Control::TYPE,
				'label_block'  => true,
				'autocomplete' => array( 'object' => 'post' ),
				'condition'    => array( 'source_type' => self::SOURCE_CUSTOM ),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * {@inheritdoc}
	 */
	public function render() {
		$settings  = $this->get_settings();
		$elementor = \Elementor\Plugin::$instance;
		$custom    = self::SOURCE_CUSTOM === $settings['source_type'];

		if ( $custom ) {
			$elementor->db->switch_to_post( (int) $settings['source_custom'] );
		}

		if ( ! comments_open() && ( $elementor->preview->is_preview_mode() || $elementor->editor->is_edit_mode() ) ) {
			?>
			<div class="elementor-alert elementor-alert-danger" role="alert">
				<span class="elementor-alert-title">
					<?php esc_html_e( 'Comments are closed.', 'openbuilder' ); ?>
				</span>
				<span class="elementor-alert-description">
					<?php esc_html_e( 'Turn comments on in the Discussion box of the post or in the WordPress discussion settings.', 'openbuilder' ); ?>
				</span>
			</div>
			<?php
		} else {
			comments_template();
		}

		if ( $custom ) {
			$elementor->db->restore_current_post();
		}
	}
}
