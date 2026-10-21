import React from 'react'
import useConfigurationWatch
  from '@epicformbuilder/admin/hooks/ConfigurationWatch/index.js';

export default function Alert () {
  const {
    hasNonUniqueDataTags,
    hasWrongNotificationEmails,
    addonErrors,
  } = useConfigurationWatch()

  let alert = ''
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
  }

  const className = `exported__alert exported__alert_warning`

  return alert && (
    <div className={ className }>
      { alert }
    </div>
  )
}
