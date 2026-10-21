import React, { useEffect, useRef, useState } from 'react'
import {
  fetchLogFileContent,
  fetchLogFiles,
  fetchSettings,
  updateSettings,
} from '../../../../services/api'
import { downloadFile } from '../../../../services/download'

function File ({ download, file, date, size }) {

  const [ isViewing, setIsViewing ] = useState( false )

  const handleViewing = () => setIsViewing( ! isViewing )

  return (
      <>
        <div className="block exported__block">
          <div className="exported__item-block">
            <div className="exported__text-dark">
              { file }
            </div>
            <div className="exported__text-grey">
              <span className="exported__date">{ date }</span>
            </div>
          </div>
          <div className="exported__item-block">
            <div className="exported__text-dark">
              { size }
            </div>
            <div className="exported__text-grey">
              size
            </div>
          </div>
          <div className="exported__item-block exported__item-block_right">
            <a
                className="btn btn__exported-small"
                href={ download }
                download
                onClick={ e => { e.preventDefault(); downloadFile( download, file ) } }
            >Download</a>
            <button className="btn btn__exported-small" onClick={ handleViewing }>View</button>
          </div>
        </div>

        { isViewing && <ChunkedFileViewer file={ file } /> }
      </>
  )
}

function ChunkedFileViewer ({ file }) {
  const [content, setContent] = useState( '' )
  const [offset, setOffset]   = useState( 0 )
  const [isEnd, setIsEnd]     = useState( false )
  const containerRef         = useRef( null )
  const loadingRef           = useRef( false )

  const loadChunk = async () => {
    if ( loadingRef.current || isEnd ) return
    loadingRef.current = true

    try {
      const content = await fetchLogFileContent( file, offset )
      setContent( prev => prev + content.chunk )
      setOffset( content.offset )
      setIsEnd( content.end )
    } catch ( err ) {
      console.error( 'Error loading chunk', err )
    } finally {
      loadingRef.current = false
    }
  }

  useEffect( () => {
    loadChunk()
  }, [] )

  // Scroll handler
  const handleScroll = () => {
    const container = containerRef.current
    if ( ! container ) return
    if ( container.scrollTop + container.clientHeight >= container.scrollHeight - 50 ) {
      loadChunk()
    }
  }

  return (
      <div
          ref={ containerRef }
          onScroll={ handleScroll }
          style={{ height: '400px', overflowY: 'auto', border: '1px solid #ccc', padding: '10px', whiteSpace: 'pre-wrap' }}
      >
        { content }
        { ! isEnd && <div style={{ textAlign: 'center', marginTop: '10px' }}>Loading...</div> }
      </div>
  )
}

export default function Logs () {

  const [ settings, setSettings ] = useState( {} )
  const [ files, setFiles ] = useState( [] )

  useEffect(() => {
    fetchSettings().then( data => setSettings( data ) )
  }, []);

  useEffect(() => {
    fetchLogFiles()
    .then( data => setFiles( data ) )
  }, [])

  const handleEnableLogging = async e => {
    const enabled = e.target.checked
    await updateSettings( { "enable_logging": enabled } )
    setSettings( prev => ( { ...prev, enable_logging: enabled } ) )
  }

  return (
    <div className="wrapper-content">
      <section>
        <div className="top-title">
          Logs
        </div>
        <div className="top-title__subtitle">
          Application Logs
        </div>
      </section>

      <section className="settings">
        <div className="block">
          <div className="block__item">
            <div className="settings__title">settings</div>
            <div className="settings__item">
              <div className="checkbox-container">
                <input
                    id="logging"
                    type="checkbox"
                    className="custom-checkbox"
                    checked={ settings.enable_logging || false }
                    onChange={ handleEnableLogging }
                />
                <label htmlFor="logging">enable logging</label>
              </div>
            </div>
          </div>
        </div>
      </section>

      <section className="settings">
        <div className="block">
          <div className="block__item">
            <div className="settings__title">log files</div>
            {
              files.map(
                ( file, index ) => {
                  return (
                      <div key={ `log_${ index }` } className="settings__item">
                        <File
                            file={ file.file }
                            download={ file.download }
                            date={ file.mtime }
                            size={ file.size }
                        />
                      </div>
                  )
                }
              )
            }
          </div>
        </div>
      </section>
    </div>
  )
}
