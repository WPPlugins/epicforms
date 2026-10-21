import React, { useEffect, useState } from 'react'
import ReactApexChart from 'react-apexcharts'
import { useResolvedPath } from 'react-router'

import {
  fetchForms,
  fetchRecentStatistics,
  fetchRecentSubmissions,
  more
} from '../../../../services/api'
import Section from '../components/Section'
import CreateForm from '../../components/CreateForm'
import WelcomePage from '../../../../components/WelcomePage'

export default function Index () {

  const [forms, setForms] = useState([]);
  const [formsLoading, setFormsLoading] = useState(true);

  const { pathname } = useResolvedPath('')

  /* @TODO: implement preloader since STATE::preloader is present, but is not used */
  const [state, setState] = useState({
    submissions: {},
    statistics: [
      { name: 'Today', data: [] },
      { name: 'Yesterday', data: [] },
      { name: 'Two days ago', data: [] }
    ],
    preloader: true,
    start: 0,
    more: true
  })

  const submissionsPerRequest = 10

  const options = {
    grid: {
      show: false
    },
    chart: {
      sparkline: {
        enabled: true
      },
    },
    stroke: {
      curve: 'straight'
    },
    tooltip: {
      enabled: false
    },
    fill: {
      opacity: 0.3,
    },
    yaxis: {
      min: 0
    },
    colors: ['#DCE6EC'],
  }

  useEffect(() => {

    // load forms
    setFormsLoading(true);
    fetchForms(0, 1).then(forms => {
      setForms(forms);
      setFormsLoading(false);
    });

    // load recent submissions
    const submissions = more(fetchRecentSubmissions, state.start, submissionsPerRequest)

    // load recent statistics
    const statistics = fetchRecentStatistics()

    Promise.all([submissions, statistics])
      .then(fullfilled => {
        const [submissions, statistics] = fullfilled
        setState({
          ...state,
          submissions,
          statistics: Object.values(statistics).reduce(
            (acc, s) => {
              acc.push({
                name: '',
                data: s
              })
              return acc
            },
            []
          ).reverse(),
          preloader: false,
          start: submissionsPerRequest,
          more: Object.values(submissions).reduce((acc, s) => { acc += s.length; return acc; }, 0) === submissionsPerRequest
        })
      })
  }, [])

  function handleLoadMore(limit) {
    more(fetchRecentSubmissions, state.start, limit)
      .then(submissions =>
        setState({
          ...state,
          submissions: Object.keys(submissions).reduce((acc, s) => {
            if (state.submissions.hasOwnProperty(s)) {
              acc = Object.assign({}, acc, { [s]: state.submissions[s].concat(submissions[s]) })
            } else {
              acc = Object.assign({}, acc, { [s]: submissions[s] })
            }
            return acc;
          }, state.submissions),
          preloader: false,
          start: state.start + limit,
          more: Object.values(submissions).reduce((acc, s) => { acc += s.length; return acc; }, 0) === submissionsPerRequest
        }))
  }

  if (formsLoading) {
    return null;
  }
  if (forms.length === 0) {
    return <WelcomePage />;
  }

  return (
    <div className="wrapper-content">
      <section>
        <div className="top-title">
          Welcome!
        </div>
        <div className="top-title__subtitle">
          Recent submissions
        </div>
      </section>

      <section className="short-statistics">
        <div className="short-statistics__row">
          <div className="short-statistics__item">
            <div className="block">
              <div className="short-statistics__title">
                two days ago
              </div>
              <div className="short-statistics__info">
                <div className="short-statistics__chart">
                  <ReactApexChart type='area' width={ 99 } height={ 42 } options={ options } series={ [state.statistics[2]] }/>
                </div>
                <div className="short-statistics__number">
                  { state.statistics[2]['data'].reduce((a, b) => a + b, 0) } <span>rsp.</span>
                </div>
              </div>
            </div>
          </div>
          <div className="short-statistics__item">
            <div className="block">
              <div className="short-statistics__title">
                yesterday
              </div>
              <div className="short-statistics__info">
                <div className="short-statistics__chart">
                  <ReactApexChart type='area' width={ 99 } height={ 42 } options={ options } series={ [state.statistics[1]] }/>
                </div>
                <div className="short-statistics__number">
                  { state.statistics[1]['data'].reduce((a, b) => a + b, 0) } <span>rsp.</span>
                </div>
              </div>
            </div>
          </div>
          <div className="short-statistics__item">
            <div className="block">
              <div className="short-statistics__title">
                today
              </div>
              <div className="short-statistics__info">
                <div className="short-statistics__chart">
                  <ReactApexChart type='area' width={ 99 } height={ 42 } options={ options } series={ [state.statistics[0]] }/>
                </div>
                <div className="short-statistics__number short-statistics__number_red">
                  { state.statistics[0]['data'].reduce((a, b) => a + b, 0) } <span>rsp.</span>
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>
      <section className="ac-container">
        <div className="tabs">
          {
            Object.keys(state.submissions).length === 0 ? (
              <div style={{
                display: 'flex', flexDirection: 'column', alignItems: 'center', justifyContent: 'center',
                padding: '60px 0', background: '#fff', borderRadius: 12, border: '1px solid #e3e8ee',
                margin: '32px 0', boxShadow: '0 2px 8px 0 rgba(60,60,60,0.04)'
              }}>
                <svg width="48" height="48" fill="none" viewBox="0 0 48 48" style={{ marginBottom: 16 }}>
                  <rect width="48" height="48" rx="12" fill="#e3e8ee"/>
                  <path d="M16 22h16M16 28h10" stroke="#94a3b8" strokeWidth="2" strokeLinecap="round"/>
                  <rect x="12" y="14" width="24" height="20" rx="4" stroke="#94a3b8" strokeWidth="2"/>
                </svg>
                <h3 style={{ color: '#334155', fontWeight: 600, fontSize: 22, margin: 0 }}>No submissions yet</h3>
                <p style={{ color: '#64748b', fontSize: 16, margin: '12px 0 0 0', maxWidth: 500, textAlign: 'center' }}>
                  When users submit your forms, their responses will appear here.
                </p>
              </div>
            ) : (
              Object.keys(state.submissions).map((date, index) => {
                return (
                  <Section key={ `tab${index}` } index={ index } title={ date } from={ pathname }>
                    { state.submissions[date] }
                  </Section>
                )
              })
            )
          }
        </div>
        <div className="load-more">
          {
            state.more
              ? <button onClick={ e => handleLoadMore(submissionsPerRequest) }>Load More</button>
              : (
                0 < Object.keys(state.submissions).length
                  ? <span>The End</span>
                  : null
              )
          }
        </div>
      </section>
    </div>
  )
}