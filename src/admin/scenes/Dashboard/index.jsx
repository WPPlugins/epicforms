import React from 'react'
import { Link, NavLink, Route, Routes, Outlet } from 'react-router'
import LogsSVG from '../../images/logs.svg?react'
import CogSVG from '../../images/cog.svg?react'

import LegalLink from '../../components/LegalLink'
import CreateForm from './components/CreateForm'
import { AddonHeaderItems } from '../../components/AddonSlots'

export default function Dashboard() {
  return (
    <div className="wrapper">
      <header className="header">
        <div className="header__item">
          <Link to="/" className="header__logo" aria-label="EpicForms Dashboard"/>
          <ul className="navbar__list">
            <li className="navbar__item">
              <CreateForm className="navbar__link btn btn__create-form" />
            </li>
            <li className="navbar__item">
              <NavLink to="/" className={ ({ isActive }) => 'navbar__link' + (isActive ? ' active' : '') }>
                Dashboard
              </NavLink>
            </li>
            <li className="navbar__item">
              <NavLink to="/templates" className={ ({ isActive }) => 'navbar__link' + (isActive ? ' active' : '') }>
                Templates
              </NavLink>
            </li>
            <li className="navbar__item">
              <NavLink to="/forms-and-responses" className={ ({ isActive }) => 'navbar__link' + (isActive ? ' active' : '') }>
                Forms & Submissions
              </NavLink>
            </li>
          </ul>
        </div>
        <div className="header__item">
          <ul className="navbar__list">
            <AddonHeaderItems />
            <li className="navbar__item">
              <NavLink to="/settings" className={ ({ isActive }) => 'navbar__link navbar__link_icon' + (isActive ? ' active' : '') }>
                <CogSVG/>
                <span>Settings</span>
              </NavLink>
            </li>
            <li className="navbar__item">
              <NavLink to="/logs" className={ ({ isActive }) => 'navbar__link navbar__link_icon' + (isActive ? ' active' : '') }>
                <LogsSVG/>
                <span>Logs</span>
              </NavLink>
            </li>
          </ul>
        </div>
      </header>

      <Outlet />

      <footer className="footer">
        <div className="footer__item">
          <div className="footer__text">
            Proudly delivered to you by Epic Solutions Limited
          </div>
        </div>
      </footer>
    </div>
  )
}
