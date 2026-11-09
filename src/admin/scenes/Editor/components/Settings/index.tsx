import React, { useEffect } from 'react'
import { useDispatch, useSelector } from 'react-redux'

// Field Settings
import Title              from '@epicformbuilder/admin/editor/components/Title/Settings'
import Subtitle           from '@epicformbuilder/admin/editor/components/Subtitle/Settings'
import Blank              from '@epicformbuilder/admin/editor/components/Blank/Settings'
import FreeText           from '@epicformbuilder/admin/editor/components/FreeText/Settings'
import Text               from '@epicformbuilder/admin/editor/components/Text/Settings'
import Email              from '@epicformbuilder/admin/editor/components/Email/Settings'
import Phone              from '@epicformbuilder/admin/editor/components/Phone/Settings'
import Paragraph          from '@epicformbuilder/admin/editor/components/Paragraph/Settings'
import Checkbox           from '@epicformbuilder/admin/editor/components/Checkbox/Settings'
import Radio              from '@epicformbuilder/admin/editor/components/Radio/Settings'
import Select             from '@epicformbuilder/admin/editor/components/Select/Settings'
import Consent            from '@epicformbuilder/admin/editor/components/Consent/Settings'
import Submit             from '@epicformbuilder/admin/editor/components/Submit/Settings'
import Date               from '@epicformbuilder/admin/editor/components/Date/Settings'
import Time               from '@epicformbuilder/admin/editor/components/Time/Settings'
import FullName           from '@epicformbuilder/admin/editor/components/FullName/Settings'
import FirstName          from '@epicformbuilder/admin/editor/components/FirstName/Settings'
import LastName           from '@epicformbuilder/admin/editor/components/LastName/Settings'
import Address1           from '@epicformbuilder/admin/editor/components/Address1/Settings'
import Address2           from '@epicformbuilder/admin/editor/components/Address2/Settings'
import Country            from '@epicformbuilder/admin/editor/components/Country/Settings'
import State              from '@epicformbuilder/admin/editor/components/State/Settings'
import City               from '@epicformbuilder/admin/editor/components/City/Settings'
import PostCode           from '@epicformbuilder/admin/editor/components/PostCode/Settings'
import File               from '@epicformbuilder/admin/editor/components/File/Settings'

// Action Settings
import SuccessMessage     from '@epicformbuilder/admin/editor/components/SuccessMessage/Settings'
import FailureMessage     from '@epicformbuilder/admin/editor/components/FailureMessage/Settings'
import ProcessingMessage  from '@epicformbuilder/admin/editor/components/ProcessingMessage/Settings'
import Notification       from '@epicformbuilder/admin/editor/components/Notification/Settings'
import ConfirmationEmail  from '@epicformbuilder/admin/editor/components/ConfirmationEmail/Settings'
import Redirect           from '@epicformbuilder/admin/editor/components/Redirect/Settings'
import Captcha            from '@epicformbuilder/admin/editor/components/Captcha/Settings'
import Alert              from '@epicformbuilder/admin/editor/components/Alert/Settings'

import CloseSVG from '@epicformbuilder/admin/images/close.svg?react'
import useSidebar from '@epicformbuilder/admin/hooks/Sidebar'
import { getFieldSettingsSelector, getActionSettingsSelector, getFormSelector, replaceForm } from '@epicformbuilder/admin/data'
import useStep from '@epicformbuilder/admin/hooks/Step'
import PluginsLoader from '@epicformbuilder/common/services/PluginsLoader'
import { AddonComponentSettings } from '../../../../components/AddonSlots'
import MissingAddonSettings from '@epicformbuilder/admin/editor/components/MissingAddon/Settings'

// Core components only. Add-on settings come from the add-on registry.
// Consent is stored as the `Confirm` component (its name before 1.2.0): saved
// forms and submissions carry that key, so it stays the key here.
const map: Record<string, any> = {
  // Field Settings
  Title, Subtitle, Blank, FreeText,
  Text, Email, Phone, Paragraph, Checkbox, Radio, Select, Confirm: Consent, Submit,
  Date, Time,
  FullName, FirstName, LastName, Address1, Address2, Country, State, City, PostCode,
  File,

  // Action Settings
  SuccessMessage, FailureMessage, ProcessingMessage,
  Notification,
  Autoresponder: ConfirmationEmail,
  Redirect,
  Turnstile: Captcha, HCaptcha: Captcha, ReCaptchaV3: Captcha,
  Telegram: Alert, Slack: Alert, Discord: Alert,
}

const label: Record<string, string> = {
  Confirm: 'Consent',
  FullName: 'Full Name',
  PostCode: 'Post Code',
  FreeText: 'Free Text',
  File: 'File Upload',

  ProcessingMessage: 'Message',
  FailureMessage: 'Message',
  SuccessMessage: 'Message',

  Autoresponder: 'Confirmation email',

  Turnstile: 'Cloudflare Turnstile',
  HCaptcha: 'hCaptcha',
  ReCaptchaV3: 'reCAPTCHA v3',

  Telegram: 'Telegram alert',
  Slack: 'Slack alert',
  Discord: 'Discord alert',
}

const getComponent = ( name: string ) =>
  map[name] ?? PluginsLoader.getEditorPart( name )?.Settings ?? MissingAddonSettings

const getLabel = ( name: string ) =>
  label[name] ?? PluginsLoader.getEditorPart( name )?.label ?? name

export default function Settings() {

  const { step } = useStep()
  const { sidebar, close: closeSidebar } = useSidebar()

  // Find Field (or pinned component) or Action settings
  const fieldSettings  = useSelector( getFieldSettingsSelector( step, sidebar.settings.id ) )
  const actionSettings = useSelector( getActionSettingsSelector( sidebar.settings.id ) )
  const settings = ( sidebar.settings.fields && fieldSettings ) || ( sidebar.settings.actions && actionSettings ) || null
  const form = useSelector( getFormSelector )
  const dispatch = useDispatch()

  // The component can disappear while its Settings are open (an add-on's
  // removePinned or replaceForm): close the panel rather than blank the editor.
  useEffect( () => { if ( ! settings ) closeSidebar() }, [ settings ] )

  if ( ! settings ) {
    return null
  }

  const Component = getComponent( settings.component )

  return (
    <div key={ `settings-${ sidebar.settings.id }` } className="components-panel-content">
      <div className="components-panel__section components-panel__section_flex">
        <div className="flex">
          <span className="btn btn__close-panel btn__close-panel_settings" onClick={ closeSidebar }>
            <CloseSVG/>
          </span>
          <div className="components-panel__title">
            { getLabel( settings.component ) } settings
          </div>
        </div>
      </div>
      <Component { ...settings } />
      <AddonComponentSettings
        item={ settings }
        kind={ sidebar.settings.fields ? 'field' : 'action' }
        form={ form }
        replaceForm={ next => dispatch( replaceForm( next ) ) }
      />
    </div>
  )
}
