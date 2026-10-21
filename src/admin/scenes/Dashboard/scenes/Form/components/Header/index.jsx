import React from 'react'
import { NavLink, useResolvedPath } from 'react-router'

import ExportSVG from '../../../../../../images/export.svg?react'
/*import QrSVG from '../../../../../../images/qr.svg?react'*/
import ResponsesSVG from '../../../../../../images/responses.svg?react'
import StatisticsSVG from '../../../../../../images/statistics.svg?react'
import useBackLocation from '@epicformbuilder/admin/hooks/BackLocation'

export default function Header({ uid, title, description }) {
  const { from } = useBackLocation()
  const { pathname } = useResolvedPath( '' )

  return (
    <div className="block block_no-b-p">
      <div className="title-page__section">
        <div className="title-page__item">
          <div className="top-title">
            { title }
          </div>
          <div className="top-title__subtitle">
            { description }
          </div>
        </div>
        {/*<div className="title-page__item">
          <a
            href="#qr"
            className="btn btn__block-link btn__block-link_qr"
            onClick={ e => window.alert('QR Code is not yet implemented') }
          >
            <QrSVG/>
          </a>
        </div>*/}
      </div>

      <div className="menu-small">
        <ul className="menu-small__list">
          <li className="menu-small__item">
            <NavLink to={`${ pathname }/responses?from=${from}`} className={ ({ isActive }) => 'menu-small__link' + (isActive ? ' active' : '') }>
              <ResponsesSVG/>
              <span>Submissions</span>
            </NavLink>
          </li>
          <li className="menu-small__item">
            <NavLink to={`${ pathname }/statistics?from=${from}`} className={ ({ isActive }) => 'menu-small__link' + (isActive ? ' active' : '') }>
              <StatisticsSVG/>
              <span>Statistics</span>
            </NavLink>
          </li>
          <li className="menu-small__item">
            <NavLink to={`${ pathname }/export?from=${from}`} className={ ({ isActive }) => 'menu-small__link' + (isActive ? ' active' : '') }>
              <ExportSVG/>
              <span>Export</span>
            </NavLink>
          </li>
        </ul>
      </div>
    </div>
  )
}
