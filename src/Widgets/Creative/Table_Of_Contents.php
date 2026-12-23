<?php
/**
 * Table of Contents widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Creative;

use Elementor\Icons_Manager;
use Elementor\Utils;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Box whose list of page headings is built in the browser.
 */
class Table_Of_Contents extends Base {

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'table-of-contents';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Table of Contents', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_icon() {
		return 'eicon-table-of-contents';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_keywords() {
		return array( 'toc', 'table of contents', 'index', 'headings', 'anchor', 'navigation' );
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
		return array( 'widget-table-of-contents' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_script_depends(): array {
		return array( 'ob-table-of-contents' );
	}

	/**
	 * Adds the rendered SVG of the marker icon so the script can print it.
	 *
	 * @return array
	 */
	public function get_frontend_settings() {
		$settings = parent::get_frontend_settings();
		if ( ! empty( $settings['icon']['value'] ) && \Elementor\Plugin::$instance->experiments->is_feature_active( 'e_font_icon_svg' ) ) {
			$settings['icon']['rendered_tag'] = Icons_Manager::render_font_icon( $settings['icon'] );
		}
		return $settings;
	}

	/**
	 * {@inheritdoc}
	 */
	protected function render() {
		$s        = $this->get_settings_for_display();
		$body_id  = 'elementor-toc__' . $this->get_id();
		$minimize = 'yes' === $s['minimize_box'];
		$title    = ! Utils::is_empty( $s['title'] );

		$this->add_render_attribute( 'header', 'class', 'elementor-toc__header' );
		$this->add_render_attribute(
			'body',
			array(
				'id'    => $body_id,
				'class' => 'elementor-toc__body',
			)
		);
		if ( $s['collapse_subitems'] ) {
			$this->add_render_attribute( 'body', 'class', 'elementor-toc__list-items--collapsible' );
		}

		if ( $minimize ) {
			foreach ( array(
				'expand'   => __( 'Open table of contents', 'openbuilder' ),
				'collapse' => __( 'Close table of contents', 'openbuilder' ),
			) as $kind => $label ) {
				$this->add_render_attribute(
					$kind . '-button',
					array(
						'class'         => 'elementor-toc__toggle-button elementor-toc__toggle-button--' . $kind,
						'role'          => 'button',
						'tabindex'      => '0',
						'aria-controls' => $body_id,
						'aria-expanded' => 'true',
						'aria-label'    => esc_attr( $label ),
					)
				);
			}
		}

		$tag = Utils::validate_html_tag( $s['html_tag'] );
		?>
		<?php if ( $title || $minimize ) : ?>
		<div <?php $this->print_render_attribute_string( 'header' ); ?>>
			<?php if ( $title ) : ?>
			<<?php Utils::print_validated_html_tag( $tag ); ?> class="elementor-toc__header-title">
				<?php echo wp_kses_post( $s['title'] ); ?>
			</<?php Utils::print_validated_html_tag( $tag ); ?>>
			<?php endif; ?>
			<?php if ( $minimize ) : ?>
				<div <?php $this->print_render_attribute_string( 'expand-button' ); ?>><?php Icons_Manager::render_icon( $s['expand_icon'], array( 'aria-hidden' => 'true' ) ); ?></div>
				<div <?php $this->print_render_attribute_string( 'collapse-button' ); ?>><?php Icons_Manager::render_icon( $s['collapse_icon'], array( 'aria-hidden' => 'true' ) ); ?></div>
			<?php endif; ?>
		</div>
		<?php endif; ?>
		<div <?php $this->print_render_attribute_string( 'body' ); ?>>
			<div class="elementor-toc__spinner-container">
				<?php
				Icons_Manager::render_icon(
					array(
						'library' => 'eicons',
						'value'   => 'eicon-loading',
					),
					array(
						'class'       => array( 'elementor-toc__spinner', 'eicon-animation-spin' ),
						'aria-hidden' => 'true',
					)
				);
				?>
			</div>
		</div>
		<?php
	}
}
