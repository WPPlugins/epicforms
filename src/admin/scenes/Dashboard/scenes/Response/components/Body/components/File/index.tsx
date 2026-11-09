import React from 'react'

// An entry's uploaded files: name, size and the administrators' download link
// the server added to each item (`link`, admin-post.php; the file itself is
// in a private folder or an add-on's storage, never at a public URL).
interface FileItem {
  id?: string
  name?: string
  size?: number
  link?: string
}

interface FileResponseProps {
  id: string
  label?: string
  required?: boolean
  value?: unknown
}

export function formatBytes( bytes: unknown ): string {
  const n = Number( bytes )
  if ( ! Number.isFinite( n ) || n < 0 ) return ''
  if ( n < 1024 ) return `${ n } B`

  const units = [ 'KB', 'MB', 'GB', 'TB' ]
  let value = n / 1024
  let unit = 0

  while ( value >= 1024 && unit < units.length - 1 ) {
    value /= 1024
    unit++
  }

  return `${ Number( value.toFixed( 1 ) ) } ${ units[ unit ] }`
}

export const fileItems = ( value: unknown ): FileItem[] =>
  Array.isArray( value ) ? value.filter( v => v && 'object' === typeof v ) : []

export default function File( { id, label, required, value }: FileResponseProps ) {
  const files = fileItems( value )

  return (
    <>
      <div className="response__item">
        <div className="response__item-title">
          { label } { required ? '*' : '' }
        </div>
      </div>
      <div className="response__item">
        <div className="response__item-text">
          { 0 === files.length ? <em>empty</em> : (
            <>
              <div className="response__warning">
                <div className="response__warning-title">Before you open a file</div>
                <div className="response__warning-text">
                  Files come from your visitors. Keep your antivirus up to date and only open files you expect.
                </div>
              </div>
              { files.map( ( file, index ) => (
                <div key={ `file_${ id }_${ file.id ?? index }` } className="response__files">
                  <div className="response__files-item">
                    <div className="response__upload">
                      <div className="response__upload-text">{ String( file.name ?? '' ) }</div>
                      <div className="response__upload-size">{ formatBytes( file.size ) }</div>
                      { file.link
                        ? <a className="btn" href={ file.link } download style={ { marginLeft: 12 } }>Download</a>
                        : <span className="response__upload-size">Not available</span> }
                    </div>
                  </div>
                </div>
              ) ) }
            </>
          ) }
        </div>
      </div>
    </>
  )
}
