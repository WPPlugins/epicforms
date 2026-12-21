<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * REST API: Epicformbuilder_Actions_REST_API_Form_Submission_Create class
 *
 * @author Epic
 * @package Epicformbuilder\REST_API
 */

require_once __DIR__ . '/../class-epicformbuilder-rest-api-handler.php';
require_once __DIR__ . '/../factories/class-epicformbuilder-factories-form.php';
require_once __DIR__ . '/../repositories/class-epicformbuilder-repositories-forms.php';
require_once __DIR__ . '/../repositories/class-epicformbuilder-repositories-statistics.php';
require_once __DIR__ . '/../views/json/class-epicformbuilder-views-json-forms.php';
require_once __DIR__ . '/../repositories/conditions/class-epicformbuilder-repositories-conditions-form-between-dates.php';
require_once __DIR__ . '/../models/class-epicformbuilder-models-no-form.php';
require_once __DIR__ . '/../models/class-epicformbuilder-models-no-submission.php';
require_once __DIR__ . '/../services/class-epicformbuilder-services-html-sanitizer.php';
require_once __DIR__ . '/../services/class-epicformbuilder-services-submission-token.php';
require_once __DIR__ . '/../services/class-epicformbuilder-services-pending-values.php';
require_once __DIR__ . '/../services/class-epicformbuilder-services-submission-merge.php';
require_once __DIR__ . '/../services/class-epicformbuilder-services-rate-limit.php';
require_once __DIR__ . '/../services/class-epicformbuilder-services-spam-verdict.php';
require_once __DIR__ . '/../services/class-epicformbuilder-services-spam-folder.php';
require_once __DIR__ . '/../services/class-epicformbuilder-services-success-messages.php';
require_once __DIR__ . '/../services/class-epicformbuilder-services-availability.php';

/**
 * Handler for POST /epicforms/v1.0.0/form/{form}/submission.
 */
class Epicformbuilder_Handlers_REST_API_Form_Submission_Create implements Epicformbuilder_REST_API_Handler {

	/**
	 * Callback for /epicformbuilder/v1/form/submission/create endpoint.
	 *
	 * @param WP_REST_Request $request REST API request object.
	 *
	 * @return WP_Error|WP_REST_Response
	 */
	public static function callback( WP_REST_Request $request ) {
		// Throttle scripted submissions: 30 per minute per IP. Checked before
		// the token so token-less floods are counted too.
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		if ( Epicformbuilder_Services_Rate_Limit::exceeded( 'submit:' . $ip, 30, MINUTE_IN_SECONDS ) ) {
			return new WP_Error( 'epicforms_rate_limited', __( 'Too many submissions. Please wait a minute and try again.', 'epicforms' ), [ 'status' => 429 ] );
		}

		// WP_REST_Request::get_param() resolves URL params before the request
		// body per get_parameter_order() — except the order is JSON-before-URL
		// for an `application/json` POST, which every real client here sends.
		// get_param( 'form' ) would then read the client-supplied JSON body's
		// `form` key, making both sides of the token's form-claim check below
		// attacker-controlled. The route itself is the only untamperable
		// source for which form this request targets.
		$form_uid = $request->get_url_params()['form'] ?? '';

		$token = Epicformbuilder_Services_Submission_Token::verify(
			(string) $request->get_header( 'X-Epicforms-Submission' )
		);

		if ( null === $token || $token->form_uid !== $form_uid ) {
			return new WP_Error(
				'epicforms_invalid_submission_token',
				__( 'This form session has expired. Please reload the page and try again.', 'epicforms' ),
				[ 'status' => 401 ]
			);
		}

		try {
			$form_factory          = new Epicformbuilder_Factories_Form();
			$form_repository       = new Epicformbuilder_Repositories_Forms( $form_factory );
			$submission_factory    = new Epicformbuilder_Factories_Submission();
			$submission_repository = new Epicformbuilder_Repositories_Submissions( $form_factory, $submission_factory );

			// The token is valid for 24h and is not single-use, and upsert() is
			// ON DUPLICATE KEY UPDATE, so re-posting the same token would
			// otherwise silently overwrite the stored submission and re-fire
			// epicforms_submission_after_create — duplicate notifications,
			// exports and statistics for one real submission. Once a
			// submission exists for this UID, every further use of the token
			// is a replay, not a new attempt.
			$existing = $submission_repository->get( $token->uid );

			if ( ! ( $existing['submission'] instanceof Epicformbuilder_Models_No_Submission ) ) {
				return new WP_Error(
					'epicforms_submission_already_exists',
					__( 'This submission has already been received.', 'epicforms' ),
					[ 'status' => 409 ]
				);
			}

			$form = $form_repository->get( $form_uid );

			if ( Epicformbuilder_Models_No_Form::class === get_class( $form ) || ! empty( $form->is_deleted ) ) {
				// A token can outlive the form it was issued for — the form is
				// deleted after the visitor loads it, or the link is stale. Fail
				// cleanly here, before sanitize_submission()/merge() are handed a
				// form they are typed against, not this placeholder.
				return new WP_Error(
					'epicforms_form_not_found',
					__( 'This form is no longer available.', 'epicforms' ),
					[ 'status' => 404 ]
				);
			}

			$today = ( new DateTimeImmutable( 'now', new DateTimeZone( 'UTC' ) ) )->format( 'Y-m-d H:i:s' );

			$submission = $submission_factory->create(
				$token->uid,
				$form_uid,
				$form->revision,
				$request->get_body(),
				$today,
				null,
				null,
				null
			);

			// This endpoint is public, so the payload is untrusted markup rather
			// than whatever the editor produced. Constrain it before any addon
			// or the dashboard sees it.
			$submission->json = Epicformbuilder_Services_Html_Sanitizer::sanitize_submission( $submission->json, $form );

			// Replace every value the server established for itself. The client
			// may select among recorded items; it may never introduce one.
			$pending = Epicformbuilder_Services_Pending_Values::get( $token->uid );

			$merged = Epicformbuilder_Services_Submission_Merge::merge(
				$submission->json,
				$pending,
				$form
			);

			if ( is_wp_error( $merged ) ) {
				return $merged;
			}

			$submission->json = $merged->json;

			// A form that is switched off, not open, closed or full for
			// everyone refuses before any add-on runs: something an add-on
			// uses up in the filter below (a coupon claim) is not lost to an
			// entry that is turned away, and a closed form doesn't ask a guest
			// for an email first. This look needs no lock and no visitor (the
			// person limit is checked after the filter); the locked check
			// further down still has the last word.
			$early = Epicformbuilder_Services_Availability::state( $form );

			if ( Epicformbuilder_Services_Availability::OPEN !== $early['code'] ) {
				/** This filter is documented below, where the locked check applies it. */
				if ( ! apply_filters( 'epicforms_accept_over_limit', Epicformbuilder_Services_Availability::holds_settled_payment( $form, $pending ), $submission, $form, $early ) ) {
					return Epicformbuilder_Services_Availability::refuse( $token->uid, $pending, $early );
				}
			}

			/**
			 * Filters the submission before creating it.
			 *
			 * Returning a WP_Error rejects the submission: nothing is stored and
			 * the error is returned to the visitor. Recorded pending values are
			 * left in place so that work already performed is not lost.
			 *
			 * @since 1.0.0
			 *
			 * @param Epicformbuilder_Models_Submission $submission The submission.
			 * @param Epicformbuilder_Models_Form       $form       The form.
			 *
			 * @return Epicformbuilder_Models_Submission|WP_Error
			 */
			$submission = apply_filters( 'epicforms_submission_before_create', $submission, $form );

			if ( is_wp_error( $submission ) ) {
				return $submission;
			}

			// Who sent it: a signed-in visitor by account, and the email
			// the per-person limit counts a guest by. A guest who left
			// that email out can fix it and send again with this token,
			// so their recorded values stay.
			$user_id = get_current_user_id();
			if ( $user_id > 0 ) {
				$submission->user_id = $user_id;
			}

			$email = Epicformbuilder_Services_Availability::person_email( $form, $submission->json, $user_id );
			if ( is_wp_error( $email ) ) {
				return $email;
			}

			if ( '' !== $email ) {
				$submission->email = $email;
			}

			// Counting entries and storing this one happen under the form's
			// lock, so two visitors racing for the last spot can't both get
			// it. Schedule and switch need no lock.
			$locked = Epicformbuilder_Services_Availability::limits_enabled( $form );

			if ( $locked && ! Epicformbuilder_Services_Availability::lock( $form_uid ) ) {
				return new WP_Error( 'epicforms_busy', __( 'The form is busy. Please try again.', 'epicforms' ), [ 'status' => 503 ] );
			}

			$refusal = null;

			try {
				$state = Epicformbuilder_Services_Availability::state( $form, $user_id, $email );

				if ( Epicformbuilder_Services_Availability::OPEN !== $state['code'] ) {
					/**
					 * Filters whether a submission the form would refuse is stored
					 * anyway, marked as accepted over the limit.
					 *
					 * True by default when the server recorded a settled payment
					 * for it (not a free, 100%-discount one): the visitor has paid
					 * (the spot went while they did, or the form closed), so
					 * they're never turned away. The owner sees the mark and can
					 * refund. What the browser sent never counts as a payment.
					 *
					 * @since 1.3.0
					 *
					 * @param bool                                                 $accept     Whether to store it.
					 * @param Epicformbuilder_Models_Submission                    $submission The submission.
					 * @param Epicformbuilder_Models_Form                          $form       The form.
					 * @param array{code: string, message: string, reason: string} $state      Why the form would refuse it.
					 */
					if ( apply_filters( 'epicforms_accept_over_limit', Epicformbuilder_Services_Availability::holds_settled_payment( $form, $pending ), $submission, $form, $state ) ) {
						$submission->over_limit_utc = new DateTime( 'now', new DateTimeZone( 'UTC' ) );
					} else {
						$refusal = $state;
					}
				}

				if ( null === $refusal ) {
					// Suspected spam is stored, never refused: it goes to the spam
					// folder and the visitor sees the same success as anyone else.
					// Until the migration adding the spam columns has run there is
					// no folder to put it in, so it goes to the inbox as before.
					$spam_reason = Epicformbuilder_Repositories_Submissions::spam_columns_exist()
						? Epicformbuilder_Services_Spam_Verdict::judge(
							$submission,
							$form,
							[
								'request' => $request,
								'token'   => $token,
								'pending' => $pending,
							]
						)
						: null;

					if ( null !== $spam_reason ) {
						$submission->spam_utc    = new DateTime( 'now', new DateTimeZone( 'UTC' ) );
						$submission->spam_reason = $spam_reason;
					}

					/**
					 * Filters whether an entry the form accepts is marked as over a
					 * limit of the add-on's own (a plan's monthly cap, say). It is
					 * stored and the visitor sees the usual success: the form
					 * never closes. Show it locked with `epicforms_submission_locked`.
					 *
					 * @since 1.5.0
					 *
					 * @param bool                              $over       False by default.
					 * @param Epicformbuilder_Models_Submission $submission The entry (`spam_utc` is set when it goes to the spam folder).
					 * @param Epicformbuilder_Models_Form       $form       The form.
					 */
					if ( null === $submission->over_limit_utc && true === (bool) apply_filters( 'epicforms_submission_over_limit', false, $submission, $form ) ) {
						$submission->over_limit_utc = new DateTime( 'now', new DateTimeZone( 'UTC' ) );
					}

					$result = $submission_repository->upsert( $submission );
				}
			} finally {
				if ( $locked ) {
					Epicformbuilder_Services_Availability::unlock( $form_uid );
				}
			}

			if ( null !== $refusal ) {
				return Epicformbuilder_Services_Availability::refuse( $token->uid, $pending, $refusal );
			}

			if ( $result ) {
				Epicformbuilder_Services_Pending_Values::consume( $token->uid );

				if ( ! empty( $merged->released ) ) {
					$kept_out = [];

					foreach ( $merged->released as $item ) {
						if ( ! isset( $pending[ $item['field_id'] ][ $item['item_key'] ] ) ) {
							// Both $merged->released and $pending come from the same
							// pre-consume snapshot, so this should be unreachable. If
							// it happens anyway, a bogus [ 'value' => [], 'meta' => [] ]
							// would hand a storage addon an empty bucket/key — per
							// docs/hooks.md, `meta` is how it locates the object — so
							// it would either no-op or, worse, mis-target a delete.
							// Skip the item instead of fabricating one.
							error_log( // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
								sprintf(
									'epicforms: pending value missing for released item field_id=%s item_key=%s submission_uid=%s',
									$item['field_id'],
									$item['item_key'],
									$token->uid
								)
							);

							continue;
						}

						$kept_out[ $item['field_id'] ][ $item['item_key'] ] = $pending[ $item['field_id'] ][ $item['item_key'] ];
					}

					$released = Epicformbuilder_Services_Pending_Values::items( $kept_out );

					/**
					 * Fires for recorded items that will not become part of a submission.
					 *
					 * `value` is what would have gone into the submission had the item
					 * been kept (for a file: its url, name and size). Storage addons
					 * delete the underlying object using `meta` instead, which is why
					 * that travels with the item too — the bucket and key live there,
					 * not in `value`, and are not derivable from the item key alone.
					 *
					 * @since 1.0.0
					 *
					 * @param array  $items          Each [ 'field_id', 'item_key', 'value', 'meta' ].
					 * @param string $submission_uid Submission the items belonged to.
					 */
					if ( ! empty( $released ) ) {
						do_action( 'epicforms_pending_values_released', $released, $token->uid );
					}
				}

				if ( null !== $spam_reason ) {
					// Instead of after_create, so notifications, integrations
					// and statistics stay quiet until the owner says Not spam.
					Epicformbuilder_Services_Spam_Folder::announce_spam( $submission, $form, $spam_reason );

					// The same answer as any other submission: the visitor
					// never learns about the spam folder.
					return new WP_REST_Response( self::stored( $result, $submission, $form ) );
				}

				/**
				 * Fires after successful submission creation.
				 *
				 * Does not fire for a submission that goes to the spam folder
				 * (since 1.2.0; `epicforms_submission_marked_spam` fires
				 * instead). It fires once, later, if the owner marks that
				 * entry Not spam, with the latest published form.
				 *
				 * @since 1.0.0
				 *
				 * @param Epicformbuilder_Models_Submission $submission The submission.
				 * @param Epicformbuilder_Models_Form       $form       The form.
				 */
				try {
					do_action( 'epicforms_submission_after_create', $submission, $form );
				} catch ( Throwable $e ) {
					// The submission is already committed and the visitor's files are
					// recorded, so an addon failing here must not present as a failed
					// submission. It would be a lie — and worse, the visitor cannot
					// retry, because the replay guard above correctly refuses a token
					// whose submission exists. One broken addon would strand every
					// visitor on that form.
					Epicformbuilder_Services_Logger::error(
						'epicforms_submission_addon_failed',
						$e->getMessage(),
						[
							'hook'       => 'epicforms_submission_after_create',
							'submission' => $token->uid,
							'form'       => $form_uid,
							'exception'  => get_class( $e ),
							'file'       => $e->getFile(),
							'line'       => $e->getLine(),
						]
					);
				}
			}

			return new WP_REST_Response( $result ? self::stored( $result, $submission, $form ) : [ 'result' => $result ] );
		} catch ( Throwable $e ) {
			return new WP_Error(
				'epicforms_rest_api_failure',
				$e->getMessage(),
				[ 'status' => 500 ]
			);
		}
	}

	/**
	 * The answer to a stored submission: the result, and the form's success
	 * messages with their `#tags` filled in (since 1.2.0). A message that
	 * can't be rendered is left out; the browser then shows it as typed.
	 *
	 * @param mixed                             $result     Repository result.
	 * @param Epicformbuilder_Models_Submission $submission The stored submission.
	 * @param Epicformbuilder_Models_Form       $form       Its form.
	 *
	 * @return array
	 */
	private static function stored( $result, $submission, $form ): array {
		try {
			$messages = Epicformbuilder_Services_Success_Messages::render( $submission, $form );
		} catch ( Throwable $e ) {
			$messages = [];
		}

		return [ 'result' => $result ] + ( [] === $messages ? [] : [ 'messages' => $messages ] );
	}

	/**
	 * Returns /epicforms/v1.0.0/form/{form}/submission endpoint JSON schema
	 *
	 * @return array
	 */
	public static function schema(): array {
		return [];
	}
}
