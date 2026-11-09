import React from 'react'

// Canvas preview of a File Upload field. Static on purpose: the editor never
// loads Uppy (only the public form does, in its own chunk).
interface FilePreviewProps {
  label?: string
  showLabel?: boolean
  placeholder?: string
  hint?: string
  showHint?: boolean
}

export const DEFAULT_DROPZONE_TEXT = 'Drop files here or click to add them'

export default function File( { label, showLabel, placeholder, hint, showHint }: FilePreviewProps ) {
  return (
    <>
      { showLabel && <div className="constructor__component-title">{ label }</div> }

      <div
        className="constructor__component-dropzone"
        style={ {
          display: 'flex',
          alignItems: 'center',
          justifyContent: 'center',
          border: '2px dashed #d1d5db',
          borderRadius: '8px',
          background: '#f9fafb',
          padding: '24px',
          textAlign: 'center',
          color: '#4b5563',
        } }
      >
        { placeholder?.trim() || DEFAULT_DROPZONE_TEXT }
      </div>

      { showHint && <div className="constructor__component-description">{ hint }</div> }
    </>
  )
}
