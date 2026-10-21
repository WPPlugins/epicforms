import React, { useEffect, useState } from 'react'
import Section from '../../../components/Section'
import {useParams, useResolvedPath} from 'react-router'
import { fetchSubmissions, more } from '../../../../../../services/api'
import Preloader from '../../../../../../components/preloaders/Pulse2'

export default function Responses () {

  const { uid } = useParams()
  const { pathname } = useResolvedPath('')

  const [data, setData] = useState({
    preloader: true,
    submissions: {},
    start: 0,
    more: true
  })

  const submissionsPerRequest = 10

  useEffect(() => {
    more(fetchSubmissions.bind(this, uid), data.start, submissionsPerRequest)
      .then(submissions => setData({
        preloader: false,
        submissions: submissions,
        start: submissionsPerRequest,
        more: Object.values(submissions).reduce((acc, s) => { acc += s.length; return acc; }, 0) === submissionsPerRequest
      }))
  }, [uid])

  function handleLoadMore(limit) {
    more(fetchSubmissions.bind(this, uid), data.start, limit)
      .then(submissions =>
        setData({
          ...data,
          submissions: Object.keys(submissions).reduce((acc, s) => {
            if (data.submissions.hasOwnProperty(s)) {
              acc = Object.assign({}, acc, { [s]: data.submissions[s].concat(submissions[s]) })
            } else {
              acc = Object.assign({}, acc, { [s]: submissions[s] })
            }
            return acc;
          }, data.submissions),
          preloader: false,
          start: data.start + limit,
          more: Object.values(submissions).reduce((acc, s) => { acc += s.length; return acc; }, 0) === submissionsPerRequest
        }))
  }

  const hasSubmissions = Object.keys(data.submissions).length > 0

  return (
    <section className="ac-container">
      <div className="tabs">
        {
          data.preloader
            ? <Preloader/>
            : hasSubmissions
              ? Object.keys(data.submissions).map((date, index) => {
                  return (
                    <Section key={`tab${index}`} index={ index } title={ date } from={ pathname }>
                      { data.submissions[date] }
                    </Section>
                  )
                })
              : <div style={{ textAlign: 'center', padding: '3rem 1rem', color: '#64748b' }}>
                  <p style={{ fontSize: 16, margin: 0 }}>No submissions yet. Share your form to start collecting responses.</p>
                </div>
        }
      </div>
      {
        hasSubmissions &&
        <div className="load-more">
          {
            data.more
              ? <button onClick={ e => handleLoadMore(submissionsPerRequest) }>Load More</button>
              : <span>The End</span>
          }
        </div>
      }
    </section>
  )
}