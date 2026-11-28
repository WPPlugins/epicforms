import React from 'react'
import { Link, NavLink } from 'react-router'

import ArrowLeftSVG from '@epicformbuilder/admin/images/arrow-left.svg?react'
import GeneralSVG from '@epicformbuilder/admin/images/cog.svg?react'
import FieldsSVG from '@epicformbuilder/admin/images/fields.svg?react'
import ActionsSVG from '@epicformbuilder/admin/images/actions.svg?react'

import Preview from './components/Preview'
import Publish from './components/Publish'
import useSidebar from '../../../../hooks/Sidebar'
import Alert from '@epicformbuilder/admin/editor/components/Header/components/Alert'

/* onLaunchers receives the top bar's element for panel launchers (the AI Assistant, add-on panels) */
export default function Header ({ uid, onLaunchers }) {

  const { close: closeSidebar } = useSidebar();

  return (
      <>
        <header className="header header_editor">
          <div className="header__item">
            <Link to="/" className="header__logo" aria-label="EpicForms Dashboard"/>
            <div className="top-panel__back-to-list top-panel__back-to-list_editor">
              <Link to="/forms-and-responses" className="top-panel__link">
                <span className="btn top-panel__top-panel-back top-panel__top-panel-back_editor">
                  <ArrowLeftSVG/>
                </span>
                Back
              </Link>
            </div>
          </div>
          <div className="header__item">
            <ul className="navbar__list">
              <li className="navbar__item tour-form-fields">
                <NavLink to={ `/editor/${uid}/general` } onClick={ closeSidebar } className={ ({ isActive }) => 'navbar__link navbar__link_icon navbar__link_editor' + (isActive ? ' active' : '') }>
                  <GeneralSVG/>
                  <span>General</span>
                </NavLink>
              </li>
              <li className="navbar__item tour-form-fields">
                <NavLink to={ `/editor/${uid}/fields` } onClick={ closeSidebar } className={ ({ isActive }) => 'navbar__link navbar__link_icon navbar__link_editor' + (isActive ? ' active' : '') }>
                  <FieldsSVG/>
                  <span>Fields</span>
                </NavLink>
              </li>
              <li className="navbar__item tour-form-actions">
                <NavLink to={ `/editor/${uid}/actions` } onClick={ closeSidebar } className={ ({ isActive }) => 'navbar__link navbar__link_icon navbar__link_editor' + (isActive ? ' active' : '') }>
                  <ActionsSVG/>
                  <span>Actions</span>
                </NavLink>
              </li>
            </ul>
          </div>
          <div className="header__item">
            <ul className="navbar__list">
              <li className="navbar__item navbar__item_launchers">
                <div className="editor-launchers" ref={ onLaunchers }/>
              </li>
              <li className="navbar__item">
                <Preview uid={ uid } />
              </li>
              <li className="navbar__item">
                <Publish uid={ uid } />
              </li>
            </ul>
          </div>
        </header>

        <Alert />
      </>
  )
}
