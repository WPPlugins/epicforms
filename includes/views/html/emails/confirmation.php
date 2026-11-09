<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * Email template for the confirmation email sent to the person who filled
 * in the form: the action's message in one white rounded box.
 *
 * @var string $content
 * @package Epicformbuilder/Views
 */

$body = ( function ( string $content ) {
	$content = '<tr>
  <td style="background-color: #ffffff; line-height: 20px; padding: 26px 30px; font-family: ' . "'Helvetica Neue'" . ',Helvetica,Arial,sans-serif;">
    ' . $content . '
  </td>
</tr>';

	return include __DIR__ . '/corners.php';
} )( $content );

return '<table width="640" cellspacing="0" cellpadding="0" border="0" style="max-width: 640px; width: 100%;">
  ' . $body . '
</table>

<br/>';
