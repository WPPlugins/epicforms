<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* Builders. */
require_once __DIR__ . '/../class-epicformbuilder-builder.php';
require_once __DIR__ . '/class-epicformbuilder-builders-abstract.php';
/* Models. */
require_once __DIR__ . '/../models/class-epicformbuilder-models-form.php';
require_once __DIR__ . '/../models/class-epicformbuilder-models-forms.php';

/**
 * Class FormBuilder
 * @package builders
 *
 * @method Epicformbuilder_Builders_Form with_uid( string $uid )
 * @method Epicformbuilder_Builders_Form with_revision( int $revision )
 * @method Epicformbuilder_Builders_Form with_is_deleted( int $isDeleted  )
 * @method Epicformbuilder_Builders_Form with_created_utc(DateTime $createdUTC )
 * @method Epicformbuilder_Builders_Form with_updated_utc(DateTime $updatedUTC )
 * @method Epicformbuilder_Builders_Form with_published( DateTimeInterface $published ) - exists only for FormDraft, calling on Form will cause the error
 *
 */
class Epicformbuilder_Builders_Form extends Epicformbuilder_Builders_Abstract implements Epicformbuilder_Builder {
	/**
	 * @param string $type
	 * @return Epicformbuilder_Builder|Epicformbuilder_Builders_Form
	 */
	public function create( string $type = Epicformbuilder_Models_Form::class ): Epicformbuilder_Builder {
		$this->form = new $type();
		return $this;
	}

	public function get() {
		return $this->form;
	}
}
