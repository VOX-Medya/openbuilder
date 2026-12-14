<?php
/**
 * Small prepared-SQL query builder for the Notes tables.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Notes\Database\Query;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Builds SELECT, INSERT, UPDATE and DELETE statements. Identifiers come from code and
 * are wrapped in backticks; every value is a placeholder bound by `$wpdb->prepare()`.
 *
 * Column names without a table part belong to the main table, so a joined table
 * cannot make them ambiguous.
 */
class Query_Builder {

	const COLUMN_BASIC = 'basic';
	const COLUMN_COUNT = 'count';

	/**
	 * WordPress tables that sit under the base prefix, read from `$wpdb`.
	 *
	 * @var string[]
	 */
	const CORE_TABLES = array( 'users', 'usermeta', 'posts', 'postmeta' );

	/**
	 * Connection.
	 *
	 * @var \wpdb
	 */
	protected $db;

	/**
	 * Main table, with the prefix.
	 *
	 * @var string
	 */
	protected $table = '';

	/**
	 * Alias of the main table.
	 *
	 * @var string
	 */
	protected $alias = '';

	/**
	 * Select expressions: array( sql, bindings ).
	 *
	 * @var array[]
	 */
	protected $columns = array();

	/**
	 * Joins: array( sql, bindings ).
	 *
	 * @var array[]
	 */
	protected $joins = array();

	/**
	 * Conditions: array( 'AND'|'OR', sql, bindings ).
	 *
	 * @var array[]
	 */
	protected $wheres = array();

	/**
	 * Group by expressions.
	 *
	 * @var string[]
	 */
	protected $groups = array();

	/**
	 * Having conditions: array( 'AND'|'OR', sql, bindings ).
	 *
	 * @var array[]
	 */
	protected $havings = array();

	/**
	 * Order by expressions.
	 *
	 * @var string[]
	 */
	protected $orders = array();

	/**
	 * Limit.
	 *
	 * @var int|null
	 */
	protected $limit = null;

	/**
	 * Offset.
	 *
	 * @var int|null
	 */
	protected $offset = null;

	/**
	 * Constructor.
	 *
	 * @param \wpdb|null $connection Connection. Defaults to the global one.
	 */
	public function __construct( ?\wpdb $connection = null ) {
		if ( ! $connection ) {
			global $wpdb;
			$connection = $wpdb;
		}
		$this->db = $connection;
	}

	/**
	 * Sets the main table.
	 *
	 * @param string      $table Name without the prefix.
	 * @param string|null $as    Alias. Defaults to the name.
	 * @return $this
	 */
	public function from( $table, $as = null ) {
		$this->table = $this->resolve_table( $table );
		$this->alias = $as ? $as : $table;
		return $this;
	}

	/**
	 * Same as from().
	 *
	 * @param string      $table Name without the prefix.
	 * @param string|null $as    Alias.
	 * @return $this
	 */
	public function table( $table, $as = null ) {
		return $this->from( $table, $as );
	}

	/**
	 * Replaces the selected columns.
	 *
	 * @param array  $columns List of columns; `alias => column` renames one.
	 * @param string $type   COLUMN_BASIC or COLUMN_COUNT (counts the first column).
	 * @return $this
	 */
	public function select( array $columns = array( '*' ), $type = self::COLUMN_BASIC ) {
		$this->columns = array();

		foreach ( $columns as $as => $column ) {
			$sql = $this->wrap( $column );
			if ( self::COLUMN_COUNT === $type ) {
				$sql = 'COUNT(' . $sql . ')';
			}
			if ( is_string( $as ) ) {
				$sql .= ' AS ' . $this->wrap_name( $as );
			}
			$this->columns[] = array( $sql, array() );
		}

		return $this;
	}

	/**
	 * Adds a select expression written in SQL. Only for fixed text, never user input.
	 *
	 * @param string $sql      Expression.
	 * @param array  $bindings Values for placeholders in it.
	 * @return $this
	 */
	public function select_raw( $sql, array $bindings = array() ) {
		$this->columns[] = array( $sql, $bindings );
		return $this;
	}

	/**
	 * Adds a column that holds the result of a sub query.
	 *
	 * @param callable $callback Gets a Query_Builder to describe the sub query.
	 * @param string   $as       Column name.
	 * @return $this
	 */
	public function add_sub_select( callable $callback, $as ) {
		$query = new Query_Builder( $this->db );
		call_user_func( $callback, $query );
		list( $sql, $bindings ) = $query->compile_select();

		// A computed column comes in addition to the table's own columns.
		if ( ! $this->columns ) {
			$this->columns[] = array( $this->wrap_name( $this->alias ) . '.*', array() );
		}

		$this->columns[] = array( '(' . $sql . ') AS ' . $this->wrap_name( $as ), $bindings );
		return $this;
	}

	/**
	 * Adds a COUNT() column.
	 *
	 * @param string      $column Column.
	 * @param string|null $as     Name of the result.
	 * @return $this
	 */
	public function add_count_select( $column, $as = null ) {
		$sql = 'COUNT(' . $this->wrap( $column ) . ')';
		if ( $as ) {
			$sql .= ' AS ' . $this->wrap_name( $as );
		}
		$this->columns[] = array( $sql, array() );
		return $this;
	}

	/**
	 * Whether a column name is already selected under that name.
	 *
	 * @param string $name Result name.
	 * @return bool
	 */
	protected function is_column_selected( $name ) {
		foreach ( $this->columns as $column ) {
			if ( false !== strpos( $column[0], ' AS ' . $this->wrap_name( $name ) ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Runs a callback when the condition is true.
	 *
	 * @param mixed         $condition      Condition.
	 * @param callable      $true_callback  Gets the builder and the condition.
	 * @param callable|null $false_callback Same, when the condition is false.
	 * @return $this
	 */
	public function when( $condition, callable $true_callback, ?callable $false_callback = null ) {
		if ( $condition ) {
			call_user_func( $true_callback, $this, $condition );
		} elseif ( $false_callback ) {
			call_user_func( $false_callback, $this, $condition );
		}
		return $this;
	}

	/**
	 * Adds a condition. A callback as the first argument groups conditions in parentheses.
	 *
	 * Forms: where( 'col', 'value' ), where( 'col', '>', 'value' ), where( callable ).
	 *
	 * @param string|callable $column   Column, or a callback that gets a fresh builder.
	 * @param mixed           $operator Operator, or the value when the value is left out.
	 * @param mixed           $value    Value.
	 * @param string          $bool     AND or OR.
	 * @return $this
	 */
	public function where( $column, $operator = null, $value = null, $bool = 'AND' ) {
		if ( is_callable( $column ) && ! is_string( $column ) ) {
			return $this->where_nested( $column, $bool );
		}

		if ( 2 === func_num_args() || ( null === $value && ! in_array( $operator, array( '=', '!=', '<>', '<', '<=', '>', '>=', 'LIKE', 'NOT LIKE' ), true ) ) ) {
			$value    = $operator;
			$operator = '=';
		}

		$operator = strtoupper( (string) $operator );
		if ( ! in_array( $operator, array( '=', '!=', '<>', '<', '<=', '>', '>=', 'LIKE', 'NOT LIKE' ), true ) ) {
			$operator = '=';
		}

		if ( null === $value ) {
			$sql            = $this->wrap( $column ) . ( '=' === $operator ? ' IS NULL' : ' IS NOT NULL' );
			$this->wheres[] = array( $bool, $sql, array() );
			return $this;
		}

		$this->wheres[] = array( $bool, $this->wrap( $column ) . ' ' . $operator . ' ' . $this->placeholder( $value ), array( $this->bind( $value ) ) );
		return $this;
	}

	/**
	 * Same as where(), joined with OR.
	 *
	 * @param string|callable $column   Column or callback.
	 * @param mixed           $operator Operator or value.
	 * @param mixed           $value    Value.
	 * @return $this
	 */
	public function or_where( $column, $operator = null, $value = null ) {
		if ( 2 === func_num_args() ) {
			return $this->where( $column, '=', $operator, 'OR' );
		}
		return $this->where( $column, $operator, $value, 'OR' );
	}

	/**
	 * Column IS NULL.
	 *
	 * @param string $column Column.
	 * @param string $bool   AND or OR.
	 * @return $this
	 */
	public function where_null( $column, $bool = 'AND' ) {
		$this->wheres[] = array( $bool, $this->wrap( $column ) . ' IS NULL', array() );
		return $this;
	}

	/**
	 * Column IS NULL, joined with OR.
	 *
	 * @param string $column Column.
	 * @return $this
	 */
	public function or_where_null( $column ) {
		return $this->where_null( $column, 'OR' );
	}

	/**
	 * Compares two columns.
	 *
	 * @param string $first    Column.
	 * @param string $operator Operator.
	 * @param string $second   Column.
	 * @param string $bool     AND or OR.
	 * @return $this
	 */
	public function where_column( $first, $operator, $second, $bool = 'AND' ) {
		$operator = in_array( $operator, array( '=', '!=', '<>', '<', '<=', '>', '>=' ), true ) ? $operator : '=';

		$this->wheres[] = array( $bool, $this->wrap( $first ) . ' ' . $operator . ' ' . $this->wrap( $second ), array() );
		return $this;
	}

	/**
	 * Column IN (values).
	 *
	 * @param string $column Column.
	 * @param array  $values Values. An empty list matches nothing.
	 * @param string $bool   AND or OR.
	 * @param bool   $in     False for NOT IN.
	 * @return $this
	 */
	public function where_in( $column, $values, $bool = 'AND', $in = true ) {
		$values = array_values( (array) $values );

		if ( ! $values ) {
			$this->wheres[] = array( $bool, $in ? '0 = 1' : '1 = 1', array() );
			return $this;
		}

		$holders  = array();
		$bindings = array();
		foreach ( $values as $value ) {
			$holders[]  = $this->placeholder( $value );
			$bindings[] = $this->bind( $value );
		}

		$this->wheres[] = array( $bool, $this->wrap( $column ) . ( $in ? ' IN (' : ' NOT IN (' ) . implode( ', ', $holders ) . ')', $bindings );
		return $this;
	}

	/**
	 * Column IN (values), joined with OR.
	 *
	 * @param string $column Column.
	 * @param array  $values Values.
	 * @return $this
	 */
	public function or_where_in( $column, $values ) {
		return $this->where_in( $column, $values, 'OR' );
	}

	/**
	 * Column NOT IN (values).
	 *
	 * @param string $column Column.
	 * @param array  $values Values.
	 * @param string $bool   AND or OR.
	 * @return $this
	 */
	public function where_not_in( $column, $values, $bool = 'AND' ) {
		return $this->where_in( $column, $values, $bool, false );
	}

	/**
	 * EXISTS ( sub query ).
	 *
	 * @param callable $callback Gets a fresh builder.
	 * @param string   $bool     AND or OR.
	 * @param bool     $exists   False for NOT EXISTS.
	 * @return $this
	 */
	public function where_exists( callable $callback, $bool = 'AND', $exists = true ) {
		$query = new Query_Builder( $this->db );
		call_user_func( $callback, $query );
		list( $sql, $bindings ) = $query->compile_select();

		$this->wheres[] = array( $bool, ( $exists ? 'EXISTS (' : 'NOT EXISTS (' ) . $sql . ')', $bindings );
		return $this;
	}

	/**
	 * EXISTS ( sub query ), joined with OR.
	 *
	 * @param callable $callback Gets a fresh builder.
	 * @param bool     $exists   False for NOT EXISTS.
	 * @return $this
	 */
	public function or_where_exists( callable $callback, $exists = true ) {
		return $this->where_exists( $callback, 'OR', $exists );
	}

	/**
	 * Conditions in parentheses.
	 *
	 * @param callable $callback Gets a fresh builder that shares the main table.
	 * @param string   $bool     AND or OR.
	 * @return $this
	 */
	public function where_nested( callable $callback, $bool = 'AND' ) {
		$query        = new Query_Builder( $this->db );
		$query->table = $this->table;
		$query->alias = $this->alias;
		call_user_func( $callback, $query );

		list( $sql, $bindings ) = $query->compile_conditions( $query->wheres );

		if ( '' !== $sql ) {
			$this->wheres[] = array( $bool, '(' . $sql . ')', $bindings );
		}
		return $this;
	}

	/**
	 * Adds a HAVING condition written in SQL. Only for fixed text.
	 *
	 * @param string $sql      Condition.
	 * @param array  $bindings Values.
	 * @param string $bool     AND or OR.
	 * @return $this
	 */
	public function having_raw( $sql, array $bindings = array(), $bool = 'AND' ) {
		$this->havings[] = array( $bool, '(' . $sql . ')', $bindings );
		return $this;
	}

	/**
	 * LEFT JOIN another table.
	 *
	 * @param string $table  Table name without the prefix.
	 * @param string $as     Alias.
	 * @param string $first  Column of one side of the ON.
	 * @param string $op     Operator.
	 * @param string $second Column of the other side.
	 * @param array  $equals Extra ON conditions: column of the joined table => value.
	 * @return $this
	 */
	public function left_join( $table, $as, $first, $op, $second, array $equals = array() ) {
		$op       = in_array( $op, array( '=', '!=', '<>' ), true ) ? $op : '=';
		$on       = array( $this->wrap( $first ) . ' ' . $op . ' ' . $this->wrap( $second ) );
		$bindings = array();

		foreach ( $equals as $column => $value ) {
			$on[]       = $this->wrap_name( $as ) . '.' . $this->wrap_name( $column ) . ' = ' . $this->placeholder( $value );
			$bindings[] = $this->bind( $value );
		}

		$this->joins[] = array(
			'LEFT JOIN ' . $this->wrap_name( $this->resolve_table( $table ) ) . ' AS ' . $this->wrap_name( $as ) . ' ON ' . implode( ' AND ', $on ),
			$bindings,
		);
		return $this;
	}

	/**
	 * Limit.
	 *
	 * @param int $limit Rows.
	 * @return $this
	 */
	public function limit( $limit ) {
		$this->limit = max( 0, (int) $limit );
		return $this;
	}

	/**
	 * Offset.
	 *
	 * @param int $offset Rows to skip.
	 * @return $this
	 */
	public function offset( $offset ) {
		$this->offset = max( 0, (int) $offset );
		return $this;
	}

	/**
	 * Adds an ORDER BY.
	 *
	 * @param string $column    Column or select alias.
	 * @param string $direction ASC or DESC.
	 * @return $this
	 */
	public function order_by( $column, $direction = 'asc' ) {
		$direction      = 'DESC' === strtoupper( $direction ) ? 'DESC' : 'ASC';
		$this->orders[] = $this->wrap( $column ) . ' ' . $direction;
		return $this;
	}

	/**
	 * Adds a GROUP BY.
	 *
	 * @param string $column Column.
	 * @return $this
	 */
	public function group_by( $column ) {
		$this->groups[] = $this->wrap( $column );
		return $this;
	}

	/**
	 * Conditions added on top of the ones the caller set. Models override it for default scopes.
	 *
	 * @return array[]
	 */
	protected function scoped_wheres() {
		return $this->wheres;
	}

	/**
	 * Builds the SELECT statement.
	 *
	 * @return array array( sql, bindings )
	 */
	public function compile_select() {
		$bindings = array();
		$columns  = array();

		foreach ( $this->columns ? $this->columns : array( array( $this->wrap_name( $this->alias ) . '.*', array() ) ) as $column ) {
			$columns[] = $column[0];
			$bindings  = array_merge( $bindings, $column[1] );
		}

		$sql = 'SELECT ' . implode( ', ', $columns ) . ' FROM ' . $this->wrap_name( $this->table ) . ' AS ' . $this->wrap_name( $this->alias );

		foreach ( $this->joins as $join ) {
			$sql     .= ' ' . $join[0];
			$bindings = array_merge( $bindings, $join[1] );
		}

		list( $where, $where_bindings ) = $this->compile_conditions( $this->scoped_wheres() );
		if ( '' !== $where ) {
			$sql     .= ' WHERE ' . $where;
			$bindings = array_merge( $bindings, $where_bindings );
		}

		if ( $this->groups ) {
			$sql .= ' GROUP BY ' . implode( ', ', $this->groups );
		}

		list( $having, $having_bindings ) = $this->compile_conditions( $this->havings );
		if ( '' !== $having ) {
			$sql     .= ' HAVING ' . $having;
			$bindings = array_merge( $bindings, $having_bindings );
		}

		if ( $this->orders ) {
			$sql .= ' ORDER BY ' . implode( ', ', $this->orders );
		}

		if ( null !== $this->limit ) {
			$sql .= ' LIMIT ' . $this->limit;
		} elseif ( null !== $this->offset ) {
			$sql .= ' LIMIT 18446744073709551615';
		}

		if ( null !== $this->offset ) {
			$sql .= ' OFFSET ' . $this->offset;
		}

		return array( $sql, $bindings );
	}

	/**
	 * Joins condition rows into one SQL string.
	 *
	 * @param array[] $rows Rows of array( bool, sql, bindings ).
	 * @return array array( sql, bindings )
	 */
	protected function compile_conditions( array $rows ) {
		$sql      = '';
		$bindings = array();

		foreach ( $rows as $index => $row ) {
			$sql     .= ( 0 === $index ? '' : ' ' . $row[0] . ' ' ) . $row[1];
			$bindings = array_merge( $bindings, $row[2] );
		}

		return array( $sql, $bindings );
	}

	/**
	 * The statement as SQL text, for logging and tests.
	 *
	 * @return string
	 */
	public function to_sql() {
		list( $sql, $bindings ) = $this->compile_select();
		return $this->prepare( $sql, $bindings );
	}

	/**
	 * Row with the given value in a column.
	 *
	 * @param mixed  $id    Value.
	 * @param string $field Column.
	 * @return mixed|null
	 */
	public function find( $id, $field = 'id' ) {
		return $this->where( $field, '=', $id )->first();
	}

	/**
	 * First row.
	 *
	 * @return mixed|null
	 */
	public function first() {
		$rows = $this->limit( 1 )->get();
		return $rows ? reset( $rows ) : null;
	}

	/**
	 * Values of one column.
	 *
	 * @param string $column Column or select alias.
	 * @return array
	 */
	public function pluck( $column ) {
		$rows = $this->get_rows();
		return array_values( wp_list_pluck( $rows, $column ) );
	}

	/**
	 * Number of rows.
	 *
	 * @param string $column Column to count.
	 * @return int
	 */
	public function count( $column = '*' ) {
		$query         = clone $this;
		$query->orders = array();
		$query->limit  = null;
		$query->offset = null;

		if ( $query->groups || $query->havings ) {
			// A grouped query counts its groups.
			list( $inner, $bindings ) = $query->compile_select();
			$sql                      = 'SELECT COUNT(*) AS `aggregate` FROM (' . $inner . ') AS `count_rows`';
		} else {
			$query->columns         = array( array( 'COUNT(' . ( '*' === $column ? '*' : $this->wrap( $column ) ) . ') AS `aggregate`', array() ) );
			list( $sql, $bindings ) = $query->compile_select();
		}

		return (int) $this->db->get_var( $this->prepare( $sql, $bindings ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	/**
	 * Rows as arrays.
	 *
	 * @return array[]
	 */
	protected function get_rows() {
		list( $sql, $bindings ) = $this->compile_select();
		$rows                   = $this->db->get_results( $this->prepare( $sql, $bindings ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * Runs the query.
	 *
	 * @return array[] Rows as arrays.
	 */
	public function get() {
		return $this->get_rows();
	}

	/**
	 * Inserts a row.
	 *
	 * @param array $values Column => value.
	 * @return int|false ID of the new row.
	 */
	public function insert( array $values ) {
		$formats = array();
		foreach ( $values as $value ) {
			$formats[] = is_int( $value ) || is_bool( $value ) ? '%d' : '%s';
		}

		$values = array_map(
			static function ( $value ) {
				return is_bool( $value ) ? (int) $value : $value;
			},
			$values
		);

		$result = $this->db->insert( $this->table, $values, $formats ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		return $result ? (int) $this->db->insert_id : false;
	}

	/**
	 * Updates the rows the conditions select.
	 *
	 * @param array $values Column => value.
	 * @return int|false Rows changed.
	 */
	public function update( array $values ) {
		if ( ! $values ) {
			return 0;
		}

		$sets     = array();
		$bindings = array();

		foreach ( $values as $column => $value ) {
			if ( null === $value ) {
				$sets[] = $this->wrap_name( $column ) . ' = NULL';
				continue;
			}
			$sets[]     = $this->wrap_name( $column ) . ' = ' . $this->placeholder( $value );
			$bindings[] = $this->bind( $value );
		}

		list( $where, $where_bindings ) = $this->compile_conditions( $this->scoped_wheres() );
		$sql                            = 'UPDATE ' . $this->wrap_name( $this->table ) . ' AS ' . $this->wrap_name( $this->alias ) . ' SET ' . implode( ', ', $sets ) . ( '' !== $where ? ' WHERE ' . $where : '' );

		return $this->db->query( $this->prepare( $sql, array_merge( $bindings, $where_bindings ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	/**
	 * Deletes the rows the conditions select. Does nothing without a condition, so a
	 * missing filter can never empty a table.
	 *
	 * @return int|false Rows deleted.
	 */
	public function delete() {
		list( $where, $bindings ) = $this->compile_conditions( $this->scoped_wheres() );
		if ( '' === $where ) {
			return 0;
		}

		$alias = $this->wrap_name( $this->alias );
		$sql   = 'DELETE ' . $alias . ' FROM ' . $this->wrap_name( $this->table ) . ' AS ' . $alias . ' WHERE ' . $where;

		return $this->db->query( $this->prepare( $sql, $bindings ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	/**
	 * Full table name for a name without the prefix.
	 *
	 * @param string $name Name.
	 * @return string
	 */
	protected function resolve_table( $name ) {
		if ( in_array( $name, self::CORE_TABLES, true ) && isset( $this->db->$name ) ) {
			return $this->db->$name;
		}
		return $this->db->prefix . $name;
	}

	/**
	 * Wraps a column, `table.column` or `*` in backticks. A bare column belongs to the main table.
	 *
	 * @param string $column Column.
	 * @return string
	 */
	protected function wrap( $column ) {
		$column = (string) $column;

		if ( false === strpos( $column, '.' ) ) {
			if ( '*' === $column ) {
				return $this->wrap_name( $this->alias ) . '.*';
			}
			// An alias created by select() or add_sub_select() is not a column.
			return $this->is_column_selected( $column ) ? $this->wrap_name( $column ) : $this->wrap_name( $this->alias ) . '.' . $this->wrap_name( $column );
		}

		list( $table, $name ) = explode( '.', $column, 2 );
		return $this->wrap_name( $table ) . '.' . ( '*' === $name ? '*' : $this->wrap_name( $name ) );
	}

	/**
	 * Wraps one identifier in backticks.
	 *
	 * @param string $name Identifier.
	 * @return string
	 */
	protected function wrap_name( $name ) {
		return '`' . str_replace( '`', '``', (string) $name ) . '`';
	}

	/**
	 * Placeholder for a value.
	 *
	 * @param mixed $value Value.
	 * @return string
	 */
	protected function placeholder( $value ) {
		if ( is_int( $value ) || is_bool( $value ) ) {
			return '%d';
		}
		return is_float( $value ) ? '%f' : '%s';
	}

	/**
	 * Value to bind.
	 *
	 * @param mixed $value Value.
	 * @return mixed
	 */
	protected function bind( $value ) {
		return is_bool( $value ) ? (int) $value : $value;
	}

	/**
	 * Fills the placeholders.
	 *
	 * @param string $sql      Statement.
	 * @param array  $bindings Values.
	 * @return string
	 */
	protected function prepare( $sql, array $bindings ) {
		if ( ! $bindings ) {
			return $sql;
		}
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- Placeholders are built from fixed fragments above.
		return $this->db->prepare( $sql, $bindings );
	}
}
