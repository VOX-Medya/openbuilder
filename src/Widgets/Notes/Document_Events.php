<?php
/**
 * Keeps Notes in step with the documents they belong to.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Notes;

use OpenBuilder\Widgets\Notes\Database\Models\Note;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * - Elements removed from a page: their notes (and replies) are deleted.
 * - Page deleted for good: all its notes are deleted.
 * - Page trashed: its notes go to the trash; page restored: they come back.
 */
class Document_Events {

	/**
	 * Hooks.
	 */
	public function register() {
		add_action( 'updated_post_meta', array( $this, 'on_post_meta_changed' ), 10, 3 );
		add_action( 'deleted_post_meta', array( $this, 'on_post_meta_changed' ), 10, 3 );
		add_action( 'deleted_post', array( $this, 'on_post_deleted' ) );
		add_action( 'trashed_post', array( $this, 'on_post_trashed' ) );
		add_action( 'untrashed_post', array( $this, 'on_post_untrashed' ) );
	}

	/**
	 * Deletes the notes of elements that are no longer in the page.
	 *
	 * @param int|int[] $meta_id    Meta ID.
	 * @param int       $post_id    Post ID.
	 * @param string    $meta_key   Meta key.
	 */
	public function on_post_meta_changed( $meta_id, $post_id, $meta_key ) {
		if ( '_elementor_data' !== $meta_key ) {
			return;
		}

		$manager = class_exists( '\Elementor\Plugin' ) ? \Elementor\Plugin::$instance->documents : null;

		if ( ! $manager ) {
			return;
		}

		$document = $manager->get( (int) $post_id );

		// Revisions and autosaves hold copies of the page, not the page.
		if ( ! $document || $document->is_revision() ) {
			return;
		}

		$ids = $this->get_elements_ids( $document->get_elements_data() );

		// Only notes attached to an element, never a note of the page itself.
		Note::query()
			->where( 'post_id', '=', (int) $document->get_id() )
			->where( 'element_id', '!=', '' )
			->where_not_in( 'element_id', $ids )
			->delete( true );
	}

	/**
	 * A post was deleted for good.
	 *
	 * @param int $post_id Post ID.
	 */
	public function on_post_deleted( $post_id ) {
		Note::query()
			->with_trashed()
			->where( 'post_id', '=', (int) $post_id )
			->delete( true );
	}

	/**
	 * A post went to the trash.
	 *
	 * @param int $post_id Post ID.
	 */
	public function on_post_trashed( $post_id ) {
		Note::query()
			->where( 'post_id', '=', (int) $post_id )
			->trash();
	}

	/**
	 * A post came back from the trash.
	 *
	 * @param int $post_id Post ID.
	 */
	public function on_post_untrashed( $post_id ) {
		Note::query()
			->where( 'post_id', '=', (int) $post_id )
			->restore();
	}

	/**
	 * Every element ID in a tree of elements.
	 *
	 * @param array $elements Elements data.
	 * @return string[]
	 */
	protected function get_elements_ids( $elements ) {
		$ids = array();

		if ( ! is_array( $elements ) ) {
			return $ids;
		}

		foreach ( $elements as $element ) {
			if ( ! is_array( $element ) ) {
				continue;
			}

			if ( ! empty( $element['id'] ) ) {
				$ids[] = (string) $element['id'];
			}

			if ( ! empty( $element['elements'] ) ) {
				$ids = array_merge( $ids, $this->get_elements_ids( $element['elements'] ) );
			}
		}

		return $ids;
	}
}
