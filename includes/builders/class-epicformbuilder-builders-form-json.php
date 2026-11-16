<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../class-epicformbuilder-builder.php';
require_once __DIR__ . '/class-epicformbuilder-builders-opaque.php';
require_once __DIR__ . '/../models/form/class-epicformbuilder-models-form-json.php';
require_once __DIR__ . '/../models/form/json/action/class-epicformbuilder-models-form-json-action-generic.php';

class Epicformbuilder_Builders_Form_Json implements Epicformbuilder_Builder {

	private Epicformbuilder_Models_Form_Json $json;

	private Epicformbuilder_Builders_Step $step_builder;

	private Epicformbuilder_Builders_Action $action_builder;

	private const ACTION_CLASS_MAP = [
		Epicformbuilder_Models_Form_Json_Action::TYPE_SUCCESS_MESSAGE    => Epicformbuilder_Models_Form_Json_Action_Success_Message::class,
		Epicformbuilder_Models_Form_Json_Action::TYPE_FAILURE_MESSAGE    => Epicformbuilder_Models_Form_Json_Action_Failure_Message::class,
		Epicformbuilder_Models_Form_Json_Action::TYPE_PROCESSING_MESSAGE => Epicformbuilder_Models_Form_Json_Action_Processing_Message::class,
		Epicformbuilder_Models_Form_Json_Action::TYPE_NOTIFICATION       => Epicformbuilder_Models_Form_Json_Action_Notification::class,
		Epicformbuilder_Models_Form_Json_Action::TYPE_CONFIRMATION_EMAIL => Epicformbuilder_Models_Form_Json_Action_Confirmation_Email::class,
		Epicformbuilder_Models_Form_Json_Action::TYPE_REDIRECT           => Epicformbuilder_Models_Form_Json_Action_Redirect_After_Submit::class,
		Epicformbuilder_Models_Form_Json_Action::TYPE_RECAPTCHA_V3       => Epicformbuilder_Models_Form_Json_Action_Captcha_Recaptcha::class,
		Epicformbuilder_Models_Form_Json_Action::TYPE_TURNSTILE          => Epicformbuilder_Models_Form_Json_Action_Captcha_Turnstile::class,
		Epicformbuilder_Models_Form_Json_Action::TYPE_HCAPTCHA           => Epicformbuilder_Models_Form_Json_Action_Captcha_Hcaptcha::class,
		Epicformbuilder_Models_Form_Json_Action::TYPE_TELEGRAM           => Epicformbuilder_Models_Form_Json_Action_Alert_Telegram::class,
		Epicformbuilder_Models_Form_Json_Action::TYPE_SLACK              => Epicformbuilder_Models_Form_Json_Action_Alert_Slack::class,
		Epicformbuilder_Models_Form_Json_Action::TYPE_DISCORD            => Epicformbuilder_Models_Form_Json_Action_Alert_Discord::class,
	];

	public function __construct( Epicformbuilder_Builders_Step $step_builder, Epicformbuilder_Builders_Action $action_builder ) {
		$this->step_builder   = $step_builder;
		$this->action_builder = $action_builder;
	}

	public function create( string $type = Epicformbuilder_Models_Form_Json::class ): Epicformbuilder_Builder {
		$this->json = new $type();
		return $this;
	}

	public function with_steps( array $data = [] ): Epicformbuilder_Builders_Form_Json {
		$this->json->steps = [];
		foreach ( $data as $step_data ) {
			$step                = $this->build( $this->step_builder->create(), $step_data );
			$this->json->steps[] = $step;
		}
		return $this;
	}

	public function with_actions( array $data = [] ): Epicformbuilder_Builders_Form_Json {
		/**
		 * Filters the component => model class map used to hydrate form actions.
		 * Add-ons register the model for each component they provide.
		 *
		 * @since 1.0.0
		 *
		 * @param array<string, string> $models Component name => class name.
		 */
		$models = (array) apply_filters( 'epicforms_action_models', self::ACTION_CLASS_MAP );

		foreach ( $data as $action_data ) {
			$component = (string) ( $action_data['component'] ?? '' );
			$class     = $models[ $component ] ?? null;

			if ( null !== $class && class_exists( $class ) ) {
				$action = $this->build( $this->action_builder->create( $class ), $action_data );
			} else {
				$action = Epicformbuilder_Models_Form_Json_Action_Generic::from_array( $action_data );
			}

			$this->json->actions[] = $action;
		}
		return $this;
	}

	/**
	 * Whether a top-level form JSON key is one this version understands.
	 *
	 * @param string $key Top-level key from the stored or posted form JSON.
	 */
	public function accepts( string $key ): bool {
		$key = strtolower( $key );

		return method_exists( $this, 'with_' . $key ) || property_exists( $this->json, $key );
	}

	/**
	 * Hydrates the form-level pinned components. An add-on registers its own
	 * model (a subclass of Epicformbuilder_Models_Form_Json_Pinned) per
	 * component; anything else keeps every key through the base model.
	 *
	 * @param mixed $data Raw `pinned` value from the form JSON.
	 */
	public function with_pinned( $data = [] ): Epicformbuilder_Builders_Form_Json {
		$this->json->pinned = [];

		if ( ! is_array( $data ) ) {
			return $this;
		}

		/**
		 * Filters the component => model class map used to hydrate pinned components.
		 *
		 * @since 1.1.0
		 *
		 * @param array<string, string> $models Component name => class name (a subclass of Epicformbuilder_Models_Form_Json_Pinned).
		 */
		$models = (array) apply_filters( 'epicforms_pinned_models', [] );

		foreach ( $data as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}

			$class = $models[ (string) ( $item['component'] ?? '' ) ] ?? Epicformbuilder_Models_Form_Json_Pinned::class;
			if ( ! is_string( $class ) || ! is_a( $class, Epicformbuilder_Models_Form_Json_Pinned::class, true ) ) {
				$class = Epicformbuilder_Models_Form_Json_Pinned::class;
			}

			$this->json->pinned[] = $class::from_array( $item );
		}

		return $this;
	}

	/**
	 * Hydrates the form's conversion tracking settings, every key present
	 * and checked (see Epicformbuilder_Models_Form_Json_Tracking::sanitize()).
	 *
	 * @since 1.2.0
	 *
	 * @param mixed $data Raw `tracking` value from the form JSON.
	 */
	public function with_tracking( $data = [] ): Epicformbuilder_Builders_Form_Json {
		$this->json->tracking = Epicformbuilder_Models_Form_Json_Tracking::sanitize( $data );

		return $this;
	}

	/**
	 * Hydrates the form's schedule and entry limit settings, every key present
	 * and checked (see Epicformbuilder_Models_Form_Json_Availability::sanitize()).
	 *
	 * @since 1.3.0
	 *
	 * @param mixed $data Raw `availability` value from the form JSON.
	 */
	public function with_availability( $data = [] ): Epicformbuilder_Builders_Form_Json {
		$this->json->availability = Epicformbuilder_Models_Form_Json_Availability::sanitize( $data );

		return $this;
	}

	/**
	 * Hydrates the form's `addons` map: one settings object per add-on, kept
	 * opaque but sanitized like an action's `addons`.
	 *
	 * @since 1.3.0
	 *
	 * @param mixed $data Raw `addons` value from the form JSON.
	 */
	public function with_addons( $data = [] ): Epicformbuilder_Builders_Form_Json {
		$this->json->addons = Epicformbuilder_Builders_Opaque::addons( $data );

		return $this;
	}

	/**
	 * Hydrates the form's `logic` list. Core never interprets it: an add-on
	 * stores rules there, one entry per `target` (a field or action id).
	 * Entries are kept opaque but sanitized. Strings keep their text exactly
	 * (a rule compares it with an option's text, e.g. "<10 employees"), so
	 * whoever renders them must escape them, as with field options.
	 *
	 * @since 1.1.0
	 *
	 * @param mixed $data Raw `logic` value from the form JSON.
	 */
	public function with_logic( $data = [] ): Epicformbuilder_Builders_Form_Json {
		$this->json->logic = [];

		if ( ! is_array( $data ) ) {
			return $this;
		}

		foreach ( $data as $entry ) {
			if ( ! is_array( $entry ) ) {
				continue;
			}

			// An entry, its rules list, a rule and a rule's list value: four levels.
			$entry = Epicformbuilder_Builders_Opaque::clean( $entry, 3 );

			if ( ! isset( $entry['target'] ) || ! is_string( $entry['target'] ) || '' === $entry['target'] ) {
				continue;
			}

			$this->json->logic[] = $entry;
		}

		return $this;
	}

	private function build( Epicformbuilder_Builder $builder, array $data = [] ): Epicformbuilder_Models_Form_Json_Part {
		foreach ( $data as $key => $value ) {
			$method_name = 'with_' . strtolower( Epicformbuilder_Builders_Abstract::convert_key_to_snake_case( $key ) );
			if ( Epicformbuilder_Builders_Form_Field::class === get_class( $builder ) && 'required' === $key ) {
				$value = new BoolIntType( $value );
			}
			$builder->{$method_name}( $value );
		}
		return $builder->get();
	}

	public function get() : Epicformbuilder_Models_Form_Json {
		return $this->json;
	}

	public function __call( string $name, array $arguments ): Epicformbuilder_Builders_Form_Json {
		$property_name = strtolower( str_replace( 'with_', '', $name ) );
		if ( ! property_exists( $this->json, $property_name ) ) {
			throw new Exception( 'No such ' . esc_html( get_class( $this->json ) ) . ' property as: ' . esc_html( $property_name ) );
		}
		if ( 0 === sizeof( $arguments ) ) {
			throw new Exception( esc_html( get_class( $this->json ) ) . ' property ' . esc_html( $property_name ) . ' must have value to set.' );
		}
		$this->json->{$property_name} = $arguments[0];
		return $this;
	}
}
