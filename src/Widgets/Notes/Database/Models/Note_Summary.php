<?php
/**
 * Notes per page.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Notes\Database\Models;

use OpenBuilder\Widgets\Notes\Database\Query\Note_Query_Builder;
use OpenBuilder\Widgets\Notes\Module;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One row per page that has notes, with the number of notes.
 */
class Note_Summary extends Model_Base {

	/**
	 * Relative URL of the page.
	 *
	 * @var string|null
	 */
	public $url = null;

	/**
	 * Absolute URL of the page.
	 *
	 * @var string|null
	 */
	public $full_url = null;

	/**
	 * Page title.
	 *
	 * @var string|null
	 */
	public $title = null;

	/**
	 * Number of notes on the page.
	 *
	 * @var int
	 */
	public $notes_count = 0;

	/**
	 * Post the route belongs to (0 when unknown).
	 *
	 * @var int
	 */
	public $route_post_id = 0;

	/**
	 * Casts.
	 *
	 * @var array
	 */
	protected static $casts = array(
		'notes_count'   => self::TYPE_INTEGER,
		'route_post_id' => self::TYPE_INTEGER,
	);

	/**
	 * Constructor.
	 *
	 * @param array $fields Fields.
	 */
	public function __construct( array $fields ) {
		$fields['full_url'] = get_site_url( null, isset( $fields['url'] ) ? $fields['url'] : '' );

		parent::__construct( $fields );
	}

	/**
	 * {@inheritdoc}
	 *
	 * @param \wpdb|null $connection Connection.
	 * @return Note_Query_Builder
	 */
	public static function query( ?\wpdb $connection = null ) {
		$table = static::get_table();

		return ( new Note_Query_Builder( $connection ) )
			->set_model( static::class )
			->from( $table )
			->select_raw( 'MAX(`' . $table . '`.`route_title`) AS `title`, `' . $table . '`.`route_url` AS `url`, MAX(`' . $table . '`.`route_post_id`) AS `route_post_id`' )
			->add_count_select( $table . '.id', 'notes_count' )
			->group_by( 'route_url' );
	}

	/**
	 * Table name.
	 *
	 * @return string
	 */
	public static function get_table() {
		return Module::TABLE_NOTES;
	}
}
