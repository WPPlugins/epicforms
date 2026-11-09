import React from 'react'
import {Link, useNavigate} from 'react-router'

import ArrowLeftSVG from '../../../../../../images/arrow-left.svg?react'
import PrintSVG from '../../../../../../images/printer.svg?react'
import TrashSVG from '../../../../../../images/trash.svg?react'

import usePopup from '../../../../../../hooks/Popup'
import useBackLocation from '@epicformbuilder/admin/hooks/BackLocation'
import { confirmDeleteSpam } from '../../../components/SubmissionsFolder/spam'

type BreadcrumbsProps = {
  uid: string
  name: string
  spam?: { reason: string } | null
}

export default function Breadcrumbs ( { uid, name, spam = null }: BreadcrumbsProps ) {
  const { from } = useBackLocation()
  const navigate = useNavigate()
  const { openPopup } = usePopup()

  const handleDelete = ( e: React.MouseEvent<HTMLAnchorElement> ) => {
    e.preventDefault()
    if ( spam ) {
      // A spam entry is deleted for good, with its uploaded files.
      confirmDeleteSpam( openPopup, uid, () => navigate( from ) )
      return
    }
    openPopup({
      type: 'delete-submission',
      uid,
      onSuccess: uid => navigate( from )
    })
  }

  const handlePrint = ( e: React.MouseEvent<HTMLAnchorElement> ) => {
    e.preventDefault()
    window.print()
  }

  return (
    <>
      <div className="top-panel">
        <div className="top-panel__item">
          <div className="top-panel__back-to-list">
            <Link to={ from } className="top-panel__link">
              <span className="btn top-panel__top-panel-back">
                <ArrowLeftSVG/>
              </span>
              Back
            </Link>
          </div>
        </div>
        <div className="top-panel__item">
          <div className="top-panel__title-block">
            <div className="top-panel__title">
              Submission
            </div>
            <div className="top-panel__subtitle">
              { name }
            </div>
          </div>
        </div>
        <div className="top-panel__item">
          <div className="top-panel__links-block">
            <a
              href="#print"
              className="btn btn__block-link btn__block-link_duplicate"
              onClick={ handlePrint }
            >
              <PrintSVG/>
            </a>
            <a
              href="#trash"
              className="btn btn__block-link btn__block-link_trash"
              onClick={ handleDelete }
            >
              <TrashSVG/>
            </a>
          </div>
        </div>
      </div>
    </>
  )
}
