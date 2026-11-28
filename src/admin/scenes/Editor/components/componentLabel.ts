import PluginsLoader from '@epicformbuilder/common/services/PluginsLoader'

/* Display names that differ from the component's key. Consent is stored as
   `Confirm` (its name before 1.2.0). */
const names: Record<string, string> = {
  Confirm: 'Consent',
  FullName: 'Full Name',
  FirstName: 'First Name',
  LastName: 'Last Name',
  Address1: 'Address 1',
  Address2: 'Address 2',
  State: 'State/Region',
  PostCode: 'Post Code',
  FreeText: 'Free Text',
  File: 'File Upload',

  ProcessingMessage: 'Message',
  FailureMessage: 'Message',
  SuccessMessage: 'Message',

  Autoresponder: 'Confirmation email',

  SpamCheck: 'Spam check',

  Telegram: 'Telegram alert',
  Slack: 'Slack alert',
  Discord: 'Discord alert',
}

/** A component's name as the editor shows it: core's, else the add-on's label, else its key. */
export const componentLabel = ( name: string ): string =>
  names[ name ] ?? PluginsLoader.getEditorPart( name )?.label ?? name
