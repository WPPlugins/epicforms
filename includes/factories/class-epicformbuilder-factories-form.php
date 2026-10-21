<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* Models. */
require_once __DIR__ . '/../models/class-epicformbuilder-models-forms.php';
require_once __DIR__ . '/../models/class-epicformbuilder-models-form-draft.php';
require_once __DIR__ . '/../models/form/json/class-epicformbuilder-models-form-json-field.php';
require_once __DIR__ . '/../models/form/json/class-epicformbuilder-models-form-json-action.php';
/* Builders. */
require_once __DIR__ . '/../builders/class-epicformbuilder-builders-form.php';
require_once __DIR__ . '/../builders/class-epicformbuilder-builders-step.php';
require_once __DIR__ . '/../builders/class-epicformbuilder-builders-action.php';
require_once __DIR__ . '/../builders/class-epicformbuilder-builders-form-json.php';

class Epicformbuilder_Factories_Form {

	private Epicformbuilder_Builders_Form $form_builder;

	public function __construct() {
		$field_builder      = new Epicformbuilder_Builders_Form_Field();
		$layout_builder     = new Epicformbuilder_Builders_Form_Layout();
		$step_builder       = new Epicformbuilder_Builders_Step( $field_builder, $layout_builder );
		$action_builder     = new Epicformbuilder_Builders_Action();
		$json_builder       = new Epicformbuilder_Builders_Form_Json( $step_builder, $action_builder );
		$this->form_builder = new Epicformbuilder_Builders_Form( $json_builder );
	}

	/**
	 * Form factory method to create a new form instance.
	 *
	 * @param string      $uid
	 * @param int         $revision
	 * @param string      $json
	 * @param int         $is_deleted
	 * @param string      $created_utc
	 * @param string|null $updated_utc
	 *
	 * @return Epicformbuilder_Models_Form
	 * @throws Exception
	 */
	public function form( string $uid, int $revision, string $json, int $is_deleted, string $created_utc, ?string $updated_utc ): Epicformbuilder_Models_Form {
		return $this->create( Epicformbuilder_Models_Form::class, $uid, $revision, $json, $is_deleted, $created_utc, $updated_utc );
	}

	/**
	 * @param string      $uid
	 * @param string      $json
	 * @param int         $is_deleted
	 * @param string      $created_utc
	 * @param string|null $updated_utc
	 * @param ?DateTime   $published
	 * @return Epicformbuilder_Models_Forms|Epicformbuilder_Models_Form_Draft
	 * @throws Exception
	 */
	public function draft( string $uid, string $json, int $is_deleted, string $created_utc, ?string $updated_utc, ?DateTimeInterface $published = null ): Epicformbuilder_Models_Forms {
		return $this->create(
			Epicformbuilder_Models_Form_Draft::class,
			$uid,
			null,
			$json,
			$is_deleted,
			$created_utc,
			$updated_utc,
			$published
		);
	}

	/**
	 * @param string    $type
	 * @param string    $uid
	 * @param ?int      $revision
	 * @param string    $json
	 * @param int       $is_deleted
	 * @param string    $created_utc
	 * @param ?string   $updated_utc
	 * @param ?DateTime $published
	 * @return Epicformbuilder_Models_Forms|Epicformbuilder_Models_Form_Draft|Epicformbuilder_Models_Form
	 * @throws Exception
	 */
	private function create(
		string $type,
		string $uid,
		?int $revision,
		string $json,
		int $is_deleted,
		string $created_utc,
		?string $updated_utc,
		?DateTimeInterface $published = null
	): Epicformbuilder_Models_Forms {
		$builder = $this->form_builder->create( $type )->with_uid( $uid );
		if ( ! is_null( $revision ) ) {
			$builder = $builder->with_revision( $revision );
		}

		$builder = $builder->with_json( json_decode( $json, true ) );

		$created_at = new DateTime( $created_utc, new DateTimeZone( 'UTC' ) );

		// $updated_utc is $wpdb-column-nullable in signature, but both
		// Epicformbuilder_Models_Form::$updated_utc and
		// Epicformbuilder_Models_Form_Draft::$updated_utc are declared as a
		// non-nullable DateTime, so an absent value falls back to the
		// created time rather than being passed to DateTime::__construct().
		$updated_at = null === $updated_utc
			? $created_at
			: new DateTime( $updated_utc, new DateTimeZone( 'UTC' ) );

		$builder = $builder
			->with_is_deleted( $is_deleted )
			->with_created_utc( $created_at )
			->with_updated_utc( $updated_at );

		if ( Epicformbuilder_Models_Form_Draft::class === $type ) {
			$builder->with_published( $published );
		}

		return $builder->get();
	}
}
