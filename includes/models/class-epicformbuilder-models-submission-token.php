<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The verified claims of a submission token.
 *
 * Produced only by Epicformbuilder_Services_Submission_Token::verify(), so
 * holding one of these is proof the claims were signed by this site.
 *
 * @since 1.0.0
 *
 * @package    Epicformbuilder
 * @subpackage Epicformbuilder/includes/models
 */
class Epicformbuilder_Models_Submission_Token {

	/**
	 * The submission UID the token names.
	 *
	 * @var string
	 */
	public string $uid;

	/**
	 * The form UID the token was issued for.
	 *
	 * @var string
	 */
	public string $form_uid;

	/**
	 * Expiry as a Unix timestamp.
	 *
	 * @var int
	 */
	public int $expires_at;

	/**
	 * Constructs the value object from already-verified claims.
	 *
	 * @param string $uid        Submission UID.
	 * @param string $form_uid   Form UID.
	 * @param int    $expires_at Expiry timestamp.
	 */
	public function __construct( string $uid, string $form_uid, int $expires_at ) {
		$this->uid        = $uid;
		$this->form_uid   = $form_uid;
		$this->expires_at = $expires_at;
	}

	/**
	 * Expiry formatted for a DATETIME column.
	 *
	 * @return string
	 */
	public function expires_utc(): string {
		return gmdate( 'Y-m-d H:i:s', $this->expires_at );
	}
}
