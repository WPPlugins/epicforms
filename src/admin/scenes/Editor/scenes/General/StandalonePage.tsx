import React, { useEffect, useRef, useState } from 'react'
// @ts-ignore: plain JS module
import { fetchFormPage, enableFormPage, updateFormPage, disableFormPage } from '../../../../services/api'
import { downloadQrCode } from '../../../../services/qrCode'
import { EXPLANATION, copyToClipboard, editorHint, qrFileName, requestErrorMessage, toFormPage, type FormPage } from './formPage'

const FAILED = 'Something went wrong. Please try again.'

function Switch( { id, checked, disabled, onChange, children }: {
  id: string
  checked: boolean
  disabled?: boolean
  onChange: ( checked: boolean ) => void
  children: React.ReactNode
} ) {
  return (
    <div className="general-tracking__switch">
      <label className="switch" htmlFor={ id }>
        <input id={ id } type="checkbox" checked={ checked } disabled={ disabled } onChange={ e => onChange( e.target.checked ) }/>
        <div className="slider round"/>
      </label>
      <label className="general-tracking__label" htmlFor={ id }>{ children }</label>
    </div>
  )
}

/* The "Standalone page" section of the General tab: an unlisted page on the
   site that shows only this form, with its link and a QR code to share. */
export default function StandalonePage( { formId }: { formId: string } ) {
  const [ page, setPage ] = useState<FormPage | null>( null )
  const [ busy, setBusy ] = useState( false )
  const [ error, setError ] = useState( '' )
  const [ copied, setCopied ] = useState( false )
  const [ slug, setSlug ] = useState( '' )
  const copiedTimer = useRef<ReturnType<typeof setTimeout>>()

  /* Runs a request, and adopts its answer only when it is a valid FormPage;
     otherwise it shows a short error (the server's own, for a 400 such as an
     invalid link ending) and keeps the previous state. */
  function run( request: () => Promise<unknown>, onFail?: () => void ) {
    let message = FAILED
    setBusy( true )
    setError( '' )
    return request()
      .then( data => {
        const next = toFormPage( data )
        if ( next === null ) {
          message = requestErrorMessage( data ) ?? FAILED
          throw new Error( 'Unexpected response' )
        }
        setPage( next )
        if ( next.enabled ) {
          setSlug( next.slug )
        }
      } )
      .catch( () => {
        setError( message )
        onFail?.()
      } )
      .finally( () => setBusy( false ) )
  }

  useEffect( () => {
    let live = true
    fetchFormPage( formId )
      .then( ( data: unknown ) => {
        const next = toFormPage( data )
        if ( ! live ) {
          return
        }
        if ( next === null ) {
          setError( FAILED )
          return
        }
        setPage( next )
        if ( next.enabled ) {
          setSlug( next.slug )
        }
      } )
      .catch( () => live && setError( FAILED ) )
    return () => {
      live = false
      clearTimeout( copiedTimer.current )
    }
  }, [ formId ] )

  const enabled = page !== null && page.enabled

  function toggle( on: boolean ) {
    run( () => on ? enableFormPage( formId ) : disableFormPage( formId ) )
  }

  function saveSlug() {
    if ( page === null || ! page.enabled || slug === page.slug ) {
      return
    }
    run(
      () => updateFormPage( formId, { slug } ),
      () => setSlug( page.slug )
    )
  }

  function copyLink() {
    if ( page === null || ! page.enabled ) {
      return
    }
    copyToClipboard( page.link ).then( done => {
      if ( ! done ) {
        return
      }
      setCopied( true )
      clearTimeout( copiedTimer.current )
      copiedTimer.current = setTimeout( () => setCopied( false ), 2000 )
    } )
  }

  function downloadQr() {
    if ( page === null || ! page.enabled ) {
      return
    }
    setError( '' )
    downloadQrCode( page.link, qrFileName( page.slug ) ).catch( () => setError( FAILED ) )
  }

  return (
    <>
      <div className="constructor__component-title">
        Standalone page
      </div>
      <div className="constructor__component-description">
        Give this form its own page on your site, with a link and a QR code you can share.
      </div>

      <Switch id="standalone-page-enabled" checked={ enabled } disabled={ busy || page === null } onChange={ toggle }>
        Share this form on its own page
      </Switch>

      { page !== null && page.enabled && (
        <div className="general-page">
          <a className="general-page__link" href={ page.link } target="_blank" rel="noopener">{ page.link }</a>
          <div className="general-page__buttons">
            <button type="button" className="general-page__button" onClick={ copyLink }>
              { copied ? 'Copied!' : 'Copy link' }
            </button>
            <button type="button" className="general-page__button" onClick={ downloadQr }>
              Download QR code
            </button>
            <button type="button" className="general-page__button" onClick={ () => window.open( page.editUrl, '_blank' ) }>
              Customise page
            </button>
          </div>
          <div className="constructor__component-description">
            { editorHint( page.editor ) }
          </div>

          <div className="constructor__component-title">
            <label htmlFor="standalone-page-slug">Link ending</label>
          </div>
          <input
            id="standalone-page-slug"
            type="text"
            className="input-default input-default_light"
            value={ slug }
            disabled={ busy }
            onChange={ e => setSlug( e.target.value ) }
            onBlur={ saveSlug }
          />

          <Switch
            id="standalone-page-indexing"
            checked={ page.allowIndexing }
            disabled={ busy }
            onChange={ allowIndexing => run( () => updateFormPage( formId, { allowIndexing } ) ) }
          >
            Allow search engines to index this page
          </Switch>
        </div>
      ) }

      { error && <span className="input-error general-tracking__error">{ error }</span> }

      <details className="general-page__details">
        <summary>How the standalone page works</summary>
        { EXPLANATION.map( ( paragraph, i ) => (
          <div key={ i } className="constructor__component-description">{ paragraph }</div>
        ) ) }
      </details>
    </>
  )
}
