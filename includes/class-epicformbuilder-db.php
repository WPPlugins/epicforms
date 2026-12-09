<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The one way core and add-on storage code queries Epic Forms tables.
 *
 * A query is a template with tokens instead of table names and owner
 * conditions; the helper expands them for the current owner (see
 * `Epicformbuilder_Owner`). It is the only place that writes an owner
 * condition or stamps an owner on a new row, so it refuses any template that
 * could leak or overwrite another owner's rows:
 *
 * - `{epicforms_x}` / `{epicforms_x a}`: an owned table (`owned_tables()`),
 *   prefixed, optionally `AS a`. Each needs its owner token.
 * - `{owner}` / `{owner a}`: `owner = '<o>'` / `a.owner = '<o>'`; `1=1` inside
 *   `across_owners()`.
 * - `{owner_col}`, `{owner_value}`, `{owner_set}`: the owner part of an INSERT
 *   (`owner, ` / `'<o>', ` / `owner = '<o>', `). The INSERT's own table needs
 *   these instead of `{owner}`. Refused inside `across_owners()`.
 * - `{set col}`: `t.col = IF(t.owner = '<o>', VALUES(col), t.col)` with `t` the
 *   INSERT's prefixed table, the only thing
 *   allowed after `ON DUPLICATE KEY UPDATE`, so an upsert that hits another
 *   owner's unique key leaves that row alone.
 * - `{set col = <expr>}`: the same, with `<expr>` in place of `VALUES(col)`.
 *   The expression is arithmetic on its own column only: `col`,
 *   `VALUES(col)`, numbers and placeholders, joined by `+ - * /` (see
 *   set_expression()); no token, no `owner`, nothing else.
 * - `{owner_select}`, `{owner_after}`: inside `across_owners()` only, `owner`
 *   and `owner > %s` (the next argument is the last owner seen), for
 *   maintenance that walks the owners in batches.
 *
 * A template is lexed against an allowlist (see lex()): words, backtick
 * names, plain numbers, the placeholders %s, %d and %f, the tokens, and a
 * short list of operators. String literals, comments, `;`, set operators
 * and anything else are refused; values go in the arguments. A template
 * may not mention `owner` itself, nor an owned table by its raw
 * name. REPLACE is refused: it deletes whichever row holds the key, whoever
 * owns it.
 *
 * Until a table has its owner column (`owner_ready()`), every row in it
 * belongs to owner '': the owner condition becomes `1=1`, inserts aren't
 * stamped, and any other owner is refused with `Epicformbuilder_Owner_Unknown`.
 *
 * @since 1.6.0
 *
 * @package    Epicformbuilder
 * @subpackage Epicformbuilder/includes
 */
final class Epicformbuilder_Db {

	/**
	 * The install-wide, autoloaded list of tables that have the owner column.
	 *
	 * @since 1.6.0
	 */
	public const READY_OPTION = 'epicforms_owner_columns';

	/**
	 * Every token, in one pattern. Groups: 1 table, 2 its alias, 3 owner
	 * alias, 4 insert or across token, 5 {set} column, 6 its expression
	 * (everything up to the next }, checked by set_expression()).
	 */
	private const TOKENS = '/\{(epicforms_[a-z0-9_]+)(?:\s+([a-z][a-z0-9_]*))?\}|\{owner(?:\s+([a-z][a-z0-9_]*))?\}|\{(owner_col|owner_value|owner_set|owner_select|owner_after)\}|\{set\s+([a-z_]+)(?:\s*=([^}]*))?\}/';

	/**
	 * The operators a {set col = <expr>} expression may use.
	 */
	private const ARITHMETIC = [ '+', '-', '*', '/' ];

	/**
	 * Words that end a WHERE or ON condition.
	 */
	private const CLAUSE_END = [ 'GROUP', 'ORDER', 'LIMIT', 'HAVING', 'UNION', 'JOIN', 'LEFT', 'RIGHT', 'INNER', 'CROSS', 'STRAIGHT_JOIN', 'NATURAL', 'WHERE', 'ON', 'SET', 'FOR', 'WINDOW', 'USING', 'LOCK', 'INTO' ];

	/**
	 * Words that, met before an owner token at its level, show it isn't in a
	 * WHERE or ON condition.
	 */
	private const NOT_CONDITION = [ 'GROUP', 'ORDER', 'LIMIT', 'HAVING', 'UNION', 'JOIN', 'LEFT', 'RIGHT', 'INNER', 'CROSS', 'STRAIGHT_JOIN', 'NATURAL', 'SET', 'FOR', 'WINDOW', 'USING', 'LOCK', 'INTO', 'SELECT', 'FROM', 'BY', 'WHEN', 'THEN', 'ELSE', 'CASE', 'END', 'VALUES', 'VALUE', 'UPDATE', 'DELETE', 'INSERT', 'DISTINCT' ];

	/**
	 * The operators a template may use, longest first.
	 */
	private const OPERATORS = [ '<=', '>=', '<>', '!=', '=', '<', '>', '+', '-', '*', '/', '(', ')', ',', '.' ];

	/**
	 * What a table name may look like.
	 */
	private const TABLE_NAME = '/^epicforms_[a-z0-9_]+$/';

	/**
	 * What a column name passed to insert(), update() or delete() may look like.
	 */
	private const COLUMN_NAME = '/^[A-Za-z_][A-Za-z0-9_]*$/';

	/**
	 * What an owner may look like, besides ''; checked again before it is
	 * spliced into a template.
	 */
	private const OWNER_FORMAT = '/^[A-Za-z0-9._:-]{1,64}$/D';

	/**
	 * The owned tables, read once per request.
	 *
	 * @var string[]|null
	 */
	private static $owned = null;

	/**
	 * Tables found by a schema check this request: name => has the column.
	 *
	 * @var array<string, bool>
	 */
	private static $schema = [];

	/**
	 * Runs a SELECT and returns its first row.
	 *
	 * @since 1.6.0
	 *
	 * @param string $template The SQL template.
	 * @param array  $args     Values for its placeholders.
	 *
	 * @return array<string, mixed>|null
	 */
	public static function get_row( string $template, array $args = [] ) {
		global $wpdb;

		return $wpdb->get_row( self::sql( $template, $args ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Expanded and prepared by sql().
	}

	/**
	 * Runs a SELECT and returns every row.
	 *
	 * @since 1.6.0
	 *
	 * @param string $template The SQL template.
	 * @param array  $args     Values for its placeholders.
	 *
	 * @return array<int, array<string, mixed>>|null
	 */
	public static function get_results( string $template, array $args = [] ) {
		global $wpdb;

		return $wpdb->get_results( self::sql( $template, $args ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Expanded and prepared by sql().
	}

	/**
	 * Runs a SELECT and returns its first value.
	 *
	 * @since 1.6.0
	 *
	 * @param string $template The SQL template.
	 * @param array  $args     Values for its placeholders.
	 *
	 * @return string|null
	 */
	public static function get_var( string $template, array $args = [] ) {
		global $wpdb;

		return $wpdb->get_var( self::sql( $template, $args ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Expanded and prepared by sql().
	}

	/**
	 * Runs a SELECT and returns its first column.
	 *
	 * @since 1.6.0
	 *
	 * @param string $template The SQL template.
	 * @param array  $args     Values for its placeholders.
	 *
	 * @return array<int, string|null>
	 */
	public static function get_col( string $template, array $args = [] ) {
		global $wpdb;

		return $wpdb->get_col( self::sql( $template, $args ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Expanded and prepared by sql().
	}

	/**
	 * Runs any other statement.
	 *
	 * @since 1.6.0
	 *
	 * @param string $template The SQL template.
	 * @param array  $args     Values for its placeholders.
	 *
	 * @return int|bool Rows affected, or false on error.
	 */
	public static function query( string $template, array $args = [] ) {
		global $wpdb;

		return $wpdb->query( self::sql( $template, $args ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Expanded and prepared by sql().
	}

	/**
	 * Inserts a row for the current owner.
	 *
	 * @since 1.6.0
	 *
	 * @param string               $table An owned table, unprefixed.
	 * @param array<string, mixed> $data  Column => value; null is stored as NULL.
	 *
	 * @return int|false Rows inserted, or false on error.
	 */
	public static function insert( string $table, array $data ) {
		return self::write_insert( 'INSERT', $table, $data );
	}

	/**
	 * Inserts a row for the current owner unless its key is taken (by any
	 * owner; the taken row is left alone).
	 *
	 * @since 1.6.0
	 *
	 * @param string               $table An owned table, unprefixed.
	 * @param array<string, mixed> $data  Column => value; null is stored as NULL.
	 *
	 * @return int|false Rows inserted (0 when the key was taken), or false on error.
	 */
	public static function insert_ignore( string $table, array $data ) {
		return self::write_insert( 'INSERT IGNORE', $table, $data );
	}

	/**
	 * Updates the current owner's rows that match $where.
	 *
	 * @since 1.6.0
	 *
	 * @param string               $table An owned table, unprefixed.
	 * @param array<string, mixed> $data  Column => new value.
	 * @param array<string, mixed> $where Column => value, joined with AND; null
	 *                                    matches IS NULL. Empty: every row of the
	 *                                    owner.
	 *
	 * @return int|false Rows changed, or false on error.
	 *
	 * @throws InvalidArgumentException When $data is empty.
	 */
	public static function update( string $table, array $data, array $where ) {
		self::check_table( $table );
		if ( [] === $data ) {
			throw new InvalidArgumentException( 'Epicformbuilder_Db::update() needs at least one column to set.' );
		}

		$args = [];
		$set  = [];
		foreach ( $data as $column => $value ) {
			$set[] = self::column( $column ) . ' = ' . self::placeholder( $value, $args );
		}

		return self::query( "UPDATE {{$table}} SET " . implode( ', ', $set ) . ' WHERE {owner}' . self::where( $where, $args ), $args );
	}

	/**
	 * Deletes the current owner's rows that match $where.
	 *
	 * @since 1.6.0
	 *
	 * @param string               $table An owned table, unprefixed.
	 * @param array<string, mixed> $where Column => value, joined with AND; null
	 *                                    matches IS NULL. Empty: every row of the
	 *                                    owner.
	 *
	 * @return int|false Rows deleted, or false on error.
	 */
	public static function delete( string $table, array $where ) {
		self::check_table( $table );

		$args = [];

		return self::query( "DELETE FROM {{$table}} WHERE {owner}" . self::where( $where, $args ), $args );
	}

	/**
	 * The AUTO_INCREMENT id of the last inserted row.
	 *
	 * @since 1.6.0
	 *
	 * @return int
	 */
	public static function insert_id(): int {
		global $wpdb;

		return (int) $wpdb->insert_id;
	}

	/**
	 * Runs a callback inside a transaction: committed when it returns,
	 * rolled back when it throws (and the exception rethrown).
	 *
	 * Not nestable: MySQL commits an open transaction on START TRANSACTION.
	 *
	 * @since 1.6.0
	 *
	 * @param callable $callback The work to do.
	 *
	 * @return mixed What $callback returns.
	 *
	 * @throws Throwable Whatever $callback throws, after the rollback.
	 */
	public static function transaction( callable $callback ) {
		global $wpdb;

		$wpdb->query( 'START TRANSACTION' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		try {
			$result = $callback();
		} catch ( Throwable $e ) {
			$wpdb->query( 'ROLLBACK' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			throw $e;
		}
		$wpdb->query( 'COMMIT' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		return $result;
	}

	/**
	 * The tables whose rows belong to an owner: core's, plus those add-ons
	 * register. Read once per request.
	 *
	 * @since 1.6.0
	 *
	 * @return string[] Unprefixed table names.
	 */
	public static function owned_tables(): array {
		if ( null === self::$owned ) {
			/**
			 * Filters the Epic Forms tables whose rows belong to an owner.
			 *
			 * An add-on adds its own tables (unprefixed, named epicforms_…)
			 * so that its storage code can query them through
			 * Epicformbuilder_Db. Core's tables stay owned whatever the
			 * filter returns, and the migrations ledger is never owned.
			 *
			 * @since 1.6.0
			 *
			 * @param string[] $tables Unprefixed table names.
			 */
			$filtered = apply_filters( 'epicforms_owned_tables', Epicformbuilder_Tables::OWNED );

			$tables = Epicformbuilder_Tables::OWNED;
			foreach ( is_array( $filtered ) ? $filtered : [] as $table ) {
				if ( is_string( $table ) && 1 === preg_match( self::TABLE_NAME, $table ) && Epicformbuilder_Tables::MIGRATIONS !== $table ) {
					$tables[] = $table;
				}
			}

			self::$owned = array_values( array_unique( $tables ) );
		}

		return self::$owned;
	}

	/**
	 * Whether a table has its owner column: it is in the install-wide list,
	 * or (checked once per request) its schema has the column, which puts it
	 * back on the list.
	 *
	 * @since 1.6.0
	 *
	 * @param string $table Unprefixed table name.
	 *
	 * @return bool
	 */
	public static function owner_ready( string $table ): bool {
		if ( in_array( $table, (array) get_option( self::READY_OPTION, [] ), true ) ) {
			return true;
		}

		// The list says no: check the schema, once per request, so a lost
		// entry can't turn the owner condition off. A column found is marked.
		if ( ! array_key_exists( $table, self::$schema ) ) {
			self::$schema[ $table ] = self::has_owner_column( $table );
			if ( self::$schema[ $table ] ) {
				self::mark_owner_ready( $table );
			}
		}

		return self::$schema[ $table ];
	}

	/**
	 * Records that a table has its owner column. Install-wide; for the
	 * activator and the migration that adds the column.
	 *
	 * @since 1.6.0
	 *
	 * @param string $table Unprefixed table name.
	 *
	 * @return void
	 */
	public static function mark_owner_ready( string $table ): void {
		$ready = array_values( (array) get_option( self::READY_OPTION, [] ) );
		if ( in_array( $table, $ready, true ) ) {
			return;
		}

		$ready[] = $table;
		update_option( self::READY_OPTION, $ready, true );
	}

	/**
	 * Forgets the owned-tables list and the schema checks.
	 *
	 * @internal Called by Epicformbuilder_Owner::reset().
	 *
	 * @since 1.6.0
	 *
	 * @return void
	 */
	public static function reset(): void {
		self::$owned  = null;
		self::$schema = [];
	}

	/**
	 * Whether a table's schema has the owner column.
	 *
	 * @param string $table Unprefixed table name.
	 *
	 * @return bool False also when the table doesn't exist.
	 */
	private static function has_owner_column( string $table ): bool {
		global $wpdb;

		if ( 1 !== preg_match( self::TABLE_NAME, $table ) ) {
			return false;
		}

		$error    = $wpdb->last_error;
		$suppress = $wpdb->suppress_errors( true );
		$column   = $wpdb->get_var( $wpdb->prepare( 'SHOW COLUMNS FROM %i LIKE %s', $wpdb->prefix . $table, 'owner' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Cached per request in self::$schema.
		$wpdb->suppress_errors( $suppress );
		$wpdb->last_error = $error;

		return null !== $column;
	}

	/**
	 * Expands a template and prepares it with its arguments.
	 *
	 * @param string $template The SQL template.
	 * @param array  $args     Values for its placeholders.
	 *
	 * @return string
	 */
	private static function sql( string $template, array $args ): string {
		global $wpdb;

		$sql = self::expand( $template );
		if ( [] === $args ) {
			return $sql;
		}

		return (string) $wpdb->prepare( $sql, ...array_values( $args ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- The template is expanded by expand(); its only literal is the validated owner.
	}

	/**
	 * Validates a template and expands its tokens for the current owner.
	 *
	 * Epicformbuilder_Owner_Unknown comes from owner_literal(): when the
	 * owner can't be told, or a table without the owner column is queried
	 * for an owner other than ''.
	 *
	 * @param string $template The SQL template.
	 *
	 * @return string SQL, still with its placeholders.
	 *
	 * @throws LogicException When the template could reach rows of another owner.
	 */
	private static function expand( string $template ): string {
		self::check_text( $template );
		self::check_statement( $template );
		self::check_set_expressions( $template );

		$lex   = self::lex( $template );
		$first = $lex[0] ?? [ 'type' => '' ];
		if ( self::is_word( $first, [ 'REPLACE' ] ) ) {
			throw new LogicException( 'REPLACE is refused: it deletes the row that holds the key, whoever owns it. Use INSERT … ON DUPLICATE KEY UPDATE {set col}.' );
		}
		$is_insert = self::is_word( $first, [ 'INSERT' ] );
		$target    = $is_insert ? self::insert_target( $template ) : null;

		// Table tokens by alias ('' for none), and the tokens that go with them.
		$tables    = [];
		$owners    = [];
		$inserts   = [];
		$across    = [];
		$sets      = [];
		$target_at = null;
		$any_token = false;
		foreach ( $lex as $at => $lexeme ) {
			if ( self::is_word( $lexeme, [ 'UNION', 'INTERSECT', 'EXCEPT', 'WITH' ] ) ) {
				throw new LogicException( esc_html( "{$lexeme['value']} is refused: a template is one SELECT, INSERT, UPDATE or DELETE, so every table it names is scoped by its own owner token." ) );
			}
			if ( '(' === $lexeme['type'] && self::is_word( $lex[ $at + 1 ] ?? [], [ 'TABLE', 'VALUES' ] ) ) {
				throw new LogicException( esc_html( "({$lex[ $at + 1 ]['value']} …) is refused: a table or row constructor has no owner token." ) );
			}
			if ( self::is_word( $lexeme, [ 'RIGHT' ] ) && ( self::is_word( $lex[ $at + 1 ] ?? [], [ 'JOIN' ] ) || self::is_word( $lex[ $at + 1 ] ?? [], [ 'OUTER' ] ) ) ) {
				throw new LogicException( 'RIGHT JOIN is refused: it keeps every row of the right table, whatever its owner. Use a LEFT JOIN.' );
			}
			if ( 'token' !== $lexeme['type'] ) {
				continue;
			}
			$any_token = true;
			$token     = $lexeme['token'];
			switch ( $token[0] ) {
				case 'table':
					if ( ! in_array( $token[1], self::owned_tables(), true ) ) {
						throw new LogicException( esc_html( "Unknown table {{$token[1]}}: an Epic Forms table must be registered through the epicforms_owned_tables filter." ) );
					}
					if ( null !== $target && null === $target_at ) {
						// insert_target() anchored the INSERT's own table as the first
						// table token; the insert tokens cover it.
						$target_at = $at;
						break;
					}
					$tables[ $token[2] ][] = [ $token[1], $at ];
					break;
				case 'owner':
					$owners[ $token[1] ][] = $at;
					break;
				case 'set':
					if ( 'owner' === $token[1] ) {
						throw new LogicException( 'A template must not write the owner column; {set owner} is refused.' );
					}
					$sets[] = $at;
					break;
				case 'across':
					$across[] = $at;
					break;
				default:
					$inserts[ $token[1] ][] = $at;
			}
		}

		self::check_coverage( $lex, $tables, $owners );
		foreach ( $owners as $alias => $list ) {
			self::check_condition( $lex, $list[0], (string) $alias );
		}
		self::check_insert( $lex, $is_insert && $any_token, $target, $target_at, $inserts, $sets );

		$in_across = Epicformbuilder_Owner::in_across();
		if ( [] !== $across && ! $in_across ) {
			throw new LogicException( '{owner_select} and {owner_after} work only inside Epicformbuilder_Owner::across_owners().' );
		}
		$writes = [] !== $inserts || [] !== $sets;
		if ( $in_across && $writes ) {
			throw new LogicException( 'Nothing can be inserted inside Epicformbuilder_Owner::across_owners(); insert as an owner with run_as().' );
		}

		// Readiness of each alias, of the INSERT's table, and of the whole template.
		$ready = [];
		foreach ( $tables as $alias => $list ) {
			$ready[ $alias ] = self::owner_ready( $list[0][0] );
		}
		$target_ready = null === $target ? true : self::owner_ready( $target );
		$all_ready    = true;
		if ( [] !== $across ) {
			$all_ready = self::all_ready( array_column( array_merge( [], ...array_values( $tables ) ), 0 ), 'the tables of this template' );
		}

		// The owner, only when a token needs it.
		$needs_owner = ! $in_across && ( [] !== $owners || $writes );
		$owner       = $needs_owner ? self::owner_literal( $ready, $target_ready, $writes ) : '';

		return (string) preg_replace_callback(
			self::TOKENS,
			static function ( array $found ) use ( $ready, $target_ready, $all_ready, $owner, $in_across, $target ): string {
				global $wpdb;

				$token = self::kind( $found );
				switch ( $token[0] ) {
					case 'table':
						return '`' . $wpdb->prefix . $token[1] . '`' . ( '' === $token[2] ? '' : ' AS ' . $token[2] );
					case 'across':
						if ( 'owner_select' === $token[1] ) {
							return $all_ready ? 'owner' : "''";
						}
						return $all_ready ? 'owner > %s' : "'' > %s";
					case 'insert':
						if ( ! $target_ready ) {
							return '';
						}
						if ( 'owner_col' === $token[1] ) {
							return 'owner, ';
						}
						return 'owner_value' === $token[1] ? $owner . ', ' : 'owner = ' . $owner . ', ';
					case 'set':
						// Every column is qualified with the target table: with a SELECT from
						// another owned table, a bare `owner` or column name can be ambiguous.
						$column    = '`' . $token[1] . '`';
						$qualified = '`' . $wpdb->prefix . $target . '`.' . $column;
						$value     = null === $token[2] ? "VALUES({$column})" : self::set_expression( $token[1], $token[2], $qualified );
						return $target_ready
							? "{$qualified} = IF(`{$wpdb->prefix}{$target}`.owner = {$owner}, {$value}, {$qualified})"
							: "{$qualified} = {$value}";
					default:
						if ( $in_across || ! $ready[ $token[1] ] ) {
							return '1=1';
						}
						return ( '' === $token[1] ? '' : $token[1] . '.' ) . 'owner = ' . $owner;
				}
			},
			$template
		);
	}

	/**
	 * Refuses a template that isn't a SELECT, INSERT, UPDATE or DELETE:
	 * DDL, SET, CALL, and the like carry no owner conditions the helper could
	 * check, and CREATE TRIGGER hides a statement of its own.
	 *
	 * @param string $template The SQL template.
	 *
	 * @return void
	 *
	 * @throws LogicException When the first word is something else.
	 */
	private static function check_statement( string $template ): void {
		if ( 1 === preg_match( '/^\s*(SELECT|INSERT|UPDATE|DELETE|REPLACE)\b/i', $template ) ) {
			return;
		}

		$kind = 1 === preg_match( '/^\s*([A-Za-z_]+|.)/s', $template, $match ) ? strtoupper( $match[1] ) : '(empty)';
		throw new LogicException( esc_html( "A {$kind} statement is refused: a template is a SELECT, INSERT, UPDATE or DELETE statement." ) );
	}

	/**
	 * Checks the expression of every {set col = <expr>} token, before the
	 * template is lexed: a token inside one would otherwise only show up as
	 * a stray brace.
	 *
	 * @param string $template The SQL template.
	 *
	 * @return void
	 *
	 * @throws LogicException When an expression is refused.
	 */
	private static function check_set_expressions( string $template ): void {
		preg_match_all( self::TOKENS, $template, $found, PREG_SET_ORDER );
		foreach ( $found as $match ) {
			$token = self::kind( $match );
			if ( 'set' === $token[0] && null !== $token[2] ) {
				self::set_expression( $token[1], $token[2], '`' . $token[1] . '`' );
			}
		}
	}

	/**
	 * Checks the expression of a {set col = <expr>} token and rebuilds it
	 * with its column qualified.
	 *
	 * The expression is lexed with the template grammar, and then may hold
	 * only `col`, `VALUES(col)`, numbers and placeholders, joined by
	 * `+ - * /`: no other column, no function, no subquery, no
	 * parentheses but VALUES(), no token and no `owner`. That keeps the
	 * upsert's IF() guard the only thing that decides whose row changes.
	 *
	 * @param string $column    The token's column.
	 * @param string $expr      The expression, as written.
	 * @param string $qualified The column as the expansion names it.
	 *
	 * @return string The expression, for the expansion.
	 *
	 * @throws LogicException When the expression is refused.
	 */
	private static function set_expression( string $column, string $expr, string $qualified ): string {
		$label = "{set {$column} = …}";
		if ( false !== strpos( $expr, '{' ) ) {
			throw new LogicException( esc_html( "The expression of {$label} must not contain a token." ) );
		}
		if ( 1 === preg_match( '/\bowner\b/i', $expr ) ) {
			throw new LogicException( esc_html( "The expression of {$label} must not mention owner." ) );
		}

		$lex = self::lex( $expr );
		if ( [] === $lex ) {
			throw new LogicException( esc_html( "{set {$column} =} needs an expression after =." ) );
		}

		$name    = strtoupper( $column );
		$out     = [];
		$operand = true;
		$count   = count( $lex );
		for ( $k = 0; $k < $count; ++$k ) {
			$lexeme = $lex[ $k ];
			if ( ! $operand ) {
				if ( 'op' !== $lexeme['type'] || ! in_array( $lexeme['value'], self::ARITHMETIC, true ) ) {
					self::refuse_expression( $lex, $k, $label, $column );
				}
				$out[]   = $lexeme['value'];
				$operand = true;
				continue;
			}

			if ( in_array( $lexeme['type'], [ 'number', 'placeholder' ], true ) ) {
				$out[] = $lexeme['value'];
			} elseif ( self::is_word( $lexeme, [ 'VALUES' ] ) && '(' === ( $lex[ $k + 1 ]['type'] ?? '' ) ) {
				if ( ! self::is_word( $lex[ $k + 2 ] ?? [], [ $name ] ) || ')' !== ( $lex[ $k + 3 ]['type'] ?? '' ) ) {
					throw new LogicException( esc_html( "In the expression of {$label}, VALUES() may name only {$column}." ) );
				}
				$out[] = "VALUES(`{$column}`)";
				$k    += 3;
			} elseif ( self::is_word( $lexeme, [ $name ] ) ) {
				$out[] = $qualified;
			} else {
				self::refuse_expression( $lex, $k, $label, $column );
			}
			$operand = false;
		}
		if ( $operand ) {
			throw new LogicException( esc_html( "The expression of {$label} ends without an operand after its last operator." ) );
		}

		return implode( ' ', $out );
	}

	/**
	 * Refuses a lexeme of a {set col = <expr>} expression, naming it.
	 *
	 * @param array<int, array<string, mixed>> $lex    The expression's lexemes.
	 * @param int                              $at     The refused lexeme.
	 * @param string                           $label  The token, for the message.
	 * @param string                           $column The token's column.
	 *
	 * @return void
	 *
	 * @throws LogicException Always.
	 */
	private static function refuse_expression( array $lex, int $at, string $label, string $column ): void {
		$lexeme = $lex[ $at ];
		$next   = $lex[ $at + 1 ] ?? [];
		$only   = "it may reference only {$column}, VALUES({$column}), numbers and placeholders, joined by + - * /";

		if ( self::is_word( $lexeme, [ 'SELECT' ] ) || ( '(' === $lexeme['type'] && self::is_word( $next, [ 'SELECT' ] ) ) ) {
			throw new LogicException( esc_html( "The expression of {$label} must not hold a subquery: {$only}." ) );
		}
		if ( 'word' === $lexeme['type'] && '(' === ( $next['type'] ?? '' ) ) {
			throw new LogicException( esc_html( "The expression of {$label} must not hold a function call {$lexeme['value']}(): {$only}." ) );
		}

		throw new LogicException( esc_html( "The expression of {$label} may not use [{$lexeme['value']}] there: {$only}." ) );
	}

	/**
	 * Refuses a template that has comments, or whose own text (tokens
	 * aside) mentions the owner column or an owned table by its raw name.
	 *
	 * @param string $template The SQL template.
	 *
	 * @return void
	 *
	 * @throws LogicException When it does.
	 */
	private static function check_text( string $template ): void {
		if ( false !== strpos( $template, '/*' ) || false !== strpos( $template, '--' ) || false !== strpos( $template, '#' ) ) {
			throw new LogicException( 'Comments are refused in a template (/*, -- or #): they can hide tokens and clauses. Values go in the arguments.' );
		}

		$text = (string) preg_replace( self::TOKENS, ' ', $template );
		if ( 1 === preg_match( '/\bowner\b/i', $text ) ) {
			throw new LogicException( 'A template must not mention owner; the {owner} tokens write every owner condition.' );
		}
		if ( preg_match_all( '/epicforms_[a-z0-9_]+/i', $text, $names ) > 0 ) {
			foreach ( $names[0] as $name ) {
				if ( in_array( strtolower( $name ), self::owned_tables(), true ) ) {
					throw new LogicException( esc_html( "The table {$name} is named directly; use its {{$name}} token." ) );
				}
			}
		}
	}

	/**
	 * Splits a template into lexemes, against an allowlist: every character
	 * must belong to whitespace, a word, a backtick name, a number, a %s, %d
	 * or %f placeholder, a token, or one of self::OPERATORS. Anything else is
	 * refused, naming the text and its offset; so are string literals, ;, and
	 * a number, placeholder or token that runs into the word next to it.
	 *
	 * Each lexeme has its parenthesis depth (a parenthesis has the depth
	 * outside it), a parenthesis the index of its pair, and every lexeme its
	 * scope (which subquery it belongs to; 0 for the statement itself).
	 *
	 * @param string $template The SQL template.
	 *
	 * @return array<int, array<string, mixed>>
	 *
	 * @throws LogicException When the template leaves the grammar, or its
	 *                        parentheses don't balance.
	 */
	private static function lex( string $template ): array {
		preg_match_all( self::TOKENS, $template, $found, PREG_SET_ORDER | PREG_OFFSET_CAPTURE );
		$tokens = [];
		foreach ( $found as $match ) {
			$tokens[ $match[0][1] ] = array_column( $match, 0 );
		}

		$lex    = [];
		$depth  = 0;
		$opens  = [];
		$length = strlen( $template );
		$i      = 0;
		while ( $i < $length ) {
			$char = $template[ $i ];
			$text = null;
			$type = null;

			if ( ctype_space( $char ) ) {
				++$i;
				continue;
			}

			if ( isset( $tokens[ $i ] ) ) {
				$token = self::kind( $tokens[ $i ] );
				$text  = $tokens[ $i ][0];
				if ( $i > 0 && self::word_char( $template[ $i - 1 ] ) ) {
					self::refuse( $template, $i, 'a token must not run into the word before it' );
				}
				// The insert tokens end in ", ", so a column may follow them directly.
				if ( 'insert' !== $token[0] && self::word_char( $template[ $i + strlen( $text ) ] ?? '' ) ) {
					self::refuse( $template, $i, 'a token must not run into the word after it' );
				}
				$lex[] = [
					'type'  => 'token',
					'value' => $text,
					'depth' => $depth,
					'token' => $token,
				];
				$i    += strlen( $text );
				continue;
			}

			if ( 1 === preg_match( '/\G[A-Za-z_][A-Za-z0-9_]*/', $template, $m, 0, $i ) ) {
				$type = 'word';
				$text = $m[0];
			} elseif ( 1 === preg_match( '/\G`[A-Za-z0-9_]+`/', $template, $m, 0, $i ) ) {
				$type = 'name';
				$text = $m[0];
			} elseif ( 1 === preg_match( '/\G\d+(?:\.\d+)?/', $template, $m, 0, $i ) ) {
				$type = 'number';
				$text = $m[0];
				$next = $template[ $i + strlen( $text ) ] ?? '';
				if ( self::word_char( $next ) || '.' === $next ) {
					self::refuse( $template, $i, 'a number must not run into the text after it' );
				}
			} elseif ( '%' === $char ) {
				if ( 1 !== preg_match( '/\G%[sdf]/', $template, $m, 0, $i ) ) {
					self::refuse( $template, $i, 'the only placeholders are %s, %d and %f' );
				}
				$type = 'placeholder';
				$text = $m[0];
				$next = $template[ $i + 2 ] ?? '';
				if ( $i > 0 && ( self::word_char( $template[ $i - 1 ] ) || '`' === $template[ $i - 1 ] ) ) {
					self::refuse( $template, $i, 'a placeholder must not run into the word before it' );
				}
				if ( self::word_char( $next ) || '.' === $next ) {
					self::refuse( $template, $i, 'a placeholder must not run into the text after it' );
				}
			} elseif ( "'" === $char || '"' === $char ) {
				self::refuse( $template, $i, 'string literals are refused; pass the value as an argument' );
			} elseif ( ';' === $char ) {
				self::refuse( $template, $i, 'a template is a single statement, without ;' );
			} else {
				foreach ( self::OPERATORS as $operator ) {
					if ( substr( $template, $i, strlen( $operator ) ) === $operator ) {
						$type = 'op';
						$text = $operator;
						break;
					}
				}
				if ( null === $text ) {
					self::refuse( $template, $i, 'this character is not allowed in a template' );
				}
			}

			if ( '(' === $text ) {
				$opens[] = count( $lex );
				$lex[]   = [
					'type'  => '(',
					'value' => '(',
					'depth' => $depth,
				];
				++$depth;
			} elseif ( ')' === $text ) {
				if ( [] === $opens ) {
					throw new LogicException( 'The parentheses of the template do not balance.' );
				}
				--$depth;
				$open                 = array_pop( $opens );
				$lex[ $open ]['pair'] = count( $lex );
				$lex[]                = [
					'type'  => ')',
					'value' => ')',
					'depth' => $depth,
					'pair'  => $open,
				];
			} elseif ( ',' === $text ) {
				$lex[] = [
					'type'  => ',',
					'value' => ',',
					'depth' => $depth,
				];
			} else {
				$lex[] = [
					'type'  => $type,
					'value' => 'word' === $type ? strtoupper( $text ) : $text,
					'depth' => $depth,
				];
			}
			$i += strlen( $text );
		}
		if ( [] !== $opens ) {
			throw new LogicException( 'The parentheses of the template do not balance.' );
		}

		// Scopes: a parenthesis that starts with SELECT opens a subquery.
		$scopes = [ 0 ];
		$stack  = [];
		$next   = 1;
		$count  = count( $lex );
		for ( $k = 0; $k < $count; ++$k ) {
			if ( '(' === $lex[ $k ]['type'] ) {
				$lex[ $k ]['scope'] = end( $scopes );
				$subquery           = self::is_word( $lex[ $k + 1 ] ?? [], [ 'SELECT' ] );
				$stack[]            = $subquery;
				if ( $subquery ) {
					$scopes[] = $next++;
				}
			} elseif ( ')' === $lex[ $k ]['type'] ) {
				if ( array_pop( $stack ) ) {
					array_pop( $scopes );
				}
				$lex[ $k ]['scope'] = end( $scopes );
			} else {
				$lex[ $k ]['scope'] = end( $scopes );
			}
		}

		return $lex;
	}

	/**
	 * Whether a character can be part of a word or number.
	 *
	 * @param string $char One character, or ''.
	 *
	 * @return bool
	 */
	private static function word_char( string $char ): bool {
		return '' !== $char && 1 === preg_match( '/^[A-Za-z0-9_]$/', $char );
	}

	/**
	 * Refuses a template at an offset, quoting the text there.
	 *
	 * @param string $template The SQL template.
	 * @param int    $offset   Where the problem is.
	 * @param string $cause    What is wrong.
	 *
	 * @return void
	 *
	 * @throws LogicException Always.
	 */
	private static function refuse( string $template, int $offset, string $cause ): void {
		$text = (string) preg_replace( '/\s.*$/s', '', substr( $template, $offset, 24 ) );

		throw new LogicException( "Unexpected [{$text}] at offset {$offset}: {$cause}." ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Not output; a developer error quoting the template.
	}

	/**
	 * What a token match is.
	 *
	 * @param array<int, string> $found The match of self::TOKENS.
	 *
	 * @return array{0: string, 1: string, 2?: string|null} [ 'table', name, alias ],
	 *               [ 'owner', alias ], [ 'insert', name ], [ 'across', name ]
	 *               or [ 'set', column, expression or null ].
	 */
	private static function kind( array $found ): array {
		if ( '' !== ( $found[1] ?? '' ) ) {
			return [ 'table', $found[1], $found[2] ?? '' ];
		}
		if ( '' !== ( $found[4] ?? '' ) ) {
			return [ in_array( $found[4], [ 'owner_select', 'owner_after' ], true ) ? 'across' : 'insert', $found[4] ];
		}
		if ( '' !== ( $found[5] ?? '' ) ) {
			// An unmatched group may come back as '' or not at all: the = tells.
			$expression = null;
			if ( false !== strpos( $found[0], '=' ) ) {
				$expression = (string) ( $found[6] ?? '' );
			}
			return [ 'set', $found[5], $expression ];
		}

		return [ 'owner', $found[3] ?? '' ];
	}

	/**
	 * Whether a lexeme is one of some words.
	 *
	 * @param array<string, mixed> $lexeme The lexeme (or []).
	 * @param string[]             $words  Upper-case words.
	 *
	 * @return bool
	 */
	private static function is_word( array $lexeme, array $words ): bool {
		return 'word' === ( $lexeme['type'] ?? '' ) && in_array( $lexeme['value'], $words, true );
	}

	/**
	 * Whether a lexeme is OR, XOR or ||.
	 *
	 * @param array<string, mixed> $lexeme The lexeme.
	 *
	 * @return bool
	 */
	private static function is_or( array $lexeme ): bool {
		return self::is_word( $lexeme, [ 'OR', 'XOR' ] ) || ( 'op' === $lexeme['type'] && '||' === $lexeme['value'] );
	}

	/**
	 * Each table token needs its own alias (one occurrence per alias, the
	 * INSERT's table aside) and exactly one owner token for that alias, in
	 * the same subquery.
	 *
	 * @param array<int, array<string, mixed>>                    $lex    The lexemes.
	 * @param array<string, array<int, array{0: string, 1: int}>> $tables Table tokens by alias: [ name, lexeme index ].
	 * @param array<string, int[]>                                $owners Owner tokens by alias: lexeme indexes.
	 *
	 * @return void
	 *
	 * @throws LogicException When they don't.
	 */
	private static function check_coverage( array $lex, array $tables, array $owners ): void {
		foreach ( $tables as $alias => $list ) {
			$alias = (string) $alias;
			$table = self::table_label( $list[0][0], $alias );
			$owner = self::owner_label( $alias );
			if ( count( $list ) > 1 ) {
				throw new LogicException( esc_html( "The table {$table} appears more than once; give each occurrence its own alias and owner token." ) );
			}
			$found = $owners[ $alias ] ?? [];
			if ( [] === $found ) {
				throw new LogicException( esc_html( "The table {$table} has no {$owner} token." ) );
			}
			if ( count( $found ) > 1 ) {
				throw new LogicException( esc_html( "The table {$table} has more than one {$owner} token." ) );
			}
			if ( $lex[ $found[0] ]['scope'] !== $lex[ $list[0][1] ]['scope'] ) {
				throw new LogicException( esc_html( "The token {$owner} is in a different subquery from its table {$table}." ) );
			}
		}
		foreach ( array_keys( $owners ) as $alias ) {
			if ( ! isset( $tables[ $alias ] ) ) {
				$owner = self::owner_label( (string) $alias );
				throw new LogicException( esc_html( "The token {$owner} names no table of the template." ) );
			}
		}
	}

	/**
	 * An owner token must be a conjunct of a WHERE or ON condition: right
	 * after WHERE, AND, ON or (, followed by AND, ) or the end of the
	 * condition, with no OR beside it at its level or around any parentheses
	 * that hold it, and in an ON only for the table that ON joins.
	 *
	 * @param array<int, array<string, mixed>> $lex   The lexemes.
	 * @param int                              $at    Index of the owner token.
	 * @param string                           $alias Its alias.
	 *
	 * @return void
	 *
	 * @throws LogicException When it isn't.
	 */
	private static function check_condition( array $lex, int $at, string $alias ): void {
		$label = self::owner_label( $alias );
		$count = count( $lex );
		$pos   = $at;
		$group = false;
		while ( true ) {
			$subject = $group ? "The parentheses around {$label}" : "The token {$label}";

			$prev = $pos - 1;
			if ( $prev >= 0 && self::is_or( $lex[ $prev ] ) ) {
				throw new LogicException( esc_html( "{$subject} shares its condition with OR, XOR or ||, which would let rows of other owners through." ) );
			}
			if ( $prev < 0 || ! ( '(' === $lex[ $prev ]['type'] || self::is_word( $lex[ $prev ], [ 'WHERE', 'AND', 'ON' ] ) ) ) {
				throw new LogicException( esc_html( "{$subject} must come right after WHERE, AND, ON or (." ) );
			}
			$next = ( $group ? $lex[ $pos ]['pair'] : $pos ) + 1;
			if ( $next < $count && self::is_or( $lex[ $next ] ) ) {
				throw new LogicException( esc_html( "{$subject} shares its condition with OR, XOR or ||, which would let rows of other owners through." ) );
			}
			if ( $next < $count && ! ( in_array( $lex[ $next ]['type'], [ ')', ',' ], true ) || self::is_word( $lex[ $next ], array_merge( [ 'AND' ], self::CLAUSE_END ) ) ) ) {
				throw new LogicException( esc_html( "{$subject} must be followed by AND, ) or the end of its condition." ) );
			}

			// Back to where this level starts.
			$start = $prev;
			if ( self::is_word( $lex[ $prev ], [ 'AND' ] ) ) {
				$start    = null;
				$seen_and = false;
				for ( $k = $prev - 1; $k >= 0; --$k ) {
					$lexeme = $lex[ $k ];
					if ( ')' === $lexeme['type'] ) {
						$k = $lexeme['pair'];
						continue;
					}
					if ( '(' === $lexeme['type'] || self::is_word( $lexeme, [ 'WHERE', 'ON' ] ) ) {
						$start = $k;
						break;
					}
					if ( self::is_or( $lexeme ) ) {
						throw new LogicException( esc_html( "{$subject} shares its condition with OR, XOR or ||, which would let rows of other owners through." ) );
					}
					if ( self::is_word( $lexeme, [ 'BETWEEN' ] ) && ! $seen_and ) {
						throw new LogicException( esc_html( "{$subject} is the upper bound of a BETWEEN, not a condition of its own." ) );
					}
					if ( self::is_word( $lexeme, [ 'AND' ] ) ) {
						$seen_and = true;
					}
					if ( ',' === $lexeme['type'] || self::is_word( $lexeme, self::NOT_CONDITION ) ) {
						throw new LogicException( esc_html( "{$subject} is not inside a WHERE or ON condition." ) );
					}
				}
				if ( null === $start ) {
					throw new LogicException( esc_html( "{$subject} is not inside a WHERE or ON condition." ) );
				}
			}

			// On to where this level ends.
			$closed = false;
			for ( $k = $next; $k < $count; ++$k ) {
				$lexeme = $lex[ $k ];
				if ( '(' === $lexeme['type'] ) {
					$k = $lexeme['pair'];
					continue;
				}
				if ( ')' === $lexeme['type'] ) {
					$closed = true;
					break;
				}
				if ( self::is_or( $lexeme ) ) {
					throw new LogicException( esc_html( "{$subject} shares its condition with OR, XOR or ||, which would let rows of other owners through." ) );
				}
				if ( ',' === $lexeme['type'] || self::is_word( $lexeme, self::CLAUSE_END ) ) {
					break;
				}
			}

			if ( '(' !== $lex[ $start ]['type'] ) {
				if ( self::is_word( $lex[ $start ], [ 'ON' ] ) ) {
					self::check_on( $lex, $start, $alias );
				}
				return;
			}
			if ( ! $closed ) {
				throw new LogicException( esc_html( "{$subject} is not inside a WHERE or ON condition." ) );
			}

			// The parentheses that hold it must be a condition of their own.
			$pos   = $start;
			$group = true;
		}
	}

	/**
	 * An owner token in an ON condition must be for the table that ON
	 * joins: in a LEFT JOIN, an ON condition on the left table filters
	 * nothing.
	 *
	 * @param array<int, array<string, mixed>> $lex   The lexemes.
	 * @param int                              $on    Index of the ON.
	 * @param string                           $alias The owner token's alias.
	 *
	 * @return void
	 *
	 * @throws LogicException When it isn't.
	 */
	private static function check_on( array $lex, int $on, string $alias ): void {
		$label = self::owner_label( $alias );

		// The joined table is what stands between the nearest JOIN and this ON.
		$join = null;
		for ( $k = $on - 1; $k >= 0; --$k ) {
			$lexeme = $lex[ $k ];
			if ( ')' === $lexeme['type'] ) {
				$k = $lexeme['pair'];
				continue;
			}
			if ( '(' === $lexeme['type'] ) {
				break;
			}
			if ( self::is_word( $lexeme, [ 'JOIN', 'STRAIGHT_JOIN' ] ) ) {
				$join = $k;
				break;
			}
		}

		$joined = null === $join || 2 !== $on - $join ? null : $lex[ $join + 1 ];
		if ( null === $joined || 'token' !== $joined['type'] || 'table' !== $joined['token'][0] ) {
			throw new LogicException( esc_html( "The token {$label} is in the ON condition of a joined table that is not an Epic Forms table token; scope the other tables in WHERE." ) );
		}
		if ( $joined['token'][2] !== $alias ) {
			$table = self::table_label( $joined['token'][1], $joined['token'][2] );
			throw new LogicException( esc_html( "The token {$label} is in the ON condition of the joined table {$table}; an ON condition may only scope the table it joins." ) );
		}
	}

	/**
	 * The table an INSERT writes to, when it is a token.
	 *
	 * @param string $template The SQL template.
	 *
	 * @return string|null Null when the template isn't an INSERT into a token.
	 */
	private static function insert_target( string $template ): ?string {
		if ( 1 === preg_match( '/^INSERT(?:\s+(?:LOW_PRIORITY|DELAYED|HIGH_PRIORITY|IGNORE))*(?:\s+INTO)?\s+\{(epicforms_[a-z0-9_]+)\}/i', ltrim( $template ), $match ) ) {
			return $match[1];
		}

		return null;
	}

	/**
	 * Checks the insert and {set} tokens: what kind of statement they are
	 * in, and where.
	 *
	 * @param array<int, array<string, mixed>> $lex        The lexemes.
	 * @param bool                             $tokened    Whether this is an INSERT with tokens.
	 * @param string|null                      $target     The INSERT's table, if it is a token.
	 * @param int|null                         $target_at  Its lexeme index.
	 * @param array<string, int[]>             $inserts    Lexeme indexes of each insert token.
	 * @param int[]                            $sets       Lexeme indexes of the {set} tokens.
	 *
	 * @return void
	 *
	 * @throws LogicException When they don't fit.
	 */
	private static function check_insert( array $lex, bool $tokened, ?string $target, ?int $target_at, array $inserts, array $sets ): void {
		if ( null === $target ) {
			if ( $tokened ) {
				throw new LogicException( 'An INSERT into an Epic Forms table must name it with its token, unaliased, right after INSERT INTO.' );
			}
			if ( [] !== $inserts || [] !== $sets ) {
				throw new LogicException( '{owner_col}, {owner_value}, {owner_set} and {set col} belong in an INSERT into an Epic Forms table.' );
			}
			return;
		}

		$table = self::table_label( $target, '' );
		$col   = $inserts['owner_col'] ?? [];
		$value = $inserts['owner_value'] ?? [];
		$set   = $inserts['owner_set'] ?? [];
		$pair  = 1 === count( $col ) && [] !== $value && [] === $set;
		$assig = 1 === count( $set ) && [] === $col && [] === $value;
		if ( ! $pair && ! $assig ) {
			throw new LogicException( esc_html( "An INSERT into {$table} needs {owner_col} with {owner_value}, or {owner_set}." ) );
		}

		if ( $pair ) {
			$at = $col[0];
			if ( $target_at !== $at - 2 || '(' !== $lex[ $at - 1 ]['type'] ) {
				throw new LogicException( esc_html( "{owner_col} must come right after {$table} (, as the first column." ) );
			}
			$places = self::value_places( $lex );
			sort( $value );
			if ( $value !== $places ) {
				throw new LogicException( '{owner_value} must be the first item of every VALUES row, or of the SELECT.' );
			}
		} else {
			$at = $set[0];
			if ( $target_at !== $at - 2 || ! self::is_word( $lex[ $at - 1 ], [ 'SET' ] ) ) {
				throw new LogicException( esc_html( "{owner_set} must come right after INSERT INTO {$table} SET." ) );
			}
		}

		// After ON DUPLICATE KEY UPDATE: {set col}, comma-separated, and nothing else.
		$count = count( $lex );
		$tail  = null;
		for ( $k = 0; $k + 3 < $count; ++$k ) {
			if ( 0 === $lex[ $k ]['depth'] && self::is_word( $lex[ $k ], [ 'ON' ] ) && self::is_word( $lex[ $k + 1 ], [ 'DUPLICATE' ] ) && self::is_word( $lex[ $k + 2 ], [ 'KEY' ] ) && self::is_word( $lex[ $k + 3 ], [ 'UPDATE' ] ) ) {
				$tail = $k + 4;
				break;
			}
		}
		$tail_sets = 0;
		if ( null !== $tail ) {
			$expect_set = true;
			for ( $k = $tail; $k < $count; ++$k ) {
				$lexeme = $lex[ $k ];
				if ( $expect_set && 'token' === $lexeme['type'] && 'set' === $lexeme['token'][0] ) {
					++$tail_sets;
					$expect_set = false;
				} elseif ( ! $expect_set && ',' === $lexeme['type'] ) {
					$expect_set = true;
				} else {
					throw new LogicException( 'After ON DUPLICATE KEY UPDATE only {set col} tokens and commas are allowed.' );
				}
			}
			if ( $expect_set ) {
				throw new LogicException( 'After ON DUPLICATE KEY UPDATE only {set col} tokens and commas are allowed.' );
			}
		}
		if ( count( $sets ) !== $tail_sets ) {
			throw new LogicException( '{set col} belongs only after ON DUPLICATE KEY UPDATE.' );
		}
	}

	/**
	 * Where an INSERT's rows start: the first item of each VALUES row and
	 * of each top-level SELECT.
	 *
	 * @param array<int, array<string, mixed>> $lex The lexemes.
	 *
	 * @return int[] Lexeme indexes, ascending.
	 */
	private static function value_places( array $lex ): array {
		$places = [];
		foreach ( $lex as $k => $lexeme ) {
			if ( 0 !== $lexeme['depth'] ) {
				continue;
			}
			if ( self::is_word( $lexeme, [ 'SELECT' ] ) ) {
				$places[] = $k + 1;
			} elseif ( self::is_word( $lexeme, [ 'VALUES', 'VALUE' ] ) ) {
				$j = $k + 1;
				while ( isset( $lex[ $j ] ) && '(' === $lex[ $j ]['type'] ) {
					$places[] = $j + 1;
					$j        = $lex[ $j ]['pair'] + 1;
					if ( ! isset( $lex[ $j ] ) || ',' !== $lex[ $j ]['type'] ) {
						break;
					}
					++$j;
				}
			}
		}
		sort( $places );

		return $places;
	}

	/**
	 * A table token, for messages.
	 *
	 * @param string $table The table.
	 * @param string $alias Its alias, or ''.
	 *
	 * @return string
	 */
	private static function table_label( string $table, string $alias ): string {
		return '' === $alias ? "{{$table}}" : "{{$table} {$alias}}";
	}

	/**
	 * An owner token, for messages.
	 *
	 * @param string $alias Its alias, or ''.
	 *
	 * @return string
	 */
	private static function owner_label( string $alias ): string {
		return '' === $alias ? '{owner}' : "{owner {$alias}}";
	}

	/**
	 * Whether all of some tables are ready, or none of them.
	 *
	 * @param string[] $tables Unprefixed table names.
	 * @param string   $what   What they are, for the error.
	 *
	 * @return bool
	 *
	 * @throws LogicException When some are ready and some aren't.
	 */
	private static function all_ready( array $tables, string $what ): bool {
		$ready = array_unique( array_map( [ self::class, 'owner_ready' ], $tables ) );
		if ( count( $ready ) > 1 ) {
			throw new LogicException( esc_html( "Some of {$what} have the owner column and some don't; give each table its own alias." ) );
		}

		return (bool) reset( $ready );
	}

	/**
	 * The current owner as a quoted SQL literal.
	 *
	 * @param array<string, bool> $ready        Readiness of each alias.
	 * @param bool                $target_ready Readiness of the INSERT's table.
	 * @param bool                $writes       Whether insert or {set} tokens are used.
	 *
	 * @return string
	 *
	 * @throws Epicformbuilder_Owner_Unknown When the owner can't be told, or a
	 *                                       table without the owner column is
	 *                                       queried for an owner other than ''.
	 */
	private static function owner_literal( array $ready, bool $target_ready, bool $writes ): string {
		$owner = Epicformbuilder_Owner::current();

		if ( '' !== $owner ) {
			if ( 1 !== preg_match( self::OWNER_FORMAT, $owner ) ) {
				throw new Epicformbuilder_Owner_Unknown( 'The owner is malformed.' );
			}
			if ( in_array( false, $ready, true ) || ( $writes && ! $target_ready ) ) {
				throw new Epicformbuilder_Owner_Unknown( 'This Epic Forms table has no owner column yet, so it can only be used by owner \'\'.' );
			}
		}

		// The charset excludes quotes and %, so prepare() can't reinterpret it.
		return "'" . esc_sql( $owner ) . "'";
	}

	/**
	 * Builds and runs an INSERT from column => value pairs.
	 *
	 * @param string               $verb  INSERT or INSERT IGNORE.
	 * @param string               $table An owned table, unprefixed.
	 * @param array<string, mixed> $data  Column => value.
	 *
	 * @return int|false
	 *
	 * @throws InvalidArgumentException When $data is empty.
	 */
	private static function write_insert( string $verb, string $table, array $data ) {
		self::check_table( $table );
		if ( [] === $data ) {
			throw new InvalidArgumentException( 'Epicformbuilder_Db::insert() needs at least one column.' );
		}

		$args    = [];
		$columns = [];
		$values  = [];
		foreach ( $data as $column => $value ) {
			$columns[] = self::column( $column );
			$values[]  = self::placeholder( $value, $args );
		}

		return self::query(
			"{$verb} INTO {{$table}} ({owner_col}" . implode( ', ', $columns ) . ') VALUES ({owner_value}' . implode( ', ', $values ) . ')',
			$args
		);
	}

	/**
	 * The AND-ed conditions for update() and delete(), after the owner's.
	 *
	 * @param array<string, mixed> $where Column => value.
	 * @param array                $args  Collects the placeholder values.
	 *
	 * @return string
	 */
	private static function where( array $where, array &$args ): string {
		$sql = '';
		foreach ( $where as $column => $value ) {
			$sql .= ' AND ' . self::column( $column ) . ( null === $value ? ' IS NULL' : ' = ' . self::placeholder( $value, $args ) );
		}

		return $sql;
	}

	/**
	 * A checked, quoted column name.
	 *
	 * @param mixed $column The column name.
	 *
	 * @return string
	 *
	 * @throws InvalidArgumentException When it's malformed.
	 * @throws LogicException           When it is the owner column.
	 */
	private static function column( $column ): string {
		if ( ! is_string( $column ) || 1 !== preg_match( self::COLUMN_NAME, $column ) ) {
			throw new InvalidArgumentException( 'Malformed column name.' );
		}
		if ( 'owner' === strtolower( $column ) ) {
			throw new LogicException( 'The owner column is written by Epicformbuilder_Db only.' );
		}

		return '`' . $column . '`';
	}

	/**
	 * The placeholder for a value, recording the value in $args.
	 *
	 * @param mixed $value The value; null becomes NULL.
	 * @param array $args  Collects the placeholder values.
	 *
	 * @return string
	 *
	 * @throws InvalidArgumentException When the value isn't a scalar or null.
	 */
	private static function placeholder( $value, array &$args ): string {
		if ( null === $value ) {
			return 'NULL';
		}
		if ( is_int( $value ) || is_bool( $value ) ) {
			$args[] = (int) $value;
			return '%d';
		}
		if ( is_float( $value ) || is_string( $value ) ) {
			$args[] = (string) $value;
			return '%s';
		}

		throw new InvalidArgumentException( 'Epicformbuilder_Db values must be scalars or null.' );
	}

	/**
	 * Refuses a table name that isn't an owned table.
	 *
	 * @param string $table Unprefixed table name.
	 *
	 * @return void
	 *
	 * @throws LogicException When it isn't.
	 */
	private static function check_table( string $table ): void {
		if ( 1 !== preg_match( self::TABLE_NAME, $table ) || ! in_array( $table, self::owned_tables(), true ) ) {
			throw new LogicException( esc_html( "Unknown table {$table}: an Epic Forms table must be registered through the epicforms_owned_tables filter." ) );
		}
	}
}
