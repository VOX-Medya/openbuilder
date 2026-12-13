<?php
/**
 * Progress tracker widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Extras;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A bar or circle that fills up as the visitor scrolls through the page,
 * the post content or a chosen element.
 */
class Progress_Tracker extends Base {

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'progress-tracker';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Progress Tracker', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_icon() {
		return 'eicon-progress-tracker';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_categories() {
		return array( 'openbuilder', 'theme-elements-single' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_keywords() {
		return array( 'progress', 'tracker', 'read', 'scroll' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function is_dynamic_content(): bool {
		return false;
	}

	/**
	 * {@inheritdoc}
	 */
	public function has_widget_inner_wrapper(): bool {
		return ! self::optimized_markup();
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_style_depends(): array {
		return array( 'widget-progress-tracker' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_script_depends() {
		return array( 'ob-progress-tracker' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function render() {
		$s = $this->get_settings_for_display();

		$this->add_render_attribute( 'percentage', 'class', 'current-progress-percentage' );
		$this->add_render_attribute(
			'tracker',
			'class',
			array(
				'elementor-scrolling-tracker',
				'elementor-scrolling-tracker-' . $s['type'],
				'elementor-scrolling-tracker-alignment-' . $s['align'],
			)
		);
		?>

		<div <?php $this->print_render_attribute_string( 'tracker' ); ?>>
		<?php if ( 'horizontal' === $s['type'] ) : ?>
				<div class="current-progress">
					<div <?php $this->print_render_attribute_string( 'percentage' ); ?>></div>
				</div>
		<?php else : ?>
				<svg
						width="100%"
						height="100%">
					<circle class="circle"
							r="40%"
							cx="50%"
							cy="50%"/>

					<circle class="current-progress"
							r="40%"
							cx="50%"
							cy="50%"/>
				</svg>
				<div <?php $this->print_render_attribute_string( 'percentage' ); ?>></div>
		<?php endif; ?>
		</div>
		<?php
	}
}
