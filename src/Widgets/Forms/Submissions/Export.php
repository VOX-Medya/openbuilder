<?php
/**
 * CSV export of form submissions.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Forms\Submissions;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Builds the rows of an export and protects spreadsheet programs from formulas in visitor input.
 */
class Export {

	/**
	 * Most submissions in one file.
	 */
	const LIMIT = 10000;

	/**
	 * Header row and one row per submission, newest first.
	 *
	 * @param array $args status (all|trash) and search, as on the list.
	 * @return array[] Rows of plain strings.
	 */
	public static function rows( array $args ) {
		$submissions = array();
		$page        = 1;
		do {
			$batch       = Query::get_submissions(
				array(
					'status'   => isset( $args['status'] ) ? $args['status'] : 'all',
					'search'   => isset( $args['search'] ) ? $args['search'] : '',
					'form'     => isset( $args['form'] ) ? $args['form'] : '',
					'after'    => isset( $args['after'] ) ? $args['after'] : '',
					'before'   => isset( $args['before'] ) ? $args['before'] : '',
					'page'     => $page,
					'per_page' => 500,
				)
			);
			$submissions = array_merge( $submissions, $batch['rows'] );
			++$page;
		} while ( count( $batch['rows'] ) === 500 && count( $submissions ) < self::LIMIT );
		$submissions = array_slice( $submissions, 0, self::LIMIT );

		$values = array();
		foreach ( array_chunk( wp_list_pluck( $submissions, 'id' ), 500 ) as $ids ) {
			$values += Query::get_values( $ids );
		}

		// One column per field name, in the order the fields first appear.
		$keys = array();
		foreach ( $values as $pairs ) {
			foreach ( $pairs as $pair ) {
				$keys[ (string) $pair['key'] ] = true;
			}
		}
		$keys = array_keys( $keys );

		$rows = array(
			array_merge(
				array( __( 'ID', 'openbuilder' ), __( 'Form', 'openbuilder' ), __( 'Page', 'openbuilder' ), __( 'Page address', 'openbuilder' ), __( 'Date', 'openbuilder' ) ),
				$keys
			),
		);
		foreach ( $submissions as $submission ) {
			$submission = (array) $submission;
			$by_key     = array();
			foreach ( isset( $values[ (int) $submission['id'] ] ) ? $values[ (int) $submission['id'] ] : array() as $pair ) {
				$key            = (string) $pair['key'];
				$by_key[ $key ] = isset( $by_key[ $key ] ) ? $by_key[ $key ] . ', ' . $pair['value'] : (string) $pair['value'];
			}
			$row = array(
				(string) $submission['id'],
				(string) $submission['form_name'],
				(string) $submission['referer_title'],
				(string) $submission['referer'],
				(string) $submission['created_at'],
			);
			foreach ( $keys as $key ) {
				$row[] = isset( $by_key[ $key ] ) ? $by_key[ $key ] : '';
			}
			$rows[] = array_map( array( __CLASS__, 'safe_cell' ), $row );
		}

		return $rows;
	}

	/**
	 * A cell that a spreadsheet program will not run as a formula.
	 *
	 * Visitors choose what they type into a form. A value that starts with =, +, - or @ would be
	 * calculated when the file is opened, so it gets a leading apostrophe and stays text.
	 *
	 * @param string $value Cell value.
	 * @return string
	 */
	public static function safe_cell( $value ) {
		$value = (string) $value;
		if ( '' !== $value && false !== strpos( "=+-@\t\r", $value[0] ) ) {
			return "'" . $value;
		}
		return $value;
	}

	/**
	 * Sends the file to the browser and ends the request.
	 *
	 * @param array $args status and search.
	 */
	public static function download( array $args ) {
		$rows = self::rows( $args );

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="form-submissions-' . gmdate( 'Y-m-d' ) . '.csv"' );
		header( 'X-Content-Type-Options: nosniff' );

		$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- Output stream, not a file.
		fwrite( $out, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- Byte order mark, so spreadsheet programs read UTF-8.
		foreach ( $rows as $row ) {
			fputcsv( $out, $row, ',', '"', '' );
		}
		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		exit;
	}
}
