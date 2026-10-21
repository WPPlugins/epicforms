import React from 'react'
import ReactApexChart from "react-apexcharts"

export default function Donut ({ title, options }) {

  const labels = Object.keys(options)
  const series = Object.values(options)
  const total = series.reduce((acc, num) => acc + num, 0)

  const donutOptions = {
    chart: {
      type: 'donut',
      animations: {
        enabled: false
      }
    },
    colors: ['#9999CC', '#666699', '#333366', '#FF3333', '#FF6666'],
    dataLabels: {
      enabled: false
    },
    labels,
    legend: {
      show: false
    },
    stroke: {
      width: 0
    },
    plotOptions: {
      pie: {
        donut: {
          size: '55%'
        }
      }
    }
  }

  return (
    <div className="block charts">
      <div className="charts__content">
        <div className="charts__block-title">
          <div className="charts__title">
            { title }
          </div>
          <div className="charts__total">
            Total count <span>{ total }</span>
          </div>
        </div>
        <div className="charts__info-block">

        </div>
      </div>
      <div className="charts__canvas">
        <ReactApexChart type='donut' height={ 200 } options={ donutOptions } series={ series }/>
      </div>

      <table>
        <thead>
        <tr>
          <th>Option</th>
          <th>Count *</th>
        </tr>
        </thead>
        <tbody>
        {
          Object.keys(options).map((l, idx) => (
            <tr key={ `donut_data_${idx}` }>
              <td>{ l || '<Nothing selected>' }</td>
              <td>{ options[l] }</td>
            </tr>
          ))
        }
        </tbody>
        <tfoot>
        <tr>
          <td colSpan="2">* - per selected dates</td>
        </tr>
        </tfoot>
      </table>
    </div>
  )
}