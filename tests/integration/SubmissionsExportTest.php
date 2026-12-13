<?php
/**
 * CSV export of form submissions (F09).
 *
 * @package OpenBuilder
 */

use OpenBuilder\Widgets\Forms\Submissions\Export;
use PHPUnit\Framework\TestCase;

/**
 * Cells that would run as a formula in a spreadsheet program stay text.
 */
class SubmissionsExportTest extends TestCase {

	/**
	 * @dataProvider cells
	 */
	public function test_cells_cannot_run_as_formulas( $value, $expected ) {
		$this->assertSame( $expected, Export::safe_cell( $value ) );
	}

	public function cells() {
		return array(
			'plain text'    => array( 'Ada Lovelace', 'Ada Lovelace' ),
			'empty'         => array( '', '' ),
			'formula'       => array( '=HYPERLINK("http://evil.example","x")', '\'=HYPERLINK("http://evil.example","x")' ),
			'plus'          => array( '+1+1', "'+1+1" ),
			'minus'         => array( '-2+3', "'-2+3" ),
			'at'            => array( '@SUM(A1)', "'@SUM(A1)" ),
			'tab'           => array( "\t=1+1", "'\t=1+1" ),
			'phone number'  => array( '0532 000 00 00', '0532 000 00 00' ),
			'address'       => array( 'ada@example.com', 'ada@example.com' ),
		);
	}

	public function test_export_has_a_header_and_one_column_per_field() {
		if ( ! \OpenBuilder\Widgets\Forms\Submissions\Query::tables_exist() ) {
			$this->markTestSkipped( 'The submissions tables do not exist on this site.' );
		}
		$rows = Export::rows( array( 'status' => 'all' ) );
		$this->assertGreaterThanOrEqual( 1, count( $rows ) );
		$this->assertSame( 'ID', $rows[0][0] );
		foreach ( $rows as $row ) {
			$this->assertCount( count( $rows[0] ), $row, 'Every row has the columns of the header.' );
		}
	}
}
