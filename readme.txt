=== Epic Forms – Contact Form & Form Builder for Elementor and Gutenberg ===
Contributors: epicforms
Tags: contact form, elementor form, form builder, elementor contact form, forms
Requires at least: 6.8
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.1.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Contact form and form builder for Elementor and Gutenberg: drag and drop editor, submissions inbox, email notifications and CSV export.

== Description ==

Epic Forms lets you build forms with a visual drag-and-drop editor, then add them to any page with the Elementor widget, the Gutenberg block or a shortcode. No coding required.

**Features**

* Drag-and-drop form builder with a live preview
* Text, email, phone, paragraph, checkbox, radio, select, date, time, confirmation, name and address fields
* Success, failure and processing messages
* Email notifications to site owners
* Submissions inbox with read/unread status
* CSV export of submissions
* Per-form statistics
* Gutenberg block and Elementor widget
* Personal-data export and erasure through the WordPress privacy tools
* Responsive and mobile-friendly

Every feature included in this plugin is fully available; nothing is locked or time-limited.

== Epic Forms Pro ==

Epic Forms Pro is a separate, paid plugin. It is available from [epicformbuilder.com](https://epicformbuilder.com/pro) and is not required to use Epic Forms. It adds:

* Multi-step forms: split a long form into steps, with Back and Next buttons and a progress indicator
* Conditional logic: show or hide fields, and run or skip actions such as notification emails and redirects, based on a visitor's answers. A step is skipped when all of its fields are hidden
* Payment forms with Stripe, PayPal and Authorize.Net, including pricing and total fields
* File uploads to Amazon S3, Cloudflare R2 and Google Cloud Storage
* Signatures, reCAPTCHA v3, autoresponder emails and redirects after submission
* Mailchimp, Google Sheets and Zapier integrations

== External services ==

This plugin does not connect to any external service. Epic Forms Pro documents the services it uses in its own readme.

== Source Code and Build Tools ==

This plugin ships its complete, human-readable source code together with the build configuration, so the compiled bundles can be reproduced from the package itself. The JavaScript bundles in `dist/` are built from the TypeScript/React source in the `src/` directory using the included Vite configuration.

To rebuild the bundles from source:

1. Install Node.js 20+ and run `npm install` in the plugin directory.
2. Run `npm run build:all:production`. The output is written to `dist/`.

PHP dependencies in `vendor/` are managed with Composer (`composer install --no-dev`) from the included `composer.json`.

== Installation ==

1. Upload the `epicforms` folder to `/wp-content/plugins/`
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Go to Epic Forms in the admin menu to create your first form

== Frequently Asked Questions ==

= Do I need coding skills to use Epic Forms? =

No. Epic Forms provides a visual drag-and-drop builder that requires no coding.

= Does Epic Forms work with Gutenberg? =

Yes. Epic Forms includes a native Gutenberg block for embedding forms.

= Can I build multi-step forms or use conditional logic? =

Yes, with Epic Forms Pro, a separate paid plugin. The free plugin builds single-page forms that show every field.

= Does Epic Forms work with Elementor? =

Yes. Epic Forms includes a dedicated Elementor widget.

= Why do some cells in an exported CSV file start with an apostrophe? =

Form submissions can contain any text, including text that a spreadsheet reads as a formula rather than as data. A value that begins with `=`, `+`, `-`, or `@` (or a tab or carriage return) would be evaluated by Excel, Google Sheets, or LibreOffice when the export is opened, which lets a visitor turn a submitted answer into a command that runs on the computer of whoever opens the file. This is known as CSV (or formula) injection.

To prevent that, Epic Forms prefixes such values with a single quote when writing the CSV file, which marks the cell as plain text. Spreadsheet applications consume that quote on import, so the cell still shows exactly what was submitted. Values that are purely numeric (for example `-5`) carry no formula and are exported unchanged, so they stay usable in calculations.

= Does Epic Forms add a credit link to my forms? =

Only if you turn it on. Settings &rarr; "Show 'Made with Epic Forms' badge on forms" is off by default.

= Does uninstalling Epic Forms delete my data? =

Only if you ask it to. By default your forms, submissions, statistics and
uploaded files are kept when the plugin is deleted, so reinstalling brings them
back. Tick "Delete all Epic Forms data when the plugin is deleted" under Epic
Forms &rarr; Settings and deleting the plugin removes its database tables,
options and the uploads/epicforms directory permanently. Deactivating the plugin
never removes anything.

== Screenshots ==

1. Form builder drag-and-drop editor
2. Field types: name, email, phone, date, time, select, address, paragraph, checkbox, radio and confirmation
3. Responsive forms on phones, tablets and desktops
4. Email notification for every new submission
5. Form submissions dashboard
6. CSV export of submissions for any date range
7. Form statistics and analytics
8. Gutenberg block and Elementor widget

== Changelog ==

= 1.1.1 =
* Fixed: typing works after clicking past the end of a focused masked field
* Fixed: no PHP warnings when a Notification has no valid To address
* Improved: show a loader instead of a blank page while Epic Forms loads

= 1.1.0 =
* Added: new ways for add-ons to extend forms: multi-step layouts, conditional fields and larger settings windows
* Improved: show a plus icon on the Create Form button
* Improved: give form buttons the Submit button's hover and pressed shades
* Fixed: keep edits made while a save or publish is in progress
* Fixed: keep the Publish button disabled until the form changes
* Fixed: open a form saved by a newer version instead of failing
* Fixed: stop clipping dropdowns in the last settings section


= 1.0.1 =
* Added: let add-ons dock a panel beside the form editor
* Fixed: save the form description as you type it
* Fixed: keep the form block and widget working when one form can't be read
* Fixed: say an add-on failed to load instead of calling its fields missing
* Fixed: show add-on fields reliably in Safari on pages with several forms
* Fixed: link the Google Sheets teaser to its own page

= 1.0.0 =
* Initial public release.
* Drag-and-drop form builder with a live preview.
* Text, email, phone, paragraph, checkbox, radio, select, date, time, confirmation, name and address fields.
* Success, failure and processing messages.
* Email notifications to site owners.
* Submissions inbox with read/unread status.
* CSV export of submissions.
* Per-form statistics.
* Gutenberg block and Elementor widget.
* Personal-data export and erasure through the WordPress privacy tools.

== Upgrade Notice ==

= 1.0.0 =
First public release of Epic Forms.
