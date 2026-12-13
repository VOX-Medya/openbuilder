<?php
/**
 * Loop Carousel widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Loop;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Loop items as swiper slides.
 */
class Loop_Carousel extends Loop_Base {

	use Carousel_Footer;

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'loop-carousel';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Loop Carousel', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_icon() {
		return 'eicon-carousel-loop';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_keywords() {
		return array( 'loop', 'carousel', 'dynamic', 'listing', 'archive', 'blog', 'repeater', 'grid', 'products', 'posts', 'portfolio', 'cpt ', 'query', 'custom post type' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_style_depends(): array {
		return array( 'widget-loop-carousel' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_script_depends() {
		return array( 'imagesloaded', 'ob-loop-carousel' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function has_widget_inner_wrapper(): bool {
		return ! \Elementor\Plugin::$instance->experiments->is_feature_active( 'e_optimized_markup' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function get_initial_config() {
		$config                             = parent::get_initial_config();
		$config['add_parent_render_footer'] = false;
		return $config;
	}

	/**
	 * Opens the slides wrapper.
	 */
	public function render_loop_header() {
		$this->add_render_attribute(
			'swiper-wrapper',
			array(
				'class'     => 'swiper-wrapper',
				'aria-live' => 'yes' === $this->get_settings_for_display( 'autoplay' ) ? 'off' : 'polite',
			)
		);
		?>
		<div <?php $this->print_render_attribute_string( 'swiper-wrapper' ); ?>>
		<?php
	}

	/**
	 * Closes the slides and the container, then prints arrows and dots.
	 */
	public function render_loop_footer() {
		?>
		</div>
		</div>
		<?php
		$this->render_carousel_footer( $this->get_settings_for_display() );
	}

	/**
	 * Each item is a slide.
	 *
	 * @param array                          $attributes Wrapper attributes.
	 * @param \Elementor\Core\Base\Document $document   Document.
	 * @return array
	 */
	public function add_slide_attributes( $attributes, $document ) {
		if ( Loop_Builder::TEMPLATE_TYPE === $document::get_type() ) {
			$attributes['class']               .= ' swiper-slide';
			$attributes['role']                 = 'group';
			$attributes['aria-roledescription'] = 'slide';
		}
		return $attributes;
	}

	/**
	 * Text direction of the slider.
	 *
	 * @param array $attributes Container attributes.
	 * @return array
	 */
	public function add_direction_attribute( $attributes ) {
		$direction = $this->get_settings_for_display( 'direction' );
		if ( ! empty( $direction ) ) {
			$attributes['dir'] = $direction;
		}
		return $attributes;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_loop_header_widget_classes() {
		return array( 'swiper' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function before_skin_render() {
		add_filter( 'elementor/document/wrapper_attributes', array( $this, 'add_slide_attributes' ), 10, 2 );
		add_filter( 'elementor/skin/loop_header_attributes', array( $this, 'add_direction_attribute' ), 10, 1 );
	}

	/**
	 * {@inheritdoc}
	 */
	public function after_skin_render() {
		remove_filter( 'elementor/document/wrapper_attributes', array( $this, 'add_slide_attributes' ) );
		remove_filter( 'elementor/skin/loop_header_attributes', array( $this, 'add_direction_attribute' ) );
	}
}
