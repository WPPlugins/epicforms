import React, { useEffect, useState } from 'react'
import ReactApexChart from 'react-apexcharts'

import {
  fetchForms,
  fetchRecentStatistics,
  fetchRecentSubmissions,
} from '../../../../services/api'
import SubmissionsFolder from '../components/SubmissionsFolder'
import ExampleSubmission from '../components/ExampleSubmission'
import CreateForm from '../../components/CreateForm'
import WelcomePage from '../../../../components/WelcomePage'

export default function Index () {

  const [forms, setForms] = useState([]);
  const [formsLoading, setFormsLoading] = useState(true);

  const [state, setState] = useState({
    statistics: [
      { name: 'Today', data: [] },
      { name: 'Yesterday', data: [] },
      { name: 'Two days ago', data: [] }
    ],
  })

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

    // load recent statistics
    fetchRecentStatistics()
      .then(statistics => {
        setState({
          ...state,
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
        })
      })
  }, [])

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
      <SubmissionsFolder
        fetchInbox={ fetchRecentSubmissions }
        emptyInbox={ <ExampleSubmission/> }
      />
    </div>
  )
}