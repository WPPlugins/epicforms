import React, { useEffect, useState } from 'react'
import { useParams } from 'react-router'
import * as dateFns from 'date-fns'
import { toZonedTime } from 'date-fns-tz'
import { DateRangePicker } from 'react-date-range'

import Preloader from '../../../../../../components/preloaders/Pulse2'

import 'react-date-range/src/styles.scss'
import 'react-date-range/src/theme/default.scss'
import Progress from './components/Progress'
import { fetchExports, more } from '../../../../../../services/api'
import Download from './components/Download'


export default function Export () {

  const { uid } = useParams()

  const [state, setState] = useState({
    preloader: false,
    start: 0,
    more: true,
    dates: [{
      startDate: dateFns.sub(toZonedTime(new Date(), window.__EPICFORMBUILDER__.__USER__.settings.timezone), { days: 29 }),
      endDate: toZonedTime(new Date(), window.__EPICFORMBUILDER__.__USER__.settings.timezone),
      key: 'selection'
    }],
    exports: []
  })

  const exportsPerRequest = 10

  const handleTheLoadLastOne = (start, limit) => {
    return more(fetchExports.bind(this, uid), start, limit)
      .then(exports =>  {
        setState({
          ...state,
          exports: exports.concat(state.exports),
          start: state.exports.length + exports.length,
          more: Object.values(exports).reduce((acc, s) => { acc += s.length; return acc; }, 0) === exportsPerRequest
        })
      })
  }

  useEffect(() => {
      more( fetchExports.bind( this, uid ), state.start, exportsPerRequest )
        .then( exports => {
          setState({
            ...state,
            exports: state.exports.concat( exports ),
            start: state.exports.length + exports.length,
            more: Object.values(exports).reduce((acc, s) => { acc += s.length; return acc; }, 0) === exportsPerRequest
          })
        })
    },
    [uid]
  )

  function handleDatesChange (item) {
    setState(Object.assign({}, state, { dates: [item.selection] }))
  }

  return state.preloader
    ? <Preloader/>
    : (
      <section className="exported">

        <div className="block">
          <div>
            <DateRangePicker
              onChange={ handleDatesChange }
              showSelectionPreview={ true }
              moveRangeOnFirstSelection={ false }
              rangeColors={ ['#FF6666'] }
              months={ 2 }
              ranges={ state.dates }
              maxDate={ new Date() }
              direction="horizontal"
            />
          </div>
          <div className="exported__buttons">
            <Progress
              uid={ uid }
              type={ 'csv' }
              from={ state.dates[0].startDate }
              to={ state.dates[0].endDate }
              addExportedToList={ handleTheLoadLastOne }
            >
              <>Export .csv</>
            </Progress>
          </div>
        </div>

        <div className="exported__content" style={{ marginTop: '10px' }}>
          {
            state.exports.length === 0 ? (
                <div className="block exported__block_no_files">
                    <svg width="48" height="48" fill="none" viewBox="0 0 48 48" style={{ marginBottom: 16 }}>
                        <rect width="48" height="48" rx="12" fill="#e3e8ee"/>
                        <path d="M16 22h16M16 28h10" stroke="#94a3b8" strokeWidth="2" strokeLinecap="round"/>
                        <rect x="12" y="14" width="24" height="20" rx="4" stroke="#94a3b8" strokeWidth="2"/>
                    </svg>
                    <h3 className="title">No exports found</h3>
                    <p>The files you export will appear here after you manually start an export. To generate a file, click the "Export .csv" button above.</p>
                </div>
            ) : (
              state.exports.map( ( ex, index) => {
                // Parse ex.started as UTC and convert to user's timezone
                const utcDate = new Date(ex.started.replace(' ', 'T') + 'Z');
                const tz = window.__EPICFORMBUILDER__.__USER__.settings.timezone;
                const zonedDate = toZonedTime(utcDate, tz);
                const date = dateFns.format(zonedDate, 'dd MMM, yyyy');
                const time = dateFns.format(zonedDate, 'HH:mm');

                return (
                    <div key={ `export-${index}` } className="block exported__block">
                      <div className="exported__item-block">
                        <div className="exported__text-dark">
                          { ex.filename }
                        </div>
                        <div className="exported__text-grey">
                          <span className="exported__date">{ date }</span> <span className="exported__time">{ time }</span>
                        </div>
                      </div>
                      <div className="exported__item-block">
                        <div className="exported__text-dark">
                          { ex.items }
                        </div>
                        <div className="exported__text-grey">
                          submissions
                        </div>
                      </div>
                      <div className="exported__item-block exported__item-block_right">
                        <Download exportData={ ex } />
                      </div>
                    </div>
                )
              })
            )
          }
        </div>
      </section>
    )
}
