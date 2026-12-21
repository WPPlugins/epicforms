import React, { useState, useContext } from 'react'
import { PopupContext } from '../../../../contexts/Popup'
import PluginsLoader from '@epicformbuilder/common/services/PluginsLoader'
import { TitleRow, Tabs } from '../../../../components/Kit'
import { CORE_TEMPLATES, templateTiles } from './tiles'
import './templates.scss'

const ALL = 'All'

/**
 * The Templates page: the kit's title row, the templates' tags as tabs, and
 * a tile per template that starts a new form from it.
 */
export default function Templates () {
  const [ selectedTag, setSelectedTag ] = useState( ALL )
  const { openPopup } = useContext( PopupContext )
  const templates = templateTiles( CORE_TEMPLATES, PluginsLoader.formTemplates() )
  const tags = Array.from( new Set( templates.flatMap( t => t.tags ) ) )

  const shown = ALL === selectedTag
    ? templates
    : templates.filter( t => t.tags.includes( selectedTag ) )

  return (
    <div className="epicforms-kit admin-page ef-templates">
      <TitleRow title="Templates" />

      <Tabs
        tabs={ [ ALL, ...tags ].map( tag => ( { id: tag, label: tag } ) ) }
        active={ selectedTag }
        onChange={ setSelectedTag }
      />

      <div className="ef-templates__grid">
        { shown.map( t => (
          <button
            key={ t.id }
            type="button"
            className="ef-template"
            onClick={ () => openPopup( { type: 'create-form', alias: t.id, title: t.title } ) }
          >
            <span className="ef-template__icon" aria-hidden="true">{ t.icon || '📄' }</span>
            <span className="ef-template__title">{ t.title }</span>
            <span className="ef-template__description">{ t.description }</span>
            <span className="ef-template__tags">
              { t.tags.map( tag => <span key={ tag } className="ef-template__tag">{ tag }</span> ) }
            </span>
          </button>
        ) ) }
      </div>
    </div>
  )
}
