<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * Email layout.
 *
 * @package Epicformbuilder/Views
 */

/**
 * Whether to show the footer.
 *
 * @var bool $show_footer Footer.
 */
$footer = ( $show_footer ?? true ) ? '<table width="640" cellspacing="0" cellpadding="0" border="0" style="max-width: 640px; width: 640px;">
    <tr>
      <td color="#72747c" align="center" style="color: #72747c; text-align: center; font-size: 12px;">Proudly delivered to you by Epic Solutions Limited</td>
    </tr>
</table>' : '';

/**
 * Content variable.
 *
 * @var string $content
 */
return '<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01 Transitional//EN" "http://www.w3.org/TR/html4/loose.dtd">
<html lang="en">
<head>
  <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">

  <title>Epic Forms & Payments Submission Notification</title>

  <style type="text/css">

    * {
      margin: 0;
      padding: 0;
    }

    body {
      width:100% !important;
      -webkit-text-size-adjust:100%;
      -ms-text-size-adjust:100%;
      margin:0;
      padding:0;
    }

    a:active,
    a:visited,
    a[href^="tel"],
    a[href^="sms"] {
      text-decoration: none;
      color: rgba(34,117,215,.9) !important;
      pointer-events: auto;
      cursor: pointer;
    }

    img {
      border:0 none;
      height:auto;
      line-height:100%;
      outline:none;
      text-decoration:none;
    }

    a img {
      border:0 none;
    }

    .imageFix {
      display:block;
    }

    table, td {
      border-collapse:collapse;
      font-size: 14px;
    }

    #bodyTable {
      height:100% !important;
      margin:0;
      padding:0;
      width:100% !important;
    }

    p {
      color: #8a8c94;
      font-family:' . "'Helvetica Neue'" . ',Helvetica,Arial,sans-serif;
      font-size: 14px;
    }

    /* tablet-larger phone CSS styles go here */
    @media only screen and (max-device-width: 640px) {
      p {
          font-size: 18px;
      }

      td {
          font-size: 18px;
      }
    }

    /* smaller-mobile-specific CSS styles go here */
    @media only screen and (max-device-width: 479px) {
      p {
          font-size: 18px;
      }

      td {
          font-size: 18px;
      }
    }
  </style>
</head>
<body style="margin: 0; padding: 0; background-color: #f3f4f8;">

<table width="100%" border="0" cellspacing="0" cellpadding="0" style="background-color: #393d56; ">
  <tr>
    <td style="text-align: center;" height="60px" width="60px">
      <img src="' . esc_url( EPICFORMS_URL . 'assets/epicformbuilder-icon-60.png' ) . '" width="60px" height="60px" style="margin: 0; padding: 0; border: none; display: block;" border="0" alt="">
    </td>
    <td style="padding-left: 10px; color: white; font-size: 18px; font-family: ' . "'Helvetica Neue'" . ',Helvetica,Arial,sans-serif;">Epic Forms</td>
  </tr>
</table>

<table width="100%" border="0" cellspacing="0" cellpadding="0">
  <tr>
    <td align="center" style="text-align: center;">
      <div style="background-color:#f3f4f8; max-width: 640px; margin: auto;">
          <!--[if mso]>
          <table role="presentation" width="640" cellspacing="0" cellpadding="0" border="0">
            <tr>
              <td>
          <![endif]-->

          <table width="640" cellspacing="0" cellpadding="0" border="0" align="center" style="max-width: 640px; width: 100%;" bgcolor="#f3f4f8">
            <tr>
              <td valign="top" style="padding: 10px;">
                <table width="640" cellspacing="0" cellpadding="0" border="0" align="center" style="max-width: 640px; width: 100%;">
                  <tr>
                    <td valign="top" style="padding: 10px; text-align: left; font-family: ' . "'Helvetica Neue'" . ',Helvetica,Arial,sans-serif;">
                      ' . $content . '
                    </td>
                  </tr>
                </table>
              </td>
            </tr>
          </table>

          ' . $footer . '

          <!--[if mso]>
              </td>
            </tr>
          </table>
          <![endif]-->
      </div>
    </td>
  </tr>
</table>

<br/>

</body>
</html>';
