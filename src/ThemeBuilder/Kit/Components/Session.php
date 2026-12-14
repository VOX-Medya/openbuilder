<?php
/**
 * What one component created during one kit import.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\ThemeBuilder\Kit\Components;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Tracks the resources a component creates in an import session, and takes them away again.
 *
 * Posts and terms are tagged with the session ID (the same marker Elementor's own runners use) and listed;
 * files and folders under the uploads folder are listed. A revert removes a resource only when
 *
 * - the record says this session created it,
 * - it still carries this session's marker (posts, terms) or lies inside the uploads folder (files), and
 * - nothing about it changed type since: a later duplicate that inherited the marker is not in the list.
 *
 * The list is plain JSON data, saved with Elementor's import session, and every value is cast on the way
 * back in, so a damaged or forged record cannot point a revert anywhere else.
 */
final class Session {

	/**
	 * Meta key Elementor's kit runners tag imported posts and terms with.
	 */
	const MARKER_META = '_elementor_import_session_id';

	/**
	 * Format of the saved record.
	 */
	const VERSION = 1;

	/**
	 * Import session ID.
	 *
	 * @var string
	 */
	private $session_id;

	/**
	 * Component name.
	 *
	 * @var string
	 */
	private $component;

	/**
	 * User who ran the import.
	 *
	 * @var int
	 */
	private $user_id;

	/**
	 * Created resources, in creation order.
	 *
	 * @var array[]
	 */
	private $created = array();

	/**
	 * Component notes (JSON data).
	 *
	 * @var array
	 */
	private $extra = array();

	/**
	 * Why the import of the component failed; empty when it did not.
	 *
	 * @var string
	 */
	private $failure = '';

	/**
	 * Constructor; use begin() or from_metadata().
	 *
	 * @param string $session_id Import session ID.
	 * @param string $component  Component name.
	 * @param int    $user_id    Importing user.
	 */
	private function __construct( $session_id, $component, $user_id ) {
		$this->session_id = $session_id;
		$this->component  = $component;
		$this->user_id    = $user_id;
	}

	/**
	 * Whether a value can be an import session ID.
	 *
	 * @param mixed $session_id Value.
	 * @return bool
	 */
	public static function is_valid_id( $session_id ) {
		return is_string( $session_id ) && 1 === preg_match( '/^[A-Za-z0-9_-]{1,100}$/', $session_id );
	}

	/**
	 * Starts the record of a component in an import session.
	 *
	 * @param string   $session_id Import session ID.
	 * @param string   $component  Component name.
	 * @param int|null $user_id    Importing user; null for the current user.
	 * @return Session
	 * @throws \InvalidArgumentException When the session ID or the name is not valid.
	 */
	public static function begin( $session_id, $component, $user_id = null ) {
		if ( ! self::is_valid_id( $session_id ) || '' === Safe_Input::slug( $component, 48 ) ) {
			throw new \InvalidArgumentException( 'The import session is not valid.' );
		}
		return new self( $session_id, $component, null === $user_id ? get_current_user_id() : (int) $user_id );
	}

	/**
	 * Rebuilds a record from what the import saved.
	 *
	 * @param string $session_id Session being reverted.
	 * @param string $component  Component name.
	 * @param array  $metadata   Saved record.
	 * @return Session
	 * @throws \InvalidArgumentException When the record does not belong to this session and component.
	 */
	public static function from_metadata( $session_id, $component, array $metadata ) {
		if ( ! self::is_valid_id( $session_id ) || '' === Safe_Input::slug( $component, 48 ) ) {
			throw new \InvalidArgumentException( 'The import session is not valid.' );
		}
		// A record copied from another session or component is not this session's to revert.
		if ( ! isset( $metadata['session'], $metadata['component'] ) || $metadata['session'] !== $session_id || $metadata['component'] !== $component ) {
			throw new \InvalidArgumentException( 'The record belongs to another import session.' );
		}

		$session          = new self( $session_id, $component, isset( $metadata['user'] ) ? (int) $metadata['user'] : 0 );
		$session->failure = isset( $metadata['failure'] ) && is_string( $metadata['failure'] ) ? $metadata['failure'] : '';
		$session->extra   = isset( $metadata['extra'] ) && is_array( $metadata['extra'] ) ? $metadata['extra'] : array();

		$created = isset( $metadata['created'] ) && is_array( $metadata['created'] ) ? $metadata['created'] : array();
		foreach ( $created as $entry ) {
			$clean = self::clean_entry( $entry );
			if ( $clean ) {
				$session->created[] = $clean;
			}
		}
		return $session;
	}

	/**
	 * Casts one record entry; false when it is not a valid entry.
	 *
	 * @param mixed $entry Entry.
	 * @return array|false
	 */
	private static function clean_entry( $entry ) {
		if ( ! is_array( $entry ) || empty( $entry['type'] ) ) {
			return false;
		}
		switch ( $entry['type'] ) {
			case 'post':
				$id        = isset( $entry['id'] ) ? Safe_Input::id( $entry['id'] ) : 0;
				$post_type = isset( $entry['post_type'] ) ? Safe_Input::slug( $entry['post_type'], 20 ) : '';
				return $id && '' !== $post_type ? array(
					'type'      => 'post',
					'id'        => $id,
					'post_type' => $post_type,
				) : false;
			case 'term':
				$id       = isset( $entry['id'] ) ? Safe_Input::id( $entry['id'] ) : 0;
				$taxonomy = isset( $entry['taxonomy'] ) ? Safe_Input::slug( $entry['taxonomy'], 32 ) : '';
				return $id && '' !== $taxonomy ? array(
					'type'     => 'term',
					'id'       => $id,
					'taxonomy' => $taxonomy,
				) : false;
			case 'file':
			case 'dir':
				$path = isset( $entry['path'] ) && is_string( $entry['path'] ) ? $entry['path'] : '';
				return self::is_safe_upload_path( $path, 'dir' === $entry['type'] ) ? array(
					'type' => $entry['type'],
					'path' => $path,
				) : false;
		}
		return false;
	}

	/**
	 * Whether a path relative to the uploads folder is plain, and deep enough for a folder to be removed.
	 *
	 * @param string $path Relative path.
	 * @param bool   $dir  Whether it names a folder.
	 * @return bool
	 */
	private static function is_safe_upload_path( $path, $dir ) {
		if ( '' === $path || strlen( $path ) > 400 || preg_match( '/[\x00-\x1F\x7F\\\\:*?"<>|]/', $path ) ) {
			return false;
		}
		$segments = explode( '/', $path );
		foreach ( $segments as $segment ) {
			// No empty, hidden or parent segment: the path stays below the uploads folder.
			if ( '' === $segment || '.' === $segment[0] ) {
				return false;
			}
		}
		// A folder is removed with everything in it: never a top level folder such as `elementor`.
		return ! $dir || count( $segments ) >= 2;
	}

	/**
	 * Import session ID.
	 *
	 * @return string
	 */
	public function get_id() {
		return $this->session_id;
	}

	/**
	 * Component name.
	 *
	 * @return string
	 */
	public function get_component() {
		return $this->component;
	}

	/**
	 * User who ran the import.
	 *
	 * @return int
	 */
	public function get_user_id() {
		return $this->user_id;
	}

	/**
	 * Tags a post with the session and lists it. Call it for posts the import created, never for reused ones.
	 *
	 * @param int $post_id Post ID.
	 * @return bool False when the post does not exist.
	 */
	public function track_post( $post_id ) {
		$post = get_post( (int) $post_id );
		if ( ! $post ) {
			return false;
		}
		update_post_meta( $post->ID, self::MARKER_META, $this->session_id );
		$this->created[] = array(
			'type'      => 'post',
			'id'        => (int) $post->ID,
			'post_type' => $post->post_type,
		);
		return true;
	}

	/**
	 * Tags a term with the session and lists it.
	 *
	 * @param int    $term_id  Term ID.
	 * @param string $taxonomy Taxonomy.
	 * @return bool False when the term does not exist.
	 */
	public function track_term( $term_id, $taxonomy ) {
		$term = get_term( (int) $term_id, (string) $taxonomy );
		if ( ! $term || is_wp_error( $term ) ) {
			return false;
		}
		update_term_meta( $term->term_id, self::MARKER_META, $this->session_id );
		$this->created[] = array(
			'type'     => 'term',
			'id'       => (int) $term->term_id,
			'taxonomy' => $term->taxonomy,
		);
		return true;
	}

	/**
	 * Lists a file the import wrote under the uploads folder.
	 *
	 * @param string $path Absolute path.
	 * @return bool False when the file is missing or outside the uploads folder.
	 */
	public function track_file( $path ) {
		return $this->track_path( $path, 'file' );
	}

	/**
	 * Lists a folder the import made under the uploads folder (removed with its content on revert).
	 *
	 * @param string $path Absolute path.
	 * @return bool False when the folder is missing, outside the uploads folder or a top level folder.
	 */
	public function track_directory( $path ) {
		return $this->track_path( $path, 'dir' );
	}

	/**
	 * Lists a path under the uploads folder.
	 *
	 * @param string $path Absolute path.
	 * @param string $type `file` or `dir`.
	 * @return bool
	 */
	private function track_path( $path, $type ) {
		$relative = self::relative_to_uploads( (string) $path );
		if ( '' === $relative || ! self::is_safe_upload_path( $relative, 'dir' === $type ) ) {
			return false;
		}
		$this->created[] = array(
			'type' => $type,
			'path' => $relative,
		);
		return true;
	}

	/**
	 * Path of an existing file or folder relative to the uploads folder; empty when it lies outside or is a link.
	 *
	 * @param string $path Absolute path.
	 * @return string
	 */
	private static function relative_to_uploads( $path ) {
		if ( '' === $path || is_link( $path ) ) {
			return '';
		}
		$uploads = wp_get_upload_dir();
		$base    = empty( $uploads['basedir'] ) ? false : realpath( $uploads['basedir'] );
		$real    = realpath( $path );
		if ( false === $base || false === $real ) {
			return '';
		}
		$base = rtrim( $base, '/\\' ) . DIRECTORY_SEPARATOR;
		if ( 0 !== strpos( $real, $base ) ) {
			return '';
		}
		return str_replace( DIRECTORY_SEPARATOR, '/', substr( $real, strlen( $base ) ) );
	}

	/**
	 * Absolute path of a listed upload.
	 *
	 * @param string $relative Path relative to the uploads folder.
	 * @return string Empty when the uploads folder is unknown.
	 */
	private static function absolute_upload_path( $relative ) {
		$uploads = wp_get_upload_dir();
		return empty( $uploads['basedir'] ) ? '' : rtrim( $uploads['basedir'], '/\\' ) . '/' . $relative;
	}

	/**
	 * Whether anything is listed.
	 *
	 * @return bool
	 */
	public function has_created() {
		return (bool) $this->created;
	}

	/**
	 * IDs of the listed posts or terms, or paths of the listed files or folders.
	 *
	 * @param string $type `post`, `term`, `file` or `dir`.
	 * @return array
	 */
	public function get_created( $type ) {
		$found = array();
		foreach ( $this->created as $entry ) {
			if ( $entry['type'] === $type ) {
				$found[] = isset( $entry['id'] ) ? $entry['id'] : $entry['path'];
			}
		}
		return $found;
	}

	/**
	 * Whether the session listed a post and the post still carries the session marker.
	 *
	 * @param int $post_id Post ID.
	 * @return bool
	 */
	public function owns_post( $post_id ) {
		$post_id = (int) $post_id;
		if ( ! in_array( $post_id, $this->get_created( 'post' ), true ) ) {
			return false;
		}
		return (string) get_post_meta( $post_id, self::MARKER_META, true ) === $this->session_id;
	}

	/**
	 * Keeps a note that the component needs on revert (a previous value, a name). Plain JSON data only.
	 *
	 * @param string $key   Note name.
	 * @param mixed  $value Scalar, or an array of scalars and arrays.
	 */
	public function set_extra( $key, $value ) {
		$key = Safe_Input::slug( strtolower( str_replace( '_', '-', (string) $key ) ) );
		if ( '' === $key ) {
			return;
		}
		$encoded = wp_json_encode( $value );
		if ( false === $encoded ) {
			return;
		}
		$this->extra[ $key ] = json_decode( $encoded, true );
	}

	/**
	 * A note saved with set_extra().
	 *
	 * @param string $key     Note name.
	 * @param mixed  $default Value when there is none.
	 * @return mixed
	 */
	public function get_extra( $key, $default = null ) {
		$key = Safe_Input::slug( strtolower( str_replace( '_', '-', (string) $key ) ) );
		return array_key_exists( $key, $this->extra ) ? $this->extra[ $key ] : $default;
	}

	/**
	 * Records why the component failed.
	 *
	 * @param string $message Reason.
	 */
	public function set_failure( $message ) {
		$this->failure = Safe_Input::text( $message, 500 );
	}

	/**
	 * Why the component failed; empty when it did not.
	 *
	 * @return string
	 */
	public function get_failure() {
		return $this->failure;
	}

	/**
	 * The record that is saved with Elementor's import session.
	 *
	 * @return array
	 */
	public function to_metadata() {
		return array(
			'v'         => self::VERSION,
			'session'   => $this->session_id,
			'component' => $this->component,
			'user'      => $this->user_id,
			'created'   => $this->created,
			'extra'     => $this->extra,
			'failure'   => $this->failure,
		);
	}

	/**
	 * Removes what the session created and is still the session's to remove.
	 *
	 * @return array[] One entry per listed resource: `type`, `ref`, `removed` and, when kept, `reason`.
	 */
	public function revert_tracked() {
		$report = array();

		foreach ( array_reverse( $this->created ) as $entry ) {
			switch ( $entry['type'] ) {
				case 'post':
					$report[] = $this->revert_post( $entry );
					break;
				case 'term':
					$report[] = $this->revert_term( $entry );
					break;
				default:
					$report[] = $this->revert_path( $entry );
			}
		}

		// What was removed is no longer listed; what was kept stays listed so a second revert reports it again.
		$removed = array();
		foreach ( $report as $row ) {
			if ( $row['removed'] ) {
				$removed[ $row['type'] . ':' . $row['ref'] ] = true;
			}
		}
		$this->created = array_values(
			array_filter(
				$this->created,
				static function ( $entry ) use ( $removed ) {
					$ref = isset( $entry['id'] ) ? $entry['id'] : $entry['path'];
					return ! isset( $removed[ $entry['type'] . ':' . $ref ] );
				}
			)
		);

		return $report;
	}

	/**
	 * Removes a listed post when it is still the session's.
	 *
	 * @param array $entry Record entry.
	 * @return array Report row.
	 */
	private function revert_post( array $entry ) {
		$row  = array(
			'type'    => 'post',
			'ref'     => $entry['id'],
			'removed' => false,
		);
		$post = get_post( $entry['id'] );
		if ( ! $post ) {
			$row['removed'] = true;
			$row['reason']  = 'gone';
			return $row;
		}
		if ( $post->post_type !== $entry['post_type'] ) {
			$row['reason'] = 'type changed';
			return $row;
		}
		if ( (string) get_post_meta( $post->ID, self::MARKER_META, true ) !== $this->session_id ) {
			$row['reason'] = 'not tagged with this session';
			return $row;
		}

		$deleted        = 'attachment' === $post->post_type ? wp_delete_attachment( $post->ID, true ) : wp_delete_post( $post->ID, true );
		$row['removed'] = (bool) $deleted;
		if ( ! $deleted ) {
			$row['reason'] = 'delete failed';
		}
		return $row;
	}

	/**
	 * Removes a listed term when it is still the session's.
	 *
	 * @param array $entry Record entry.
	 * @return array Report row.
	 */
	private function revert_term( array $entry ) {
		$row  = array(
			'type'    => 'term',
			'ref'     => $entry['id'],
			'removed' => false,
		);
		$term = get_term( $entry['id'], $entry['taxonomy'] );
		if ( ! $term || is_wp_error( $term ) ) {
			$row['removed'] = true;
			$row['reason']  = 'gone';
			return $row;
		}
		if ( (string) get_term_meta( $term->term_id, self::MARKER_META, true ) !== $this->session_id ) {
			$row['reason'] = 'not tagged with this session';
			return $row;
		}
		$deleted        = wp_delete_term( $term->term_id, $term->taxonomy );
		$row['removed'] = true === $deleted;
		if ( true !== $deleted ) {
			$row['reason'] = 'delete failed';
		}
		return $row;
	}

	/**
	 * Removes a listed file or folder when it still lies inside the uploads folder.
	 *
	 * @param array $entry Record entry.
	 * @return array Report row.
	 */
	private function revert_path( array $entry ) {
		$row = array(
			'type'    => $entry['type'],
			'ref'     => $entry['path'],
			'removed' => false,
		);

		$absolute = self::absolute_upload_path( $entry['path'] );
		if ( '' === $absolute || ( ! file_exists( $absolute ) && ! is_link( $absolute ) ) ) {
			$row['removed'] = true;
			$row['reason']  = 'gone';
			return $row;
		}
		// The record names a path; what lies there now must still be inside the uploads folder and not a link.
		if ( '' === self::relative_to_uploads( $absolute ) ) {
			$row['reason'] = 'outside the uploads folder';
			return $row;
		}

		$row['removed'] = 'dir' === $entry['type'] ? self::remove_tree( $absolute ) : wp_delete_file_from_directory( $absolute, dirname( $absolute ) );
		if ( ! $row['removed'] ) {
			$row['reason'] = 'delete failed';
		}
		return $row;
	}

	/**
	 * Removes a folder and its content; links inside are removed as links, never followed.
	 *
	 * @param string $dir Absolute path of a folder inside the uploads folder.
	 * @return bool
	 */
	private static function remove_tree( $dir ) {
		$names = scandir( $dir );
		if ( false === $names ) {
			return false;
		}
		foreach ( $names as $name ) {
			if ( '.' === $name || '..' === $name ) {
				continue;
			}
			$path = $dir . '/' . $name;
			if ( is_dir( $path ) && ! is_link( $path ) ) {
				self::remove_tree( $path );
			} else {
				wp_delete_file( $path );
			}
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- A folder this import created.
		return rmdir( $dir );
	}

	/**
	 * Takes away everything listed so far; used when the component fails half way.
	 *
	 * @return array[] Report rows of revert_tracked().
	 */
	public function rollback() {
		return $this->revert_tracked();
	}
}
