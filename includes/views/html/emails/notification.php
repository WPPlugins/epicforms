<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * Email template for form submission notification.
 *
 * @var string $content
 * @var string $timezone
 * @var string $applicationId
 * @var string $instanceId
 * @var string $deepLink
 * @var string $title
 * @var string $date
 * @package Epicformbuilder/Views
 */

$header = ( function ( string $title, string $date ) {
	$content = '<tr>
  <td style="background-color: #ffffff; color: #363844; font-size: 24px; font-family: ' . "'Helvetica Neue'" . ',Helvetica,Arial,sans-serif; font-weight: bold; padding-top: 26px; padding-left: 30px;">
    ' . $title . '
  </td>
</tr>
<tr>
  <td style="background-color: #ffffff; color: #8a8c94; font-size: 14px; font-family: ' . "'Helvetica Neue'" . ',Helvetica,Arial,sans-serif; padding: 6px 30px 26px 30px;">
    Submission from ' . $date . '
  </td>
</tr>';
	return include __DIR__ . '/corners.php';
} )( $title, $date );

$body = ( function ( string $content, string $submission_link ) {
	$content = '<tr>
  <td style="background-color: #ffffff; line-height: 20px; padding: 26px 30px; font-family: ' . "'Helvetica Neue'" . ',Helvetica,Arial,sans-serif;">
    ' . $content . '
  </td>
</tr>
<tr>
  <td style="background-color: #ffffff; line-height: 20px; padding: 6px 30px 26px 30px; font-family: ' . "'Helvetica Neue'" . ',Helvetica,Arial,sans-serif;">
    <p>
      <a href="' . $submission_link . '">' . $submission_link . '</a>
    </p>
  </td>
</tr>
<tr>
  <td colspan="2" align="left" valign="top" height="1" style="background-color: #ebedf2; border-collapse: collapse; mso-table-lspace: 0pt; mso-table-rspace: 0pt; mso-line-height-rule: exactly; line-height: 1px;"><!--[if gte mso 15]>&nbsp;<![endif]--></td>
</tr>';
	return include __DIR__ . '/corners.php';
} )( $content, $submission_link );

return '<table width="640" cellspacing="0" cellpadding="0" border="0" style="max-width: 640px; width: 100%;">
  ' . $header . '
</table>

<br/>

<table width="640" cellspacing="0" cellpadding="0" border="0" style="max-width: 640px; width: 100%;">
  ' . $body . '
</table>

<br/>';
