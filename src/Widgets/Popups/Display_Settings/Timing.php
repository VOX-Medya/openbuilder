<?php
/**
 * Popup timing rules: when the popup is allowed to open.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Popups\Display_Settings;

use Elementor\Controls_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Page views, sessions, show limit, referrer URL, traffic sources, logged in
 * users, devices, browsers and a date range.
 */
class Timing extends Base {

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'popup_timing';
	}

	/**
	 * {@inheritdoc}
	 */
	protected function register_controls() {
		$this->start_controls_section( 'timing' );

		$this->open_group( 'page_views', __( 'After a number of page views', 'openbuilder' ) );
		$this->add_option(
			'views',
			array(
				'type'    => Controls_Manager::NUMBER,
				'label'   => __( 'Page views', 'openbuilder' ),
				'default' => 3,
				'min'     => 1,
			)
		);
		$this->close_group();

		$this->open_group( 'sessions', __( 'After a number of visits', 'openbuilder' ) );
		$this->add_option(
			'sessions',
			array(
				'type'    => Controls_Manager::NUMBER,
				'label'   => __( 'Visits', 'openbuilder' ),
				'default' => 2,
				'min'     => 1,
			)
		);
		$this->close_group();

		$this->open_group( 'times', __( 'At most a number of times', 'openbuilder' ) );
		$this->add_option(
			'times',
			array(
				'type'    => Controls_Manager::NUMBER,
				'label'   => __( 'Times', 'openbuilder' ),
				'default' => 3,
				'min'     => 1,
			)
		);
		$this->add_option(
			'period',
			array(
				'type'    => Controls_Manager::SELECT,
				'label'   => __( 'Per', 'openbuilder' ),
				'default' => '', // Empty means "ever", the value older popups have.
				'options' => array(
					''        => __( 'Ever', 'openbuilder' ),
					'session' => __( 'Visit', 'openbuilder' ),
					'day'     => __( 'Day', 'openbuilder' ),
					'week'    => __( 'Week', 'openbuilder' ),
					'month'   => __( 'Month', 'openbuilder' ),
				),
			)
		);
		$this->add_option(
			'count',
			array(
				'type'    => Controls_Manager::SELECT,
				'label'   => __( 'Count when', 'openbuilder' ),
				'options' => array(
					''      => __( 'It opens', 'openbuilder' ),
					'close' => __( 'It closes', 'openbuilder' ),
				),
			)
		);
		$this->close_group();

		$this->open_group( 'url', __( 'Depending on the previous page', 'openbuilder' ) );
		$this->add_option(
			'action',
			array(
				'type'    => Controls_Manager::SELECT,
				'default' => 'show',
				'options' => array(
					'show'  => __( 'Show', 'openbuilder' ),
					'hide'  => __( 'Hide', 'openbuilder' ),
					'regex' => __( 'Regular expression', 'openbuilder' ),
				),
			)
		);
		$this->add_option(
			'url',
			array(
				'type'        => Controls_Manager::TEXT,
				'placeholder' => __( 'URL', 'openbuilder' ),
			)
		);
		$this->close_group();

		$this->open_group( 'sources', __( 'Depending on where visitors come from', 'openbuilder' ) );
		$this->add_option(
			'sources',
			array(
				'type'     => Controls_Manager::SELECT2,
				'multiple' => true,
				'default'  => array( 'search', 'external', 'internal' ),
				'options'  => array(
					'search'   => __( 'Search engines', 'openbuilder' ),
					'external' => __( 'Other sites', 'openbuilder' ),
					'internal' => __( 'This site', 'openbuilder' ),
				),
			)
		);
		$this->close_group();

		$this->open_group( 'logged_in', __( 'Hide from logged in users', 'openbuilder' ) );
		$this->add_option(
			'users',
			array(
				'type'    => Controls_Manager::SELECT,
				'default' => 'all',
				'options' => array(
					'all'    => __( 'Everyone', 'openbuilder' ),
					'custom' => __( 'Some roles', 'openbuilder' ),
				),
			)
		);
		$this->add_option(
			'roles',
			array(
				'type'           => Controls_Manager::SELECT2,
				'multiple'       => true,
				'default'        => array(),
				'options'        => $this->role_options(),
				'select2options' => array( 'placeholder' => __( 'Choose roles', 'openbuilder' ) ),
				'condition'      => array( 'users' => 'custom' ),
			)
		);
		$this->close_group();

		list( $device_options, $device_defaults ) = $this->devices();

		$this->open_group( 'devices', __( 'Only on some devices', 'openbuilder' ) );
		$this->add_option(
			'devices',
			array(
				'type'     => Controls_Manager::SELECT2,
				'multiple' => true,
				'default'  => $device_defaults,
				'options'  => $device_options,
			)
		);
		$this->close_group();

		$this->open_group( 'browsers', __( 'Only in some browsers', 'openbuilder' ) );
		$this->add_option(
			'browsers',
			array(
				'type'    => Controls_Manager::SELECT,
				'default' => 'all',
				'options' => array(
					'all'    => __( 'Every browser', 'openbuilder' ),
					'custom' => __( 'Some browsers', 'openbuilder' ),
				),
			)
		);
		$this->add_option(
			'browsers_options',
			array(
				'type'      => Controls_Manager::SELECT2,
				'multiple'  => true,
				'default'   => array(),
				'options'   => array(
					'ie'      => 'Internet Explorer',
					'chrome'  => 'Chrome',
					'edge'    => 'Edge',
					'firefox' => 'Firefox',
					'safari'  => 'Safari',
				),
				'condition' => array( 'browsers' => 'custom' ),
			)
		);
		$this->close_group();

		$this->open_group( 'schedule', __( 'Between two dates', 'openbuilder' ) );
		$this->add_option(
			'timezone',
			array(
				'type'    => Controls_Manager::SELECT,
				'label'   => __( 'Time zone', 'openbuilder' ),
				'default' => 'site',
				'options' => array(
					'site'    => __( 'The site\'s', 'openbuilder' ),
					'visitor' => __( 'The visitor\'s', 'openbuilder' ),
				),
			)
		);
		$this->add_option(
			'start_date',
			array(
				'label'          => __( 'From', 'openbuilder' ),
				'type'           => Controls_Manager::DATE_TIME,
				'picker_options' => array(
					'enableTime' => true,
					'minDate'    => 'today',
				),
				'validation'     => array(
					'date_time' => array(
						'control_name' => $this->prefixed( 'end_date' ),
						'operator'     => '<=',
					),
				),
			)
		);
		$this->add_option(
			'end_date',
			array(
				'label'          => __( 'Until', 'openbuilder' ),
				'type'           => Controls_Manager::DATE_TIME,
				'picker_options' => array(
					'enableTime' => true,
					'minDate'    => 'today',
				),
				'validation'     => array(
					'date_time' => array(
						'control_name' => $this->prefixed( 'start_date' ),
						'operator'     => '>=',
					),
				),
			)
		);
		// The site's clock when the page was built, so the browser can compare dates in the site's time zone.
		$now = new \DateTime( 'now', new \DateTimeZone( wp_timezone_string() ) );
		$this->add_option(
			'server_datetime',
			array(
				'type'    => Controls_Manager::HIDDEN,
				'default' => $now->format( 'Y-m-d H:i:s' ),
			)
		);
		$this->close_group();

		$this->end_controls_section();
	}

	/**
	 * Role name => label.
	 *
	 * @return array<string, string>
	 */
	private function role_options() {
		$options = array();
		foreach ( wp_roles()->roles as $role => $data ) {
			$options[ $role ] = $data['name'];
		}
		return $options;
	}

	/**
	 * Device options and the default (every device) from the active breakpoints.
	 *
	 * @return array{0:array<string,string>,1:string[]}
	 */
	private function devices() {
		$options  = array( 'desktop' => __( 'Desktop', 'openbuilder' ) );
		$defaults = array( 'desktop' );

		foreach ( \Elementor\Plugin::$instance->breakpoints->get_active_breakpoints() as $key => $breakpoint ) {
			$options[ $key ] = $breakpoint->get_label();
			$defaults[]      = $key;
		}

		return array( $options, $defaults );
	}
}
