<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../class-epicformbuilder-repository.php';

class Epicformbuilder_Repositories_Forms implements Epicformbuilder_Repository {

	/** @var int default MySQL query limit */
	public const DEFAULT_LIMIT = 5;

	/**
	 * Database table name.
	 *
	 * @var string
	 */
	public static string $table = 'epicforms_forms';

	private Epicformbuilder_Factories_Form $form_factory;

	public function __construct( Epicformbuilder_Factories_Form $form_factory ) {
		$this->form_factory = $form_factory;
	}

	/**
	 * Get all forms of revision and version for
	 * which there are submissions present in range
	 *
	 * Returns generator since some spam accounts
	 * have 10th thousands of forms created
	 *
	 * @since 1.7.0 Takes the first and last moment, not whole UTC days.
	 *
	 * @param string            $form Form UID.
	 * @param DateTimeInterface $from First moment of the range (inclusive).
	 * @param DateTimeInterface $to   Last moment of the range (inclusive).
	 * @return Generator
	 * @throws Exception
	 */
	public function get_form_revisions_by_submissions_in_range( string $form, DateTimeInterface $from, DateTimeInterface $to ): Generator {
		// phpcs:ignore Generic.Commenting.DocComment.MissingShort
		$sql = '
			SELECT
				frm.uid,
				frm.revision,
				frm.json,
				frm.created_utc,
				frm.updated_utc
			FROM {epicforms_forms frm}
			LEFT JOIN {epicforms_submissions rsp} ON rsp.form_uid = frm.uid AND rsp.revision = frm.revision AND {owner rsp}
			WHERE
				{owner frm}
				AND rsp.form_uid = %s
				AND rsp.created_utc BETWEEN %s AND %s
				AND rsp.is_deleted = 0
				AND frm.is_deleted = 0
			GROUP BY frm.uid, frm.revision
			ORDER BY frm.created_utc DESC
		';

		// One row per form revision that has submissions in range: a handful,
		// so a single buffered read is fine.
		$rows = Epicformbuilder_Db::get_results( $sql, [ $form, gmdate( 'Y-m-d H:i:s', $from->getTimestamp() ), gmdate( 'Y-m-d H:i:s', $to->getTimestamp() ) ] );

		foreach ( $rows as $row ) {
			$form = $this->form_factory->form(
				$row['uid'],
				intval( $row['revision'] ),
				$row['json'],
				0,
				$row['created_utc'],
				$row['updated_utc']
			);

			yield array_reduce(
				$form->json->steps,
				function ( $acc, $step ) {
					return array_reduce(
						$step->fields,
						function ( $acc, Epicformbuilder_Models_Form_Json_Field $field ) {
							$data              = [
								'id'        => $field->id,
								'component' => $field->component,
								'label'     => $field->label,
							];
							$acc[ $field->id ] = $data;
							return $acc;
						},
						$acc
					);
				},
				[]
			);
		}
	}

	/**
	 * @param string $uid
	 * @return Epicformbuilder_Models_Forms|Epicformbuilder_Models_Form|Epicformbuilder_Models_No_Form
	 * @throws Exception
	 */
	public function get( string $uid ): Epicformbuilder_Models_Forms {
		$cache_key = Epicformbuilder_Owner::key( $uid );
		$form      = wp_cache_get( $cache_key, 'epicforms_forms' );
		if ( false !== $form ) {
			return $form;
		}

		$sql = '
			SELECT
				uid,
				revision,
				`json`,
				is_deleted,
				created_utc,
				updated_utc
			FROM {epicforms_forms}
			WHERE
				{owner}
				AND uid = %s
			ORDER BY revision DESC
			LIMIT 1
		';

		$data = Epicformbuilder_Db::get_row( $sql, [ $uid ] );
		if ( null === $data ) {
			$form = new Epicformbuilder_Models_No_Form( $uid );
		} else {
			$form = $this->form_factory->form(
				$data['uid'],
				intval( $data['revision'] ),
				$data['json'],
				intval( $data['is_deleted'] ),
				$data['created_utc'],
				$data['updated_utc']
			);
		}

		wp_cache_set( $cache_key, $form, 'epicforms_forms', MINUTE_IN_SECONDS * 10 );

		return $form;
	}

	/**
	 * @param Epicformbuilder_Models_Forms $form
	 *
	 * @return bool
	 */
	public function upsert( Epicformbuilder_Models_Forms $form ): bool {
		$sql = '
			INSERT INTO {epicforms_forms}
			SET
				{owner_set}
				uid = %s,
				revision = %d,
				`json` = NULLIF(%s, %s),
				is_deleted = %d,
				created_utc = %s,
				updated_utc = %s
			ON DUPLICATE KEY UPDATE
				{set json},
				{set is_deleted},
				{set updated_utc}
		';
		/* Cast bool false to empty string. */
		$json = (string) json_encode( $form->json, JSON_UNESCAPED_SLASHES );

		wp_cache_delete( Epicformbuilder_Owner::key( $form->uid ), 'epicforms_forms' );

		return (bool) Epicformbuilder_Db::query(
			$sql,
			[
				$form->uid,
				$form->revision,
				$json,
				'',
				$form->is_deleted,
				$form->created_utc->format( 'Y-m-d H:i:s' ),
				$form->updated_utc->format( 'Y-m-d H:i:s' ),
			]
		);
	}

	/**
	 * Returns the number of published forms ignoring same forms but of different revisions.
	 *
	 * @return int
	 */
	public function get_number_of_published_forms(): int {
		return intval( Epicformbuilder_Db::get_var( 'SELECT COUNT(DISTINCT uid) FROM {epicforms_forms} WHERE {owner}' ) );
	}

	/**
	 * Returns the raw JSON of published forms of the latest revision,
	 * without hydrating them, oldest first.
	 *
	 * @since 1.2.0
	 *
	 * @param int $start Offset to start from.
	 * @param int $limit Number of forms to return.
	 *
	 * @return array<string, string> Form uid => stored JSON.
	 */
	public function published_json( int $start = 0, int $limit = 100 ): array {
		return $this->published_json_page( '', $start, $limit );
	}

	/**
	 * Returns the raw JSON of published forms of the latest revision, in uid
	 * order, starting after a uid. Paging with the last uid of each page
	 * reads every form once even while forms are published or deleted
	 * meanwhile (an offset would shift).
	 *
	 * @since 1.7.0
	 *
	 * @param string $after_uid Uid to start after; '' starts at the first form.
	 * @param int    $limit     Number of forms to return.
	 *
	 * @return array<string, string> Form uid => stored JSON.
	 */
	public function published_json_after( string $after_uid = '', int $limit = 100 ): array {
		return $this->published_json_page( $after_uid, 0, $limit );
	}

	/**
	 * One page of published_json() / published_json_after(): the latest
	 * revision of each of the owner's forms after a uid, not deleted, in uid
	 * order. The LIMIT stays outside the join, so a form whose latest
	 * revision is deleted never takes a place on the page. The MAX(revision)
	 * subquery still groups every remaining uid of the owner on each page,
	 * which is fine at current sizes.
	 *
	 * @param string $after_uid Uid to start after ('' for every form; uids are never empty).
	 * @param int    $start     Offset to start from.
	 * @param int    $limit     Number of forms to return.
	 *
	 * @return array<string, string> Form uid => stored JSON.
	 */
	private function published_json_page( string $after_uid, int $start, int $limit ): array {
		$sql  = '
			SELECT
				ef.uid,
				ef.json
			FROM {epicforms_forms ef}
			INNER JOIN (
				SELECT uid, MAX(revision) AS max_revision
				FROM {epicforms_forms}
				WHERE {owner} AND uid > %s
				GROUP BY uid
			) ef_recents ON ef_recents.uid = ef.uid AND ef_recents.max_revision = ef.revision AND ef.is_deleted = 0
			WHERE {owner ef} AND ef.uid > %s
			ORDER BY ef.uid ASC
			LIMIT %d, %d
		';
		$rows = Epicformbuilder_Db::get_results( $sql, [ $after_uid, $after_uid, $start, $limit ] );

		return array_column( (array) $rows, 'json', 'uid' );
	}

	/**
	 * Returns published forms of the latest revision.
	 *
	 * @since 1.1.0
	 *
	 * @param int $start Offset to start from.
	 * @param int $limit Number of forms to return.
	 *
	 * @return Epicformbuilder_Models_Forms[] Array of forms.
	 * @throws Exception In case of data for created and updates timestamps could not be converted into DateTime objects.
	 */
	public function published( int $start = 0, int $limit = 5 ): array {
		$sql  = '
			SELECT
				ef.uid,
				ef.revision,
				ef.json,
				ef.is_deleted,
				ef.created_utc,
				ef.updated_utc
			FROM {epicforms_forms ef}
			INNER JOIN (
				SELECT uid, MAX(revision) AS max_revision
				FROM {epicforms_forms}
				WHERE {owner}
				GROUP BY uid
			) ef_recents ON ef_recents.uid = ef.uid AND ef_recents.max_revision = ef.revision AND ef.is_deleted = 0
			WHERE {owner ef}
			ORDER BY ef.updated_utc DESC
			LIMIT %d, %d
		';
		$rows = Epicformbuilder_Db::get_results( $sql, [ $start, $limit ] );

		$form_factory = new Epicformbuilder_Factories_Form();
		$forms        = [];
		foreach ( $rows as $data ) {
			// One form that no longer hydrates (e.g. a field left with props its
			// model doesn't know) must not take the whole list down: the block and
			// widget form pickers would fail for every form.
			try {
				$forms[ $data['uid'] ] = $form_factory->form(
					$data['uid'],
					(int) $data['revision'],
					$data['json'],
					intval( $data['is_deleted'] ),
					$data['created_utc'],
					$data['updated_utc']
				);
			} catch ( Throwable $e ) {
				Epicformbuilder_Services_Logger::log(
					sprintf( 'Published form %1$s skipped, it could not be read: %2$s', $data['uid'], $e->getMessage() ),
					Epicformbuilder_Services_Logger::LEVEL_ERROR
				);
			}
		}
		return $forms;
	}
}
