<?php
/**
 * WordPress privacy tools for Notes: export and erase.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Notes\User;

use OpenBuilder\Widgets\Notes\Database\Models\Note;
use OpenBuilder\Widgets\Notes\Database\Query\Query_Builder;
use OpenBuilder\Widgets\Notes\Module;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Personal data of a person, found by e-mail address: the notes and replies they wrote, trashed ones
 * included. The exporter is the premium add-on's (same key, same fields, plus the post). The eraser is
 * additional: it keeps the thread but removes the person from it.
 */
class Personal_Data {

	const WP_KEY = 'elementor-notes';

	/**
	 * Notes per export or erase page.
	 */
	const PER_PAGE = 100;

	/**
	 * Hooks.
	 */
	public function register() {
		add_filter( 'wp_privacy_personal_data_exporters', array( $this, 'add_exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( $this, 'add_eraser' ) );
	}

	/**
	 * Registers the exporter.
	 *
	 * @param array $exporters Exporters.
	 * @return array
	 */
	public function add_exporter( $exporters ) {
		$exporters[ self::WP_KEY ] = array(
			'exporter_friendly_name' => $this->get_title(),
			'callback'               => array( $this, 'export_data' ),
		);

		return $exporters;
	}

	/**
	 * Registers the eraser.
	 *
	 * @param array $erasers Erasers.
	 * @return array
	 */
	public function add_eraser( $erasers ) {
		$erasers[ self::WP_KEY ] = array(
			'eraser_friendly_name' => $this->get_title(),
			'callback'             => array( $this, 'erase_data' ),
		);

		return $erasers;
	}

	/**
	 * Title of the group.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'OpenBuilder Notes', 'openbuilder' );
	}

	/**
	 * Exports the notes of the person with this e-mail address.
	 *
	 * @param string $email Address.
	 * @param int    $page  Page, from 1.
	 * @return array
	 */
	public function export_data( $email, $page = 1 ) {
		$user_id = $this->find_user_id( $email );

		if ( ! $user_id ) {
			return array(
				'data' => array(),
				'done' => true,
			);
		}

		$page  = max( 1, (int) $page );
		$notes = Note::query()
			->with_trashed()
			->where( 'author_id', '=', $user_id )
			->order_by( 'id', 'asc' )
			->limit( self::PER_PAGE )
			->offset( ( $page - 1 ) * self::PER_PAGE )
			->get();

		$data = array();
		foreach ( $notes as $note ) {
			$data[] = array(
				'group_id'    => self::WP_KEY,
				'group_label' => $this->get_title(),
				'item_id'     => self::WP_KEY . '-' . $note->id,
				'data'        => array(
					array(
						'name'  => __( 'ID', 'openbuilder' ),
						'value' => $note->id,
					),
					array(
						'name'  => __( 'Parent ID', 'openbuilder' ),
						'value' => $note->parent_id,
					),
					array(
						'name'  => __( 'Post ID', 'openbuilder' ),
						'value' => $note->post_id,
					),
					array(
						'name'  => __( 'Status', 'openbuilder' ),
						'value' => $note->status,
					),
					array(
						'name'  => __( 'Content', 'openbuilder' ),
						'value' => html_entity_decode( (string) $note->content, ENT_QUOTES, 'UTF-8' ),
					),
					array(
						'name'  => __( 'Created At', 'openbuilder' ),
						'value' => $note->created_at instanceof \DateTimeInterface ? $note->created_at->format( 'Y-m-d H:i:s' ) : (string) $note->created_at,
					),
				),
			);
		}

		return array(
			'data' => $data,
			'done' => count( $notes ) < self::PER_PAGE,
		);
	}

	/**
	 * Erases the person from their notes: the text is replaced, the author link and name are removed
	 * and the read marks and mentions are deleted. Threads and replies of other people stay readable.
	 *
	 * @param string $email Address.
	 * @param int    $page  Page, from 1 (every call works on what is left, so the page is not used).
	 * @return array
	 */
	public function erase_data( $email, $page = 1 ) {
		unset( $page );

		$result  = array(
			'items_removed'  => false,
			'items_retained' => false,
			'messages'       => array(),
			'done'           => true,
		);
		$user_id = $this->find_user_id( $email );

		if ( ! $user_id ) {
			return $result;
		}

		$ids = Note::query()
			->with_trashed()
			->where( 'author_id', '=', $user_id )
			->select( array( 'id' ) )
			->disable_model_initiation()
			->limit( self::PER_PAGE )
			->pluck( 'id' );

		if ( $ids ) {
			$changed = Note::query()
				->with_trashed()
				->where_in( 'id', array_map( 'intval', $ids ) )
				->update(
					array(
						'author_id'           => null,
						'author_display_name' => __( 'Anonymous', 'openbuilder' ),
						'content'             => __( '[Content erased at the author\'s request]', 'openbuilder' ),
					)
				);

			$result['items_removed'] = $changed > 0;
			$result['done']          = count( $ids ) < self::PER_PAGE;
		}

		// Read marks and mentions point at the person too.
		$relations = ( new Query_Builder() )
			->from( Module::TABLE_NOTES_USERS_RELATIONS )
			->where( 'user_id', '=', $user_id )
			->delete();

		if ( $relations ) {
			$result['items_removed'] = true;
		}

		if ( $result['done'] ) {
			$result['messages'][] = __( 'Notes of this person were anonymised. Notes by other people that mention them by name were left unchanged.', 'openbuilder' );
		}

		return $result;
	}

	/**
	 * User ID for an address, or 0.
	 *
	 * @param string $email Address.
	 * @return int
	 */
	protected function find_user_id( $email ) {
		$user = get_user_by( 'email', (string) $email );

		return $user ? (int) $user->ID : 0;
	}
}
