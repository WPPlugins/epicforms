import React from 'react'

import CreateForm from '../../../../components/CreateForm'
import useFormsList from '../../../../../../hooks/FormsList'

export default function() {

  const { forms, more, loadMore, loading } = useFormsList()

  return ! loading && (
    <div className="load-more">
      {
        more
          ? <button onClick={e => loadMore()}>Load More</button>
          : (
            0 < forms.length
              ? <span>The End</span>
              : (
                <div style={{textAlign: 'center'}}>
                  <CreateForm label="Create your first form" className="btn btn__create-first-form"/>
                </div>
              )
          )
      }
    </div>
  )
}