import React, { useCallback } from 'react'
import { Link, useNavigate, useResolvedPath } from 'react-router'

import ArrowLeftSVG from '../../../../../../images/arrow-left.svg?react'
import DuplicateSVG from '../../../../../../images/duplicate.svg?react'
import EditButton from '../../../FormsAndResponses/components/EditButton'
import DeleteButton from '../../../FormsAndResponses/components/DeleteButton'
import useBackLocation from '../../../../../../hooks/BackLocation';

export default function Breadcrumbs({ uid, form, handleEdit }) {
  const { from } = useBackLocation()
  const navigate = useNavigate()

  function handleRedirect(uid) {
    navigate(`/editor/${uid}/fields`)
  }

  return (
    <div className="top-panel">
      <div className="top-panel__item">
        <div className="top-panel__back-to-list">
          <Link to={from} className="top-panel__link">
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
            Submissions
          </div>
          <div className="top-panel__subtitle">
            { form.title }
          </div>
        </div>
      </div>
      <div className="top-panel__item">
        <div className="top-panel__links-block">
          {/*<a
            href="#duplicate"
            className="btn btn__block-link btn__block-link_duplicate"
            onClick={ () => {} }
          >
            <DuplicateSVG/>
          </a>*/}
          <EditButton
            className="btn btn__block-link btn__block-link_edit"
            form={ form.uid }
            handleEdit={ handleEdit }
            handleRedirect={ handleRedirect }
          />
          <DeleteButton
            className="btn btn__block-link btn__block-link_trash"
            uid={ uid }
            onSuccess={uid => navigate( from ) }
          />
        </div>
      </div>
    </div>
  )
}