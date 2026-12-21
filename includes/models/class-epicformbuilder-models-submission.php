<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * EpicFormBuilder Model.
 *
 * @package epicformbuilder/models
 */

require_once __DIR__ . '/../class-epicformbuilder-model.php';

/**
 * EpicFormBuilder Model.
 *
 * Form submission model.
 *
 * @property string                           uid
 * @property string                           form_uid
 * @property int                              revision
 * @property Epicformbuilder_Models_Form_Json json
 * @property bool                             is_deleted
 * @property ?DateTimeInterface               viewed_utc
 * @property DateTimeInterface                created_utc
 * @property ?int                             serial_monthly_form_total
 * @property ?int                             serial_monthly_total
 * @property ?int                             user_id
 * @property ?string                          email
 * @property ?DateTimeInterface               over_limit_utc
 * @property ?DateTimeInterface               anonymized_utc
 */
class Epicformbuilder_Models_Submission implements Epicformbuilder_Model {

	/**
	 * Statistics record ID.
	 *
	 * @var string
	 */
	public string $uid;

	/**
	 * Form ID.
	 *
	 * @var string
	 */
	public string $form_uid;

	/**
	 * Form revision number.
	 *
	 * @var int
	 */
	public int $revision = 1;

	/**
	 * Submission data.
	 *
	 * @var array
	 */
	public array $json = [];

	/**
	 * Whether the submission has been deleted flag.
	 *
	 * @var bool
	 */
	public bool $is_deleted;

	/**
	 * Date when the submission was viewed.
	 *
	 * @var DateTimeInterface|null
	 */
	public ?DateTimeInterface $viewed_utc;

	/**
	 * Date when the submission was created.
	 *
	 * @var DateTimeInterface
	 */
	public DateTimeInterface $created_utc;

	/**
	 * Serial number of the submission for the form for the month.
	 *
	 * @var int|null
	 */
	public ?int $serial_monthly_form_total;

	/**
	 * Serial number of the submission for the month.
	 *
	 * @var int|null
	 */
	public ?int $serial_monthly_total;

	/**
	 * When the submission was put in the spam folder, or null for an inbox entry.
	 *
	 * @since 1.2.0
	 *
	 * @var DateTimeInterface|null
	 */
	public ?DateTimeInterface $spam_utc = null;

	/**
	 * Why it is in the spam folder (`honeypot`, `too_fast`, `manual`, or an
	 * add-on's own reason), or null for an inbox entry.
	 *
	 * @since 1.2.0
	 *
	 * @var string|null
	 */
	public ?string $spam_reason = null;

	/**
	 * For an inbox entry whose captcha couldn't be checked (the provider
	 * couldn't be reached, or reported a key problem), that provider's slug
	 * (`recaptcha`, `turnstile`, `hcaptcha`), with `_quota` when Google's free
	 * quota was used up or `_settings` when the visitor's page was opened
	 * before the keys changed; otherwise null. Stored in the
	 * `spam_reason` column as `unchecked_<provider>` while `spam_utc` is
	 * null, so it needs no column of its own.
	 *
	 * @since 1.2.0
	 *
	 * @var string|null
	 */
	public ?string $captcha_unchecked = null;

	/**
	 * When removing this spam entry last failed because uploaded files could
	 * not be deleted, or null.
	 *
	 * @since 1.2.0
	 *
	 * @var DateTimeInterface|null
	 */
	public ?DateTimeInterface $spam_files_kept_utc = null;

	/**
	 * The signed-in user who sent the entry, or null for a guest. Entry limits
	 * count a person by this before they fall back to the email.
	 *
	 * @since 1.3.0
	 *
	 * @var int|null
	 */
	public ?int $user_id = null;

	/**
	 * The sender's normalized email address (lower case, trimmed), or null when
	 * the form has no email to identify them by.
	 *
	 * @since 1.3.0
	 *
	 * @var string|null
	 */
	public ?string $email = null;

	/**
	 * When the entry was stored beyond a limit (an entry that raced for the
	 * last spot, or an add-on's over-limit mark), or null.
	 *
	 * @since 1.3.0
	 *
	 * @var DateTimeInterface|null
	 */
	public ?DateTimeInterface $over_limit_utc = null;

	/**
	 * When a privacy erasure replaced this entry's answers, or null. Read from
	 * the `anonymized_utc` column; stays null on a site that hasn't run the
	 * migration adding it.
	 *
	 * @since 1.4.0
	 *
	 * @var DateTimeInterface|null
	 */
	public ?DateTimeInterface $anonymized_utc = null;

	/**
	 * Whether a privacy erasure anonymized this entry.
	 *
	 * @since 1.4.0
	 *
	 * @return bool
	 */
	public function is_anonymized(): bool {
		return null !== $this->anonymized_utc;
	}

	/**
	 * Whether the submission is in the spam folder.
	 *
	 * @since 1.2.0
	 *
	 * @return bool
	 */
	public function is_spam(): bool {
		return null !== $this->spam_utc;
	}
}
