<?php
/**
 * Countdown widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Creative;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Counts down to a date, or for a fixed time per visitor (evergreen), and
 * runs actions when it ends.
 */
class Countdown extends Base {

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'countdown';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Countdown', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_icon() {
		return 'eicon-countdown';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_keywords() {
		return array( 'countdown', 'timer', 'date', 'evergreen', 'clock' );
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
		return array( 'widget-countdown' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_script_depends(): array {
		return array( 'ob-countdown' );
	}

	/**
	 * Label shown under each unit when custom labels are off.
	 *
	 * @param string $key Setting key, e.g. label_days.
	 * @return string
	 */
	private static function default_label( $key ) {
		$labels = array(
			'label_days'    => __( 'Days', 'openbuilder' ),
			'label_hours'   => __( 'Hours', 'openbuilder' ),
			'label_minutes' => __( 'Minutes', 'openbuilder' ),
			'label_seconds' => __( 'Seconds', 'openbuilder' ),
		);
		return esc_html( $labels[ $key ] );
	}

	/**
	 * Markup of the units.
	 *
	 * @param array $s Settings.
	 * @return string
	 */
	private function units( array $s ) {
		$html = '';
		foreach ( array( 'days', 'hours', 'minutes', 'seconds' ) as $unit ) {
			if ( empty( $s[ 'show_' . $unit ] ) ) {
				continue;
			}
			$html .= '<div class="elementor-countdown-item"><span class="elementor-countdown-digits elementor-countdown-' . $unit . '"></span>';
			if ( ! empty( $s['show_labels'] ) ) {
				$label = empty( $s['custom_labels'] ) ? self::default_label( 'label_' . $unit ) : $s[ 'label_' . $unit ];
				$html .= ' <span class="elementor-countdown-label">' . $label . '</span>';
			}
			$html .= '</div>';
		}
		return $html;
	}

	/**
	 * Expire actions for the front end script.
	 *
	 * @param array $s Settings.
	 * @return array
	 */
	private function actions( array $s ) {
		if ( empty( $s['expire_actions'] ) || ! is_array( $s['expire_actions'] ) ) {
			return array();
		}
		$actions = array();
		foreach ( $s['expire_actions'] as $type ) {
			$action = array( 'type' => $type );
			if ( 'redirect' === $type ) {
				if ( empty( $s['expire_redirect_url']['url'] ) ) {
					continue;
				}
				$action['redirect_url'] = esc_url( $s['expire_redirect_url']['url'] );
			}
			$actions[] = $action;
		}
		return $actions;
	}

	/**
	 * Cleans an action before it goes into a data attribute.
	 *
	 * @param array $action Action.
	 * @return array
	 */
	private static function clean_action( array $action ) {
		foreach ( $action as $key => $value ) {
			if ( 'redirect_url' === $key && is_string( $value ) ) {
				$valid          = ! preg_match( '/\bjavascript\b/i', $value ) && filter_var( $value, FILTER_VALIDATE_URL );
				$action[ $key ] = $valid ? esc_url( $value ) : null;
			} else {
				$action[ $key ] = esc_html( $value );
			}
		}
		return $action;
	}

	/**
	 * {@inheritdoc}
	 */
	protected function render() {
		$s    = $this->get_settings_for_display();
		$date = $s['due_date'];

		if ( 'evergreen' === $s['countdown_type'] ) {
			$hours   = empty( $s['evergreen_counter_hours'] ) ? 0 : $s['evergreen_counter_hours'] * HOUR_IN_SECONDS;
			$minutes = empty( $s['evergreen_counter_minutes'] ) ? 0 : $s['evergreen_counter_minutes'] * MINUTE_IN_SECONDS;
			$this->add_render_attribute( 'div', 'data-evergreen-interval', $hours + $minutes );
		} else {
			$when = new \DateTime( $date, new \DateTimeZone( wp_timezone_string() ) );
			$date = $when->getTimestamp();
		}

		$actions = \Elementor\Plugin::$instance->editor->is_edit_mode() ? array() : $this->actions( $s );
		if ( $actions ) {
			$this->add_render_attribute( 'div', 'data-expire-actions', wp_json_encode( array_map( array( __CLASS__, 'clean_action' ), $actions ) ) );
		}

		$this->add_render_attribute(
			'div',
			array(
				'class'     => 'elementor-countdown-wrapper',
				'data-date' => $date,
			)
		);
		?>
		<div <?php $this->print_render_attribute_string( 'div' ); ?>>
			<?php echo wp_kses_post( $this->units( $s ) ); ?>
		</div>
		<?php
		foreach ( $actions as $action ) {
			if ( 'message' !== $action['type'] ) {
				continue;
			}
			?>
				<div class="elementor-countdown-expire--message">
					<?php echo esc_html( $s['message_after_expire'] ); ?>
				</div>
				<?php
		}
	}
}
