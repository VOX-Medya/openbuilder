<?php
/**
 * Dynamic tag: Request Parameter.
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
 * A GET, POST or query var value.
 */
class Request_Parameter extends \Elementor\Core\DynamicTags\Tag {

	use \OpenBuilder\DynamicTags\Advanced_Output;

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'request-arg';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Request Parameter', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_group() {
		return Module::SITE_GROUP;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_categories() {
		return array( TagsModule::TEXT_CATEGORY, TagsModule::POST_META_CATEGORY );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function register_controls() {
		$this->add_control(
			'request_type',
			array(
				'label'   => __( 'Type', 'openbuilder' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'get',
				'options' => array(
					'get'       => 'Get',
					'post'      => 'Post',
					'query_var' => 'Query Var',
				),
			)
		);

		$this->add_control(
			'param_name',
			array(
				'label' => __( 'Parameter Name', 'openbuilder' ),
				'type'  => Controls_Manager::TEXT,
				'ai'    => array( 'active' => false ),
			)
		);
	}

	/**
	 * Sanitized value from a request array.
	 *
	 * @param array  $source Request array.
	 * @param string $name   Key.
	 * @return mixed
	 */
	private function from_request( array $source, $name ) {
		if ( ! isset( $source[ $name ] ) ) {
			return '';
		}
		return wp_kses_post_deep( wp_unslash( $source[ $name ] ) );
	}

	/**
	 * {@inheritdoc}
	 */
	public function render() {
		$settings = $this->get_settings();
		$type     = isset( $settings['request_type'] ) ? strtoupper( (string) $settings['request_type'] ) : '';
		$name     = isset( $settings['param_name'] ) ? $settings['param_name'] : '';

		if ( ! $name || ! $type ) {
			return;
		}

		$value = '';
		if ( 'POST' === $type ) {
			$value = $this->from_request( $_POST, $name ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Read only, printed escaped.
		} elseif ( 'GET' === $type ) {
			$value = $this->from_request( $_GET, $name ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read only, printed escaped.
		} elseif ( 'QUERY_VAR' === $type ) {
			$value = get_query_var( $name );
		}

		echo htmlentities( wp_kses_post( $value ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Encoded by htmlentities().
	}
}
