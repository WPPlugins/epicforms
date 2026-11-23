import React from 'react'
import useConfigurationWatch
  from '@epicformbuilder/admin/hooks/ConfigurationWatch/index.js';

export default function Alert () {
  const {
    hasNonUniqueDataTags,
    hasWrongNotificationEmails,
    addonErrors,
    addonWarnings,
  } = useConfigurationWatch()

  let alert = ''
  let advice = false
  switch (true) {
    case hasNonUniqueDataTags:
      alert = `Your Form has non-unique data tags or reserved ones used elsewhere, please fix this before you are able to Publish the Form.`
      break;
    case hasWrongNotificationEmails:
      alert = `Your Form Notification settings have wrong email addresses used. Please, fix them before you are able to Publish the Form.`
      break;
    case 0 < addonErrors.length:
      alert = addonErrors[0]
      break;
    case 0 < addonWarnings.length:
      // Advice only: errors above come first and are the only thing that blocks Publish.
      alert = addonWarnings[0] + ( 1 < addonWarnings.length ? ` (+${ addonWarnings.length - 1 } more)` : '' )
      advice = true
      break;
  }

  const className = `exported__alert ${ advice ? 'exported__alert_info' : 'exported__alert_warning' }`

  return alert && (
    <div className={ className }>
      { alert }
    </div>
  )
}
