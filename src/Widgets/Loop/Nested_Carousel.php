<?php
/**
 * Carousel widget whose slides are containers.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Loop;

use Elementor\Icons_Manager;
use Elementor\Modules\NestedElements\Base\Widget_Nested_Base;
use OpenBuilder\Widgets\Creative\Controls;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Each `carousel_items` row has a child container that is printed inside a
 * swiper slide.
 */
class Nested_Carousel extends Widget_Nested_Base {

	use Carousel_Footer;

	/**
	 * Number of slides of the current render.
	 *
	 * @var int|null
	 */
	private $slide_count = null;

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'nested-carousel';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Carousel', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_icon() {
		return 'eicon-nested-carousel';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_categories() {
		return array( 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_keywords() {
		return array( 'Carousel', 'Slides', 'Nested', 'Media', 'Gallery', 'Image' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function show_in_panel() {
		return \Elementor\Plugin::$instance->experiments->is_feature_active( 'container' );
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
	public function get_style_depends(): array {
		return array( 'e-swiper', 'widget-nested-carousel' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_script_depends(): array {
		return array( 'swiper', 'ob-loop-nested-carousel' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function get_default_children_elements() {
		$slides = array();
		for ( $i = 1; $i <= 3; $i++ ) {
			$slides[] = array(
				'elType'   => 'container',
				'settings' => array(
					/* translators: %d: slide number. */
					'_title' => sprintf( __( 'Slide #%d', 'openbuilder' ), $i ),
				),
			);
		}
		return $slides;
	}

	/**
	 * {@inheritdoc}
	 */
	protected function get_default_repeater_title_setting_key() {
		return 'slide_title';
	}

	/**
	 * {@inheritdoc}
	 */
	protected function get_default_children_title() {
		/* translators: %d: slide number. */
		return __( 'Slide #%d', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function get_default_children_placeholder_selector() {
		return '.swiper-wrapper';
	}

	/**
	 * {@inheritdoc}
	 */
	protected function get_default_children_container_placeholder_selector() {
		return '.swiper-slide';
	}

	/**
	 * {@inheritdoc}
	 */
	protected function get_html_wrapper_class() {
		return 'elementor-widget-n-carousel';
	}

	/**
	 * {@inheritdoc}
	 */
	protected function get_initial_config(): array {
		return array_merge(
			parent::get_initial_config(),
			array(
				'support_improved_repeaters' => true,
				'target_container'           => array( '.e-n-carousel > .swiper-wrapper' ),
				'node'                       => 'div',
				'is_interlaced'              => true,
			)
		);
	}

	/**
	 * {@inheritdoc}
	 */
	protected function register_controls() {
		Controls::apply( $this, Spec::load( 'nested-carousel' ) );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function carousel_item_count( array $settings ) {
		return $this->slide_count;
	}

	/**
	 * {@inheritdoc}
	 */
	protected function render() {
		$settings          = $this->get_settings_for_display();
		$slides            = isset( $settings['carousel_items'] ) ? (array) $settings['carousel_items'] : array();
		$this->slide_count = count( $slides );

		$this->add_render_attribute(
			array(
				'carousel-outside-wrapper' => array(
					'class'                => array( 'e-n-carousel', 'swiper' ),
					'role'                 => 'region',
					'aria-roledescription' => 'carousel',
					'aria-label'           => $settings['carousel_name'],
				),
				'carousel-inside-wrapper'  => array(
					'class'     => 'swiper-wrapper',
					'aria-live' => 'yes' === $settings['autoplay'] ? 'off' : 'polite',
				),
			)
		);

		if ( ! empty( $settings['direction'] ) ) {
			$this->add_render_attribute( 'carousel-outside-wrapper', 'dir', $settings['direction'] );
		}
		?>
		<div <?php $this->print_render_attribute_string( 'carousel-outside-wrapper' ); ?>>
			<div <?php $this->print_render_attribute_string( 'carousel-inside-wrapper' ); ?>>
				<?php
				foreach ( array_keys( $slides ) as $index ) {
					$number = $index + 1;
					$key    = $this->get_repeater_setting_key( 'slide_wrapper', 'slide', $index );
					$this->add_render_attribute(
						$key,
						array(
							'class'                => 'swiper-slide',
							'data-slide'           => $number,
							'role'                 => 'group',
							'aria-roledescription' => 'slide',
							/* translators: 1: slide number, 2: number of slides. */
							'aria-label'           => sprintf( Front_Text::get( '%1$s of %2$s' ), $number, count( $slides ) ),
						)
					);
					?>
						<div <?php $this->print_render_attribute_string( $key ); ?>>
							<?php $this->print_child( $index ); ?>
						</div>
					<?php
				}
				?>
			</div>
		</div>
		<?php
		$this->render_carousel_footer( $settings );
	}

	/**
	 * Editor template of one new slide.
	 */
	protected function content_template_single_repeater_item() {
		?>
		<#
		var slideNumber = view.collection.length + 1;
		view.addRenderAttribute( 'single-slide', {
			'class': 'swiper-slide',
			'data-slide': slideNumber,
			'role': 'group',
			'aria-roledescription': 'slide',
			'aria-label': slideNumber + ' <?php echo esc_attr__( 'of', 'openbuilder' ); ?> ' + slideNumber,
		}, null, true );
		#>
		<div {{{ view.getRenderAttributeString( 'single-slide' ) }}}></div>
		<?php
	}

	/**
	 * Editor template.
	 */
	protected function content_template() {
		?>
		<# if ( settings.carousel_items ) {
			var uid = view.getIDInt().toString().substr( 0, 3 ),
				outsideKey = 'carousel-' + uid,
				insideKey = 'carousel-inside-' + uid,
				total = settings.carousel_items.length,
				showControls = 1 < total;

			view.addRenderAttribute( outsideKey, {
				'class': [ 'e-n-carousel', elementorFrontend.config.swiperClass ],
				'role': 'region',
				'aria-roledescription': 'carousel',
				'aria-label': settings.carousel_name,
			} );
			view.addRenderAttribute( insideKey, {
				'class': 'swiper-wrapper',
				'aria-live': 'yes' === settings.autoplay ? 'off' : 'polite',
			} );
			if ( settings.direction ) {
				view.addRenderAttribute( outsideKey, 'dir', settings.direction );
			}
		#>
		<div {{{ view.getRenderAttributeString( outsideKey ) }}}>
			<div {{{ view.getRenderAttributeString( insideKey ) }}}>
				<# _.each( settings.carousel_items, function( slide, index ) {
					var slideKey = uid + ( index + 1 );
					view.addRenderAttribute( slideKey, {
						'class': 'swiper-slide',
						'data-slide': index + 1,
						'role': 'group',
						'aria-roledescription': 'slide',
						'aria-label': ( index + 1 ) + ' <?php echo esc_attr__( 'of', 'openbuilder' ); ?> ' + total,
					} );
				#>
				<div {{{ view.getRenderAttributeString( slideKey ) }}}></div>
				<# } ); #>
			</div>
		</div>
		<# if ( 'yes' === settings.arrows && showControls ) {
			var prevIcon = elementor.helpers.renderIcon( view, settings.navigation_previous_icon, { 'aria-hidden': true }, 'i', 'object' ),
				nextIcon = elementor.helpers.renderIcon( view, settings.navigation_next_icon, { 'aria-hidden': true }, 'i', 'object' );
		#>
		<div class="elementor-swiper-button elementor-swiper-button-prev" role="button" tabindex="0" aria-label="<?php echo esc_attr__( 'Previous', 'openbuilder' ); ?>">
			<# if ( 'eicon-chevron-left' === settings.navigation_previous_icon.value ) { #>
				<?php Icons_Manager::render_icon( array(
'library' => 'eicons',
'value'   => 'eicon-chevron-left'
) ); ?>
			<# } else if ( prevIcon && prevIcon.value ) { #>{{{ prevIcon.value }}}<# } #>
		</div>
		<div class="elementor-swiper-button elementor-swiper-button-next" role="button" tabindex="0" aria-label="<?php echo esc_attr__( 'Next', 'openbuilder' ); ?>">
			<# if ( 'eicon-chevron-right' === settings.navigation_next_icon.value ) { #>
				<?php Icons_Manager::render_icon( array(
'library' => 'eicons',
'value'   => 'eicon-chevron-right'
) ); ?>
			<# } else if ( nextIcon && nextIcon.value ) { #>{{{ nextIcon.value }}}<# } #>
		</div>
		<# } #>
		<# if ( settings.pagination && showControls ) { #>
		<div class="swiper-pagination"></div>
		<# } #>
		<# } #>
		<?php
	}
}
