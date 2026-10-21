<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Epicformbuilder Form Extractors Trait
 *
 * @package epicformbuilder/models
 */
trait Epicformbuilder_Form_Extractors_Trait {

	/**
	 * Extract fields by component type from a form.
	 *
	 * @param Epicformbuilder_Models_Form $form Form object to extract fields from.
	 * @param string                      $type Type of component to extract fields for.
	 * @return array
	 */
	public static function extract_fields_by_component( Epicformbuilder_Models_Form $form, string $type ): array {
		return array_reduce(
			$form->json->steps,
			function ( $acc, $step ) use ( $type ) {
				return array_reduce(
					$step->fields,
					function ( $acc, $field ) use ( $type ) {
						if ( $field->component === $type ) {
							$acc[] = $field;
						}
						return $acc;
					},
					$acc
				);
			},
			[]
		);
	}

	/**
	 * Extract actions by action type from a form.
	 *
	 * @param Epicformbuilder_Models_Form $form Form object to extract actions from.
	 * @param string                      $type See Action::TYPE_* for the types available.
	 *
	 * @return Epicformbuilder_Models_Form_Json_Action[]
	 */
	public static function extract_actions_by_component( Epicformbuilder_Models_Form $form, string $type ): array {
		return array_reduce(
			$form->json->actions,
			function ( array $acc, Epicformbuilder_Models_Form_Json_Action $action ) use ( $type ) {
				if ( $action->component === $type ) {
					$acc[] = $action;
				}
				return $acc;
			},
			[]
		);
	}

	/**
	 * Extract field by a tag from a form.
	 *
	 * @param Epicformbuilder_Models_Form $form Form object to extract field from.
	 * @param string                      $tag The tag of the field to extract.
	 * @return Epicformbuilder_Models_Form_Json_Field|null
	 */
	public static function extract_field_by_tag( Epicformbuilder_Models_Form $form, string $tag ): ?Epicformbuilder_Models_Form_Json_Field {
		if ( empty( $tag ) ) {
			return null;
		}

		return array_reduce(
			$form->json->steps,
			fn ( $acc, $step ) => array_reduce(
				$step->fields,
				fn ( $acc, $field ) => $field->tag === $tag ? $field : $acc,
				$acc
			),
			null
		);
	}
}
