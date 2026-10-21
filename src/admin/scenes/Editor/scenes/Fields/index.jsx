import React, { useState } from 'react'
import { useDispatch, useSelector } from 'react-redux'

import {
  updateAllComponentsProperty,
} from '@epicformbuilder/admin/data'

import Form from './components/Form'

function hasAnyShowLabelOn(store) {
  return Boolean(store.Editor.data.form.steps
    .find(step => {
      return Boolean(
        step.fields
          .filter(field => field.hasOwnProperty('showLabel') && -1 === ['Title', 'Subtitle', 'Submit'].indexOf(field.component))
          .find(field => field.showLabel))
    })
  )
}

function hasAnyShowHintOn(store) {
  return Boolean(store.Editor.data.form.steps
    .find(step => {
      return Boolean(
        step.fields
          .filter(field => field.hasOwnProperty('showHint') && -1 === ['Submit'].indexOf(field.component))
          .find(field => field.showHint))
    })
  )
}

export default function Fields() {
  const [cols, setCols] = useState(12)
  const dispatch = useDispatch()
  const showLabelOn = useSelector(hasAnyShowLabelOn)
  const showHintOn = useSelector(hasAnyShowHintOn)

  /* COMPONENT ACTIONS */
  function handleShowLabel(status) {
    dispatch(updateAllComponentsProperty('showLabel', status))
  }

  function handleShowHint(status) {
    dispatch(updateAllComponentsProperty('showHint', status))
  }
  /* END COMPONENT ACTIONS */

  return (
    <>
      <div className="top-panel-editor">
        <div className="top-panel-editor__item top-panel-editor__item_flex">
          <div className="switch__container">
            <label className="switch" htmlFor="checkbox-title">
              <input
                id="checkbox-title"
                type="checkbox"
                checked={ showLabelOn }
                onChange={ e => handleShowLabel(e.target.checked) }
              />
              <div className="slider round"/>
            </label>
            <span className="switch__text">Show Label</span>
          </div>
          <div className="switch__container">
            <label className="switch" htmlFor="checkbox-description">
              <input
                id="checkbox-description"
                type="checkbox"
                checked={ showHintOn }
                onChange={ e => handleShowHint(e.target.checked) }
              />
              <div className="slider round"/>
            </label>
            <span className="switch__text">Show Hint</span>
          </div>
        </div>
        {/*<div className="top-panel-editor__item">
          <div className="block-view__container">
            <div className={ `block-view__item` + ( 24 === cols ? ` choose` : '' ) }>
              <div
                className="block-view__view-one"
                onClick={ e => setCols(24) }
              />
            </div>
            <div className={ `block-view__item` + ( 2 === cols ? ` choose` : '' ) }>
              <div
                className="block-view__column"
                onClick={ e => setCols(2) }
              />
            </div>
          </div>
        </div>*/}
        <div className="top-panel-editor__item">
          <div className="top-panel__links-block">
            {/*<a href="#" className="btn btn__block-link btn__block-link_duplicate">
              <DuplicateSVG/>
            </a>
            <a href="#" className="btn btn__block-link btn__block-link_edit">
              <EditSVG/>
            </a>
            <a href="#" className="btn btn__block-link btn__block-link_trash">
              <TrashSVG/>
            </a>*/}
          </div>
        </div>
      </div>
      <div className="editor-wrapper">
        <Form
          cols={ cols }
          /*handleLayoutChange={ handleLayoutSave }*/
          /*handleComponentHeightChange={ handleComponentHeightChange }*/
        />
      </div>
    </>
  )
}