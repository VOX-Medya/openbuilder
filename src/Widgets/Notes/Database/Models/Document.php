<?php
/**
 * Document row, as Notes needs it.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Notes\Database\Models;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A post with its Elementor document type.
 */
class Document extends Model_Base {

	// Elementor's Document::TYPE_META_KEY, spelled out so the model works while Elementor loads.
	const TYPE_META_KEY = '_elementor_template_type';

	/**
	 * Post ID.
	 *
	 * @var int
	 */
	public $ID;

	/**
	 * Document type, such as "wp-page".
	 *
	 * @var string|null
	 */
	public $type;

	/**
	 * Casts.
	 *
	 * @var array
	 */
	protected static $casts = array(
		'ID' => self::TYPE_INTEGER,
	);

	/**
	 * {@inheritdoc}
	 *
	 * @param \wpdb|null $connection Connection.
	 * @return \OpenBuilder\Widgets\Notes\Database\Query\Query_Builder
	 */
	public static function query( ?\wpdb $connection = null ) {
		return parent::query( $connection )
			->select(
				array(
					'ID',
					'type' => 'postmeta.meta_value',
				)
			)
			->left_join( 'postmeta', 'postmeta', 'posts.ID', '=', 'postmeta.post_id', array( 'meta_key' => self::TYPE_META_KEY ) ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
	}

	/**
	 * Table name.
	 *
	 * @return string
	 */
	public static function get_table() {
		return 'posts';
	}

	/**
	 * Name of the document type, if Elementor knows it.
	 *
	 * @return string|null
	 */
	public function get_type_title() {
		if ( ! $this->type || ! class_exists( '\Elementor\Plugin' ) || ! \Elementor\Plugin::$instance->documents ) {
			return null;
		}

		$class = \Elementor\Plugin::$instance->documents->get_document_type( $this->type );

		return $class ? $class::get_title() : null;
	}

	/**
	 * {@inheritdoc}
	 */
	#[\ReturnTypeWillChange]
	public function jsonSerialize() {
		return array(
			'id'         => $this->ID,
			'type'       => $this->type,
			'type_title' => $this->get_type_title(),
		);
	}
}
