import React from 'react'
import { useDispatch, useSelector } from 'react-redux'

import {
  SAVE,
  SAVING,
  FAILED_SAVING,
  PUBLISH,
  PUBLISHED,
  PUBLISHING,
  FAILED_PUBLISHING,
  RESPONSE_PUBLISH_SUCCESS,
  publish,
  save,
  getFormSelector,
  getSaveAndPublishStatusSelector,
} from '@epicformbuilder/admin/data'
import useConfigurationWatch from '@epicformbuilder/admin/hooks/ConfigurationWatch'
import usePopup from '@epicformbuilder/admin/hooks/Popup'
function shouldShowEmbedPopup() {
  return localStorage.getItem( 'epicforms_hide_embed_popup' ) !== '1'
}

export default function Publish( { uid } ) {
  const dispatch = useDispatch()
  const { openPopup } = usePopup()
  const {
    hasNonUniqueDataTags,
    hasWrongNotificationEmails,
    addonErrors,
  } = useConfigurationWatch()

  const form = useSelector( getFormSelector )
  const saveAndPublishStatus = useSelector( getSaveAndPublishStatusSelector )

  const publishBlockedByMisconfiguration =
      hasNonUniqueDataTags ||
      hasWrongNotificationEmails ||
      0 < addonErrors.length

  function handleSave( e ) {
    dispatch( save( uid, form ) )
  }

  function handlePublish( e ) {
    if ( ! publishBlockedByMisconfiguration ) {
      dispatch( publish( uid ) ).then( action => {
        if ( RESPONSE_PUBLISH_SUCCESS === action?.type && shouldShowEmbedPopup() ) {
          openPopup({ type: 'embed-form', uid, published: true })
        }
      })
    }
  }

  switch ( saveAndPublishStatus ) {
    case SAVE:
      return <button type="button" className="btn btn__publish-form tour-publish-button" onClick={ handleSave }>Save</button>
    case SAVING:
      return <button type="button" className="btn btn__publish-form tour-publish-button">Saving...</button>
    case FAILED_SAVING:
      return <button type="button" className="btn btn__publish-form tour-publish-button failed" onClick={ handleSave } title="Click to try again">Saving has Failed</button>
    case PUBLISH:
      const publishClassName = `btn btn__publish-form tour-publish-button` + ( publishBlockedByMisconfiguration ? ` disabled` : `` )
      return <button type="button" className={ publishClassName } onClick={ handlePublish } disabled={ publishBlockedByMisconfiguration }>Publish</button>
    case PUBLISHING:
      return <button type="button" className="btn btn__publish-form tour-publish-button">Publishing...</button>
    case FAILED_PUBLISHING:
      return <button type="button" className="btn btn__publish-form tour-publish-button failed" onClick={ handlePublish } title="Click to try again">Publishing has Failed</button>
    case PUBLISHED:
    default:
      return <button type="button" className="btn btn__publish-form tour-publish-button disabled" disabled={ true }>Published</button>
  }
}
