<?php
/**
 * Dynamic tag: Contact URL.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Tags;

use Elementor\Controls_Manager;
use Elementor\Modules\DynamicTags\Module as TagsModule;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Builds mailto:, tel:, messenger and calendar links.
 */
class Contact_URL extends \Elementor\Core\DynamicTags\Tag {

	use \OpenBuilder\DynamicTags\Advanced_Output;

	const EVENT_TYPES = array( 'google_calendar', 'outlook_calendar', 'yahoo_calendar' );

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'contact-url';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Contact URL', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_group() {
		return Module::ACTION_GROUP;
	}

	/**
	 * Group used by the v4 editor.
	 *
	 * @return string
	 */
	public function get_atomic_group() {
		return Module::SITE_GROUP;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_categories() {
		return array( TagsModule::URL_CATEGORY );
	}

	/**
	 * No before/after/fallback section.
	 */
	protected function register_advanced_section() {}

	/**
	 * {@inheritdoc}
	 */
	protected function register_controls() {
		$this->add_control(
			'link_type',
			array(
				'label'   => __( 'Type', 'openbuilder' ),
				'type'    => Controls_Manager::SELECT,
				'options' => array(
					'email'            => __( 'Email', 'openbuilder' ),
					'tel'              => __( 'Tel', 'openbuilder' ),
					'sms'              => __( 'SMS', 'openbuilder' ),
					'whatsapp'         => __( 'WhatsApp', 'openbuilder' ),
					'messenger'        => __( 'Messenger', 'openbuilder' ),
					'viber'            => __( 'Viber', 'openbuilder' ),
					'waze'             => __( 'Waze', 'openbuilder' ),
					'google_calendar'  => __( 'Google Calendar', 'openbuilder' ),
					'outlook_calendar' => __( 'Outlook Calendar', 'openbuilder' ),
					'yahoo_calendar'   => __( 'Yahoo Calendar', 'openbuilder' ),
				),
			)
		);

		$fields = array(
			'mail_to'           => array( __( 'Email', 'openbuilder' ), Controls_Manager::TEXT, 'email', false ),
			'mail_subject'      => array( __( 'Subject', 'openbuilder' ), Controls_Manager::TEXT, 'email', true ),
			'mail_body'         => array( __( 'Message', 'openbuilder' ), Controls_Manager::TEXTAREA, 'email', false ),
			'tel_number'        => array( __( 'Number', 'openbuilder' ), Controls_Manager::TEXT, array( 'tel', 'sms', 'whatsapp', 'viber' ), false ),
			'username'          => array( __( 'Username', 'openbuilder' ), Controls_Manager::TEXT, array( 'skype', 'messenger' ), false ),
			'viber_action'      => null,
			'waze_address'      => array( __( 'Location', 'openbuilder' ), Controls_Manager::TEXT, 'waze', true ),
			'event_title'       => array( __( 'Title', 'openbuilder' ), Controls_Manager::TEXT, self::EVENT_TYPES, true ),
			'event_description' => array( __( 'Description', 'openbuilder' ), Controls_Manager::TEXTAREA, self::EVENT_TYPES, false ),
			'event_location'    => array( __( 'Location', 'openbuilder' ), Controls_Manager::TEXT, self::EVENT_TYPES, true ),
			'event_start_date'  => array( __( 'Start', 'openbuilder' ), Controls_Manager::DATE_TIME, self::EVENT_TYPES, false ),
			'event_end_date'    => array( __( 'End', 'openbuilder' ), Controls_Manager::DATE_TIME, self::EVENT_TYPES, false ),
		);

		foreach ( $fields as $id => $field ) {
			if ( 'viber_action' === $id ) {
				$this->add_control(
					'viber_action',
					array(
						'label'     => __( 'Action', 'openbuilder' ),
						'type'      => Controls_Manager::SELECT,
						'options'   => array(
							'contact' => __( 'Contact', 'openbuilder' ),
							'add'     => __( 'Add', 'openbuilder' ),
						),
						'default'   => 'contact',
						'condition' => array( 'link_type' => 'viber' ),
					)
				);
				continue;
			}
			$args = array(
				'label'     => $field[0],
				'type'      => $field[1],
				'condition' => array( 'link_type' => $field[2] ),
			);
			if ( $field[3] ) {
				$args['label_block'] = 'true';
			}
			$this->add_control( $id, $args );
		}
	}

	/**
	 * Spaces become %20 (the rest of the text is left as typed).
	 *
	 * @param string $text Text.
	 * @return string
	 */
	private function spaces( $text ) {
		return str_replace( ' ', '%20', (string) $text );
	}

	/**
	 * Basic ISO date for Google Calendar.
	 *
	 * @param string $date    Date.
	 * @param bool   $all_day Whole day range.
	 * @return string
	 */
	private function iso_date( $date, $all_day = false ) {
		$time = strtotime( $date );
		if ( false === $time ) {
			return '';
		}
		return gmdate( $all_day ? 'Ymd\/Ymd' : 'Ymd\THis', $time );
	}

	/**
	 * Builds the link.
	 *
	 * @param array $s Settings.
	 * @return string
	 */
	private function build( array $s ) {
		$get = function ( $key ) use ( $s ) {
			return isset( $s[ $key ] ) ? $s[ $key ] : '';
		};

		switch ( $s['link_type'] ) {
			case 'email':
				if ( empty( $s['mail_to'] ) ) {
					return '';
				}
				$args = array();
				if ( ! empty( $s['mail_subject'] ) ) {
					$args['subject'] = $this->spaces( $s['mail_subject'] );
				}
				if ( ! empty( $s['mail_body'] ) ) {
					$args['body'] = $this->spaces( $s['mail_body'] );
				}
				return add_query_arg( $args, 'mailto:' . $s['mail_to'] . '?' );

			case 'tel':
			case 'sms':
				if ( empty( $s['tel_number'] ) ) {
					return '';
				}
				return $s['link_type'] . ':' . $s['tel_number'];

			case 'messenger':
				return empty( $s['username'] ) ? '' : 'https://m.me/' . $s['username'];

			case 'whatsapp':
				return empty( $s['tel_number'] ) ? '' : 'https://api.whatsapp.com/send?phone=' . $s['tel_number'];

			case 'waze':
				return add_query_arg(
					array(
						'q'        => $get( 'waze_address' ),
						'z'        => 10,
						'navigate' => 'yes',
					),
					'https://waze.com/ul?'
				);

			case 'google_calendar':
				$dates = '';
				if ( ! empty( $s['event_start_date'] ) ) {
					if ( empty( $s['event_end_date'] ) ) {
						$dates = $this->iso_date( $s['event_start_date'], true );
					} else {
						$start = $this->iso_date( $s['event_start_date'] );
						$end   = $this->iso_date( $s['event_end_date'] );
						if ( $start && $end ) {
							$dates = $start . '/' . $end;
						} else {
							$dates = $start ? $start : $end;
						}
					}
				}
				return add_query_arg(
					array(
						'text'     => empty( $s['event_title'] ) ? '' : $this->spaces( $s['event_title'] ),
						'details'  => empty( $s['event_description'] ) ? '' : $this->spaces( $s['event_description'] ),
						'dates'    => $dates,
						'location' => empty( $s['event_location'] ) ? '' : $this->spaces( $s['event_location'] ),
					),
					'https://www.google.com/calendar/render?action=TEMPLATE&'
				);

			case 'outlook_calendar':
				$args = array(
					'subject'  => empty( $s['event_title'] ) ? '' : urlencode( $s['event_title'] ),
					'body'     => empty( $s['event_description'] ) ? '' : urlencode( $s['event_description'] ),
					'location' => empty( $s['event_location'] ) ? '' : urlencode( $s['event_location'] ),
				);
				foreach ( array(
					'startdt' => 'event_start_date',
					'enddt'   => 'event_end_date',
				) as $arg => $key ) {
					if ( ! empty( $s[ $key ] ) ) {
						$args[ $arg ] = urlencode( gmdate( 'Y-m-d\Th:i:s', strtotime( $s[ $key ] ) ) );
					}
				}
				return add_query_arg( $args, 'https://outlook.office.com/owa/?path=/calendar/action/compose&' );

			case 'yahoo_calendar':
				$args = array(
					'title'  => empty( $s['event_title'] ) ? '' : urlencode( $s['event_title'] ),
					'desc'   => empty( $s['event_description'] ) ? '' : urlencode( $s['event_description'] ),
					'in_loc' => empty( $s['event_location'] ) ? '' : urlencode( $s['event_location'] ),
				);
				foreach ( array(
					'st' => 'event_start_date',
					'et' => 'event_end_date',
				) as $arg => $key ) {
					if ( ! empty( $s[ $key ] ) ) {
						$args[ $arg ] = urlencode( gmdate( 'Ymd\This', strtotime( $s[ $key ] ) ) );
					}
				}
				return add_query_arg( $args, 'https://calendar.yahoo.com/?v=60&view=d&type=20' );

			case 'viber':
				if ( empty( $s['tel_number'] ) ) {
					return '';
				}
				$action = empty( $s['viber_action'] ) ? 'contact' : $s['viber_action'];
				return add_query_arg( array( 'number' => urlencode( $s['tel_number'] ) ), 'viber://' . $action );
		}

		return '';
	}

	/**
	 * {@inheritdoc}
	 */
	public function render() {
		$settings = $this->get_settings();
		if ( empty( $settings['link_type'] ) ) {
			return;
		}
		echo esc_html( $this->build( $settings ) );
	}
}
