import React from 'react'
import { Link } from 'react-router'

import ResponsesSVG from '../../../../../../images/responses.svg?react'
import StatisticsSVG from '../../../../../../images/statistics.svg?react'
import ExportSVG from '../../../../../../images/export.svg?react'

import MoreSVG from '../../../../../../images/more.svg?react'
import EditButton from '../EditButton'
import DeleteButton from '../DeleteButton'
import CopyButton from '../CopyButton'
import EmbedButton from '../EmbedButton'
import ShareLinkButton from '../ShareLinkButton'
import { userTime } from '../../../../../../services/time'
import useFormsList from '../../../../../../hooks/FormsList'

export default function List() {

  const { forms, addForm, updateForm, removeForm } = useFormsList()

  return (
    <div className="list-view">
      {forms.map(form => {
        const name = form.title

        const date = form.publishedUTC ?
          'Published ' + userTime({
            timestamp: form.publishedUTC,
            timezone: window.__EPICFORMBUILDER__.__USER__.settings.timezone,
            format: 'dd MMM, yyyy'
          })
          : 'Not Published'

        return (
          <div key={ form.uid } className="block-border">
            <div className="block forms-list">
              <div className="block__item">
                <div className="form-list__item">
                  <Link
                    to={ `/form/${ form.uid }/responses?from=/forms-and-responses` }
                    className="block__title"
                  >
                    { name }
                  </Link>
                  <div className="block__subtitle">
                    { date }
                  </div>
                </div>
              </div>
              <div className="block__item block__item_row-reverse">
                <div className="block__change-info-list">
                  <div className="block__links-edit">
                    <div className="block__links">
                      <EmbedButton
                        className="btn btn__block-link btn__block-link_embed"
                        uid={ form.uid }
                        published={ !! form.publishedUTC }
                        showLabel
                      />
                      { form.pageLink && (
                        <ShareLinkButton
                          className="btn btn__block-link btn__block-link_share"
                          link={ form.pageLink }
                          showLabel
                        />
                      ) }
                      <Link
                        to={ `/form/${ form.uid }/responses?from=/forms-and-responses` }
                        className="btn btn__block-link btn__block-link_responses"
                      >
                        <ResponsesSVG/>
                        Submissions
                      </Link>
                      <Link
                        to={ `/form/${ form.uid }/statistics?from=/forms-and-responses` }
                        className="btn btn__block-link btn__block-link_statistics"
                      >
                        <StatisticsSVG/>
                      </Link>
                      <Link
                        to={ `/form/${ form.uid }/export?from=/forms-and-responses` }
                        className="btn btn__block-link btn__block-link_export"
                      >
                        <ExportSVG/>
                      </Link>
                    </div>
                    <div className="block__edit">
                      <CopyButton
                        className="btn btn__block-link btn__block-link_duplicate"
                        form={ form }
                        onSuccess={ addForm }
                      />
                      <EditButton
                        className="btn btn__block-link btn__block-link_edit"
                        form={ form.uid }
                      />
                      <DeleteButton
                        className="btn btn__block-link btn__block-link_trash"
                        uid={ form.uid }
                        onSuccess={ removeForm }
                      />
                    </div>
                  </div>
                  <div className="btn btn__more btn__more_vert">
                    <MoreSVG/>
                  </div>
                </div>
                <div className="block__charts">
                  <div className="chart__item">
                    <div className="chart__time">
                      month
                    </div>
                    <div className="chart__value">
                      {form.statistics.month}
                      <span>rsp.</span>
                    </div>
                  </div>
                  <div className="chart__item">
                    <div className="chart__time">
                      week
                    </div>
                    <div className="chart__value">
                      {form.statistics.week}
                      <span>rsp.</span>
                    </div>
                  </div>
                  <div className="chart__item">
                    <div className="chart__time">
                      today
                    </div>
                    <div className="chart__value">
                      {form.statistics.day}
                      <span>rsp.</span>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        )
      })}
    </div>
  )
}
