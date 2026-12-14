<?php
/**
 * Query builder that returns models.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Notes\Database\Query;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Query builder whose rows come back as instances of a model class.
 */
class Model_Query_Builder extends Query_Builder {

	/**
	 * Model class.
	 *
	 * @var string
	 */
	public $model;

	/**
	 * Whether rows become models. Off for counts and plucks.
	 *
	 * @var bool
	 */
	public $return_as_model = true;

	/**
	 * Constructor.
	 *
	 * @param string     $model_classname Model class.
	 * @param \wpdb|null $connection      Connection.
	 */
	public function __construct( $model_classname, ?\wpdb $connection = null ) {
		$this->set_model( $model_classname );

		parent::__construct( $connection );
	}

	/**
	 * Sets the model class.
	 *
	 * @param string $model_classname Model class.
	 * @return $this
	 */
	public function set_model( $model_classname ) {
		$this->model = $model_classname;
		return $this;
	}

	/**
	 * Returns plain rows instead of models.
	 *
	 * @return $this
	 */
	public function disable_model_initiation() {
		$this->return_as_model = false;
		return $this;
	}

	/**
	 * {@inheritdoc}
	 *
	 * @return array
	 */
	public function get() {
		$rows = $this->get_rows();

		if ( ! $this->return_as_model ) {
			return $rows;
		}

		$class = $this->model;
		$db    = $this->db;
		return array_map(
			static function ( $row ) use ( $class, $db ) {
				return ( new $class( $row ) )->set_connection( $db );
			},
			$rows
		);
	}
}
