import React from 'react'

import CreateForm from './components/CreateForm'
import EditForm from './components/EditForm'
import CopyForm from './components/CopyForm'
import Progress from './components/Progress'
import Delete from './components/Delete'
import Info from './components/Info'
import EmbedForm from './components/EmbedForm'
import Confirm from './components/Confirm'

import usePopup from '../../hooks/Popup'

function Overlay() {
  const { closePopup } = usePopup()

  return (
    <div
      className="overlay"
      onClick={ closePopup }
    ></div>
  )
}

export default function Popup() {
  const { popup: { type } } = usePopup()

  return (
    <>
      { 'create-form' === type && <CreateForm /> }

      { 'edit-form' === type && <EditForm /> }

      { 'copy-form' === type && <CopyForm /> }

      { 'export-progress' === type && <Progress /> }

      { 'delete-form' === type &&
          <Delete<'delete-form'>
              title='Delete Form'
              description='Are you sure you want to delete the form permanently?'
          /> }

      { 'delete-submission' === type &&
          <Delete<'delete-submission'>
              title='Delete Submission'
              description='Are you sure you want to delete the submission permanently?'
          /> }

      { 'info' === type && <Info /> }

      { 'embed-form' === type && <EmbedForm /> }

      { 'confirm' === type && <Confirm /> }

      { 'none' !== type && 'panel' !== type && <Overlay/> }
    </>
  )
}
