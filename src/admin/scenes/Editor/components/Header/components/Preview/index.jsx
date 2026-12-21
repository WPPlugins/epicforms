import React from 'react'
import { useSelector } from 'react-redux'

import {
  getFormSelector,
  getSaveAndPublishStatusSelector,
} from '@epicformbuilder/admin/data'
import useConfigurationWatch from '@epicformbuilder/admin/hooks/ConfigurationWatch'

export default function Preview( { uid } ) {
  const {
    hasNonUniqueDataTags,
    hasWrongNotificationEmails,
    addonErrors,
  } = useConfigurationWatch()

  const form = useSelector( getFormSelector )
  const saveAndPublishStatus = useSelector( getSaveAndPublishStatusSelector )

  const previewBlockedByMisconfiguration =
      hasNonUniqueDataTags ||
      hasWrongNotificationEmails ||
      0 < addonErrors.length

  const neverPublished = ! form.published

  // Since 1.7.0 a site can switch Preview off (filter `epicforms_preview_url` returning '').
  const base = window.__EPICFORMBUILDER__?.__USER__?.preview_url

  if ( 'string' !== typeof base || '' === base ) {
    return null
  }

  function handlePreview( e ) {
    // Redirect to preview page.
    window.open( `${ base }&id=${ encodeURIComponent( uid ) }`, '_blank', 'noopener' )
  }

  return (
    <button
      type="button"
      className="btn btn__preview-form"
      disabled={ neverPublished || previewBlockedByMisconfiguration }
      onClick={ handlePreview }
      title={ neverPublished ? 'Publish the form first to preview it' : '' }
    >
      Preview
    </button>
  )
}
