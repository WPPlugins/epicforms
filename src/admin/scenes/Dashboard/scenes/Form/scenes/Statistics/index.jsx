import React, { useEffect, useState } from 'react'
import ReactApexChart from 'react-apexcharts'
import { useParams } from 'react-router'
import * as dateFns from 'date-fns'
import { toZonedTime, fromZonedTime } from 'date-fns-tz'

import { fetchFormStatistics } from '../../../../../../services/api'

import { DateRangePicker } from 'react-date-range'
import 'react-date-range/src/styles.scss'
import 'react-date-range/src/theme/default.scss'
import Donut from './components/Donut'

export default function Statistics () {

  const { uid } = useParams()
  const [state, setState] = useState({
    series: {
      line: [{
        name: 'Submissions',
        data: []
      }],
      donuts: []
    },
    dates: [{
      startDate: dateFns.sub(toZonedTime(new Date(), window.__EPICFORMBUILDER__.__USER__.settings.timezone), { days: 29 }),
      endDate: toZonedTime(new Date(), window.__EPICFORMBUILDER__.__USER__.settings.timezone),
      key: 'selection'
    }]
  })

  const ticks = Math.max(...state.series.line[0].data) + 1

  const options = {
    chart: {
      height: 350,
      type: 'area',
      animations: {
        enabled: false
      },
      toolbar: {
        show: false
      },
      zoom: {
        enabled: false
      }
    },
    legend: {
      show: false
    },
    dataLabels: {
      enabled: false
    },
    stroke: {
      curve: 'smooth',
      colors: ['#FF6666'],
      width: 2
    },
    markers: {
      size: 3,
      shape: 'circle',
      colors: '#FFFFFF',
      strokeColors: '#FF6666',
      strokeWidth: 2,
      strokeOpacity: 1,
      radius: 2,
      hover: {
        size: 3,
        sizeOffset: 3
      }
    },
    fill: {
      colors: ['#FF9999'],
      opacity: .7,
      type: 'solid',
      gradient: {
        shade: 'dark'
      }
    },
    xaxis: {
      tooltip: {
        enabled: false
      },
      labels: {
        show: false
      }
    },
    yaxis: {
      min: 0,
      max: ticks,
      labels: {
        formatter: label => parseInt(label)
      }
    },
    tooltip: {
      custom: ({ series, seriesIndex, dataPointIndex, w }) => {
        return `
          <div style="
            width: 70px; 
            height: 30px; 
            background-color: #1a252f; 
            border: 0px; 
            opacity: 0.9; 
            color: #FFFFFF;
            padding: 6px 2px;
            text-align: center;
            "
          >
            ${series[seriesIndex][dataPointIndex]} rsp
          </div>
        `
      },
      fillSeriesColor: true
    }
  }

  useEffect(
    () => {
      fetchFormStatistics(
        uid,
        dateFns.format(fromZonedTime(state.dates[0].startDate, window.__EPICFORMBUILDER__.__USER__.settings.timezone), 'yyyy-MM-dd'),
        dateFns.format(fromZonedTime(state.dates[0].endDate, window.__EPICFORMBUILDER__.__USER__.settings.timezone), 'yyyy-MM-dd')
      )
        .then(data => {
          setState({
            ...state,
            series: {
              line: [{
                name: 'Submissions',
                data: Object.keys(data.submissions).map(item => data.submissions[item])
              }],
              donuts: data.donuts
            }
          })
        })
    },
    [uid, state.dates]
  )

  const handleDatesChange = (item) => {
    setState({ ...state, dates: [item.selection] })
  }

  return (
    <section className="charts-section">
      <div className="block">
        <div className="chart-block">
          <div className="chart-block__item">
            <div className="chart-block__title">
            </div>
          </div>
        </div>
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
      <div className="block" style={{ marginTop: '10px' }}>
        <div className="chart-block">
          <div className="chart-block__item">
            <div className="chart-block__title">
              Submissions
            </div>
          </div>
          <div className="chart-block__item"/>
          <div className="chart-block__item"/>
        </div>
        <ReactApexChart type='area' height={ 350 } options={ options } series={ state.series.line }/>
      </div>

      {
        Array(Math.ceil(state.series.donuts.length/2))
          .fill(0)
          .map((_, idx) => idx*2)
          .map(start => state.series.donuts.slice(start, start + 2))
          .map((chunk, idx) => (
            <div key={ `donut_chunk_${idx}` } className="block__row">
              {
                chunk.map(
                  (d, idx) => <Donut key={ `donut_${idx}` } title={ d.label } options={ d.options } />
                )
              }
            </div>
          ))
      }

    </section>
  )
}
