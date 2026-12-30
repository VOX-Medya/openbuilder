<?php
/**
 * "Collect submissions" action.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Forms\Actions;

use Elementor\Controls_Manager;
use OpenBuilder\Widgets\Forms\Module;
use OpenBuilder\Widgets\Forms\Submissions\Query;
use OpenBuilder\Widgets\Forms\Submissions\Snapshots;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Stores each submission in the submissions tables and logs how the other
 * actions went.
 */
class Save_To_Database extends Action_Base {

	/**
	 * Submission being logged.
	 *
	 * @var int
	 */
	private $submission_id = 0;

	/**
	 * Actions that succeeded.
	 *
	 * @var int
	 */
	private $succeeded = 0;

	/**
	 * Listens to the other actions.
	 */
	public function __construct() {
		add_action( 'openbuilder/forms/actions/after_run', array( $this, 'log_action' ), 10, 2 );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'save-to-database';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_label() {
		return esc_html__( 'Collect submissions', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function register_settings_section( $form ) {
		$this->start_section( $form, 'section_submissions', $this->get_label() );
		$form->add_control(
			'submissions_action_message',
			array(
				'type'       => Controls_Manager::ALERT,
				'alert_type' => 'info',
				'content'    => sprintf(
					/* translators: %s: link to the submissions screen. */
					esc_html__( 'Submissions are listed under %s.', 'openbuilder' ),
					'<a href="' . esc_url( admin_url( 'admin.php?page=' . \OpenBuilder\Widgets\Forms\Submissions\Admin_Page::SLUG ) ) . '" target="_blank" rel="noreferrer">' . esc_html__( 'OpenBuilder > Submissions', 'openbuilder' ) . '</a>'
				),
			)
		);
		$form->add_control(
			'submissions_metadata',
			array(
				'label'       => esc_html__( 'Metadata', 'openbuilder' ),
				'type'        => Controls_Manager::SELECT2,
				'multiple'    => true,
				'options'     => array(
					'remote_ip'  => esc_html__( 'User IP', 'openbuilder' ),
					'user_agent' => esc_html__( 'User agent', 'openbuilder' ),
				),
				'render_type' => 'none',
				'label_block' => true,
				'default'     => array( 'remote_ip', 'user_agent' ),
			)
		);
		$form->end_controls_section();
	}

	/**
	 * {@inheritdoc}
	 *
	 * @param \ElementorPro\Modules\Forms\Classes\Form_Record  $record  Form record.
	 * @param \ElementorPro\Modules\Forms\Classes\Ajax_Handler $handler Ajax handler.
	 * @throws \Exception When the submission cannot be saved.
	 */
	public function run( $record, $handler ) {
		$meta    = $record->get_form_meta( array_merge( array( 'page_url', 'page_title' ), (array) $record->get_form_settings( 'submissions_metadata' ) ) );
		$actions = array_diff( (array) $record->get_form_settings( 'submit_actions' ), array( $this->get_name() ) );
		$post_id = (int) $record->get_form_settings( 'form_post_id' );
		$form    = $handler->get_current_form();
		$name    = (string) $record->get_form_settings( 'form_name' );

		$this->succeeded     = 0;
		$this->submission_id = Query::add_submission(
			array(
				'main_meta_id'            => 0,
				'post_id'                 => $post_id,
				'referer'                 => remove_query_arg( array( 'preview_id', 'preview_nonce', 'preview' ), $meta['page_url']['value'] ),
				'referer_title'           => $meta['page_title']['value'],
				'element_id'              => $form['id'],
				'form_name'               => $name,
				'campaign_id'             => 0,
				'user_id'                 => get_current_user_id(),
				'user_ip'                 => empty( $meta['remote_ip'] ) ? '' : $meta['remote_ip']['value'],
				'user_agent'              => empty( $meta['user_agent'] ) ? '' : $meta['user_agent']['value'],
				'actions_count'           => count( $actions ),
				'actions_succeeded_count' => 0,
				'meta'                    => wp_json_encode( array( 'edit_post_id' => $record->get_form_settings( 'edit_post_id' ) ) ),
			),
			$record->get_readable_fields()
		);

		if ( ! $this->submission_id ) {
			// Nothing was stored: say so instead of showing the visitor a success message.
			global $wpdb;
			throw new \Exception( 'Could not save the submission.' . ( $wpdb->last_error ? ' ' . $wpdb->last_error : '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
		}

		// Lets the snapshot see what a visitor saw: add-ons adjust labels and options while the form renders.
		$widget = $this->form_widget( $form );
		$fields = array();
		foreach ( array_values( (array) $record->get_form_settings( 'form_fields' ) ) as $index => $field ) {
			if ( $widget ) {
				$field = $this->apply_render_filters( $field, $index, $widget );
			}
			$mapped = array(
				'id'    => $field['custom_id'],
				'type'  => $field['field_type'],
				'label' => $field['field_label'],
			);
			if ( isset( $field['field_options'] ) ) {
				$mapped['options'] = preg_split( '/(\r\n|\n|\r)/', $field['field_options'] );
			}
			if ( isset( $field['allow_multiple'] ) ) {
				$mapped['is_multiple'] = 'true' === $field['allow_multiple'];
			}
			$fields[] = $mapped;
		}
		Snapshots::save(
			$post_id,
			$form['id'],
			array(
				'name'   => $name,
				'fields' => $fields,
			)
		);
	}

	/**
	 * The form widget the submission came from.
	 *
	 * @param array $form Form element data.
	 * @return object|null
	 */
	private function form_widget( $form ) {
		if ( ! class_exists( '\Elementor\Plugin' ) || empty( \Elementor\Plugin::$instance->elements_manager ) ) {
			return null;
		}
		$widget = \Elementor\Plugin::$instance->elements_manager->create_element_instance( $form + array( 'elType' => 'widget' ) );
		return $widget ? $widget : null;
	}

	/**
	 * Runs the filters the form applies to a field when it renders.
	 *
	 * @param array  $field  Field settings.
	 * @param int    $index  Field position.
	 * @param object $widget Form widget.
	 * @return array
	 */
	private function apply_render_filters( $field, $index, $widget ) {
		$type = isset( $field['field_type'] ) ? $field['field_type'] : '';
		foreach ( Module::instance()->fields() as $type_handler ) {
			$field = $type_handler->filter_item( $field, $index, $widget );
		}
		$field = apply_filters( 'openbuilder/forms/render/item', $field, $index, $widget );
		$field = apply_filters( "openbuilder/forms/render/item/{$type}", $field, $index, $widget );
		$field = \OpenBuilder\Compat\ProHooks::filter( "elementor_pro/forms/render/item/{$type}", $field, $index, $widget );

		return $field;
	}

	/**
	 * Logs another action's outcome.
	 *
	 * @param Action_Base     $action    Action.
	 * @param \Throwable|null $exception Failure.
	 */
	public function log_action( $action, $exception = null ) {
		if ( ! $this->submission_id || $action->get_name() === $this->get_name() ) {
			return;
		}
		if ( $exception ) {
			Query::add_action_log( $this->submission_id, $action, Query::LOG_FAILED, $exception->getMessage() );
			return;
		}
		if ( ! empty( $action->skipped ) ) {
			Query::add_action_log( $this->submission_id, $action, Query::LOG_FAILED, $action->skipped );
			$action->skipped = '';
			return;
		}
		++$this->succeeded;
		Query::update_submission( $this->submission_id, array( 'actions_succeeded_count' => $this->succeeded ) );
		Query::add_action_log( $this->submission_id, $action, Query::LOG_SUCCESS );
	}
}
