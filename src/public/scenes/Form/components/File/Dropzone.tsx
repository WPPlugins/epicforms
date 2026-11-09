import React from 'react'
import { useDropzone } from '@uppy/react'

export const DEFAULT_DROPZONE_TEXT = 'Drop files here or click to add them'

// Uppy's dropzone, driven by its headless hook, with the field's own text
// (Uppy's component hard-codes its wording). Mounted straight inside the
// field so the form theme's rules in public.css ("FILE") style it.
export default function Dropzone( { text }: { text?: string } ) {
  const { getRootProps, getInputProps } = useDropzone()

  return (
    <div className="uppy-reset" data-uppy-element="dropzone" role="presentation">
      <input { ...getInputProps() } tabIndex={ -1 } name="uppy-dropzone-file-input" className="uppy:hidden"/>
      <div
        { ...getRootProps() }
        tabIndex={ 0 }
        style={ { width: '100%', height: '100%' } }
        className="uppy:border-2 uppy:border-dashed uppy:border-gray-300 uppy:rounded-lg uppy:p-6 uppy:bg-gray-50 uppy:transition-colors uppy:duration-200 uppy:cursor-pointer uppy:hover:bg-blue-50"
      >
        <div className="uppy:flex uppy:flex-col uppy:items-center uppy:justify-center uppy:h-full uppy:space-y-3">
          <p className="uppy:text-gray-600">{ text?.trim() || DEFAULT_DROPZONE_TEXT }</p>
        </div>
      </div>
    </div>
  )
}
