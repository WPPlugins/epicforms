<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The outer layout of core's emails: the dark Epic Forms header bar, the
 * light page and, optionally, the "delivered by" footer. The Notification
 * and Confirmation emails are built on it; add-ons call it to send emails
 * that look the same.
 *
 * @since 1.3.0
 */
class Epicformbuilder_Services_Email_Layout {

	/**
	 * Wraps a message body in the layout.
	 *
	 * `$content_html` is placed as it is: nothing is escaped or sanitised
	 * here, so the caller must pass HTML it has already made safe (escape
	 * every visitor-supplied value, e.g. with `esc_html()` / `esc_url()`).
	 * The result is the `message` for a `text/html` `wp_mail()` call.
	 *
	 * @param string $content_html Safe HTML for the body of the email.
	 * @param bool   $show_footer  Whether to add the "Proudly delivered to you by Epic Solutions Limited" footer. Core shows it on emails to the site owner only; leave it off for emails to visitors.
	 *
	 * @return string The full HTML document.
	 */
	public static function render( string $content_html, bool $show_footer = false ): string { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- the included view reads $show_footer.
		// The view reads `$content` and `$show_footer` from this scope.
		$content = $content_html;

		return include __DIR__ . '/../views/html/emails/layout.php';
	}
}
