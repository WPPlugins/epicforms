import React from 'react'
import usePopup from '@epicformbuilder/admin/hooks/Popup'

export default function Progress () {

  const { popup: { status, progress } } = usePopup<'export-progress'>()

  return (
    <div className="popup">
      <div className="popup__title">
        { status } ...
      </div>
      <div className="popup__subtitle">
        Please, wait while we are working on the task...
      </div>
      <div className="popup__progress-bar-wrapper" style={{ marginTop: 24, width: '100%' }}>
        <div className="popup__progress-bar-bg">
          <div
            className="popup__progress-bar-fill"
            style={{ width: `${Math.round(progress || 0)}%`}}
          />
          <div
            className="popup__progress-bar-text"
            style={{
              position: 'relative',
              zIndex: 2,
              width: '100%',
              height: '100%',
              display: 'flex',
              alignItems: 'center',
              justifyContent: 'center',
              color: '#334155',
              fontWeight: 600,
              fontSize: 14,
              letterSpacing: 1,
              pointerEvents: 'none',
            }}
          >
            {progress !== undefined && progress !== null ? `${Math.round(progress)}%` : ''}
          </div>
        </div>
      </div>
    </div>
  )
}
