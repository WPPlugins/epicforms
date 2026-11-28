import React from 'react'
import { useDispatch, useSelector } from 'react-redux'

import './index.css'

import {
  RESPONSE_PUBLISH_SUCCESS,
  publish,
  save,
  saveStatus,
  getFormSelector,
  getSaveAndPublishStatusSelector,
} from '@epicformbuilder/admin/data'
import useConfigurationWatch from '@epicformbuilder/admin/hooks/ConfigurationWatch'
import usePopup from '@epicformbuilder/admin/hooks/Popup'

function shouldShowEmbedPopup() {
  return localStorage.getItem( 'epicforms_hide_embed_popup' ) !== '1'
}

/* One button for the form's next step: Save an edit (autosave does it too,
   a few seconds after the last one), then Publish the saved draft. Text
   beside it appears only when a request failed. */
export default function Publish( { uid } ) {
  const dispatch = useDispatch()
  const { openPopup } = usePopup()
  const {
    hasNonUniqueDataTags,
    hasWrongNotificationEmails,
    addonErrors,
  } = useConfigurationWatch()

  const form = useSelector( getFormSelector )
  const status = useSelector( getSaveAndPublishStatusSelector )

  const blocked =
      hasNonUniqueDataTags ||
      hasWrongNotificationEmails ||
      0 < addonErrors.length

  const { button, action, error } = saveStatus( status, blocked )

  async function publishDraft() {
    const published = await dispatch( publish( uid ) )
    if ( RESPONSE_PUBLISH_SUCCESS === published?.type && shouldShowEmbedPopup() ) {
      openPopup({ type: 'embed-form', uid, published: true })
    }
  }

  function handleClick() {
    if ( 'save' === action ) {
      dispatch( save( uid, form ) )
    } else if ( 'publish' === action ) {
      publishDraft()
    }
  }

  return (
    <div className="editor-save">
      { error && <span className="editor-save__error" role="alert">{ error }</span> }
      <button
        type="button"
        className={ 'btn btn__publish-form tour-publish-button' + ( action ? '' : ' disabled' ) }
        onClick={ handleClick }
        disabled={ ! action }
      >
        { button }
      </button>
    </div>
  )
}
