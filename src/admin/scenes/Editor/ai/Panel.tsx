import React, { useCallback, useEffect, useRef, useState } from 'react'
import { createPortal } from 'react-dom'

import type { EditorPanelProps } from '@epicformbuilder/common/types/addon'
import { chat, fetchStatus, type ChatMessage, type Provider, type Status } from './api'
import { applyReply } from './build'
import { formatReply } from './format'
import './panel.css'

// The AI Assistant, docked beside the form editor. It talks to the AI
// service the site owner connected (WordPress 7.0's AI Client with their own
// key, or a service an add-on provides); every reply that changes the form
// goes through build.ts before replaceForm() hands it to the editor, which
// then autosaves it as usual.

interface Message {
  role: 'user' | 'assistant' | 'error'
  content: string
}

const PROVIDER_KEY = 'epicforms.ai.provider'

const SUGGESTIONS = [
  { title: 'Create a contact form', desc: 'Name, email, phone & message', prompt: 'Create a contact form with name, email, phone and message' },
  { title: 'Describe current form', desc: 'Review existing fields', prompt: 'What fields does my form have?' },
  { title: 'Add fields to form', desc: 'Email, phone & more', prompt: 'Add an email field and a phone field' },
  { title: 'Email me each entry', desc: 'Notification & confirmation', prompt: 'Email me each new entry, and send the person a confirmation email' },
]

const Sparkles = ( { size }: { size: number } ) => (
  <svg width={ size } height={ size } viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
    <path d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09zM18.259 8.715L18 9.75l-.259-1.035a3.375 3.375 0 00-2.455-2.456L14.25 6l1.036-.259a3.375 3.375 0 002.455-2.456L18 2.25l.259 1.035a3.375 3.375 0 002.455 2.456L21.75 6l-1.036.259a3.375 3.375 0 00-2.455 2.456zM16.894 20.567L16.5 21.75l-.394-1.183a2.25 2.25 0 00-1.423-1.423L13.5 18.75l1.183-.394a2.25 2.25 0 001.423-1.423l.394-1.183.394 1.183a2.25 2.25 0 001.423 1.423l1.183.394-1.183.394a2.25 2.25 0 00-1.423 1.423z"/>
  </svg>
)

const remembered = (): string | null => {
  try {
    return window.localStorage.getItem( PROVIDER_KEY )
  } catch {
    return null
  }
}

const remember = ( id: string ): void => {
  try {
    window.localStorage.setItem( PROVIDER_KEY, id )
  } catch {
    // Private mode or blocked storage: the choice lasts until the page reloads.
  }
}

/** The provider to use: the remembered one while it is ready, else the server's default. */
export function chosenProvider( status: Status, picked: string | null ): Provider | null {
  const ready = status.providers.filter( p => p.ready )
  return ready.find( p => p.id === picked ) ?? ready.find( p => p.id === status.provider ) ?? ready[ 0 ] ?? null
}

const ProviderLink = ( { link }: { link: Provider['link'] } ) => {
  if ( ! link ) return null
  const external = /^https?:/i.test( link.url ) && ! link.url.startsWith( window.location.origin )
  return <a href={ link.url } { ...( external ? { target: '_blank', rel: 'noopener noreferrer' } : {} ) }>{ link.label }</a>
}

export default function Panel( { isOpen, open, close, form, replaceForm, launcherTarget = null }: EditorPanelProps ): JSX.Element {
  const [ messages, setMessages ] = useState<Message[]>( [] )
  const [ input, setInput ] = useState( '' )
  const [ busy, setBusy ] = useState( false )
  const [ status, setStatus ] = useState<Status | null>( null )
  const [ loadError, setLoadError ] = useState<string | null>( null )
  const [ picked, setPicked ] = useState<string | null>( remembered )
  const endRef = useRef<HTMLDivElement>( null )
  const inputRef = useRef<HTMLTextAreaElement>( null )

  const load = useCallback( () => {
    setLoadError( null )
    return fetchStatus()
      .then( setStatus )
      .catch( ( error: unknown ) => setLoadError( error instanceof Error ? error.message : 'The AI Assistant couldn’t be loaded.' ) )
  }, [] )

  // Loaded whenever the panel opens (not on every editor load): the owner may have connected a service meanwhile.
  useEffect( () => {
    if ( isOpen ) load()
  }, [ isOpen, load ] )

  useEffect( () => {
    endRef.current?.scrollIntoView?.( { behavior: 'smooth' } )
  }, [ messages, busy ] )

  useEffect( () => {
    if ( ! isOpen ) return
    const timer = setTimeout( () => inputRef.current?.focus(), 350 ) // after the slide-in
    return () => clearTimeout( timer )
  }, [ isOpen ] )

  // The input is disabled while the assistant answers, which drops its focus: give it back.
  useEffect( () => {
    if ( isOpen && ! busy ) inputRef.current?.focus()
  }, [ isOpen, busy ] )

  const provider = status ? chosenProvider( status, picked ) : null

  const send = useCallback( async () => {
    const prompt = input.trim()
    if ( ! prompt || busy || ! status ) return

    const history: ChatMessage[] = [
      ...messages.filter( ( m ): m is Message & ChatMessage => 'error' !== m.role ),
      { role: 'user', content: prompt },
    ]

    setInput( '' )
    setMessages( prev => [ ...prev, { role: 'user', content: prompt } ] )
    setBusy( true )

    try {
      const reply = await chat( history, form, provider?.id ?? null )
      const { form: next, warnings } = applyReply( form, reply, status.components )
      if ( next ) replaceForm( next )

      const text = reply.message || ( next ? ( 'form' === reply.type ? 'Form created.' : 'Form updated.' ) : '' )
      setMessages( prev => [
        ...prev,
        ...( text ? [ { role: 'assistant' as const, content: text } ] : [] ),
        ...( warnings.length ? [ { role: 'error' as const, content: `Heads up: ${ warnings.join( ' ' ) }` } ] : [] ),
      ] )
    } catch ( error ) {
      setMessages( prev => [ ...prev, { role: 'error', content: error instanceof Error && error.message ? error.message : 'Something went wrong. Please try again.' } ] )
    } finally {
      setBusy( false )
      // A balance or a connection may have changed.
      load()
    }
  }, [ input, busy, messages, form, replaceForm, status, provider, load ] )

  const onKeyDown = ( e: React.KeyboardEvent ) => {
    if ( 'Enter' === e.key && ! e.shiftKey ) {
      e.preventDefault()
      send()
    }
  }

  const pick = ( id: string ) => {
    setPicked( id )
    remember( id )
  }

  const launcher = ! isOpen ? createPortal(
    <button type="button" className="ai-toggle-btn" onClick={ open } title="AI Assistant">
      <Sparkles size={ 18 } />
      <span>AI</span>
    </button>,
    launcherTarget ?? document.body
  ) : null

  const setup = ( list: Provider[] ) => (
    <div className="ai-panel__setup">
      <div className="ai-panel__setup-icon"><Sparkles size={ 40 } /></div>
      <p className="ai-panel__setup-title">Connect an AI service</p>
      <p className="ai-panel__setup-text">The AI Assistant builds and edits forms from a description. It needs an AI service to answer.</p>
      <div className="ai-panel__setup-options">
        { list.map( p => (
          <div className="ai-panel__setup-option" key={ p.id }>
            <p className="ai-panel__setup-option-title">{ p.label }</p>
            { p.note && <p className="ai-panel__setup-text">{ p.note }</p> }
            { p.link && (
              <a className="ai-panel__setup-link" href={ p.link.url } { ...( /^https?:/i.test( p.link.url ) && ! p.link.url.startsWith( window.location.origin ) ? { target: '_blank', rel: 'noopener noreferrer' } : {} ) }>
                { p.link.label }
              </a>
            ) }
          </div>
        ) ) }
      </div>
    </div>
  )

  const chatBody = () => (
    <>
      <div className="ai-panel__messages">
        { 0 === messages.length && (
          <div className="ai-panel__welcome">
            <div className="ai-panel__welcome-icon"><Sparkles size={ 32 } /></div>
            <p className="ai-panel__welcome-title">How to use the AI Assistant</p>
            <ul className="ai-panel__welcome-tips">
              <li>Describe the form you need in plain language</li>
              <li>Ask to add, remove or change specific fields</li>
              <li>Ask questions about your current form</li>
              <li>Use Shift+Enter for a new line</li>
            </ul>
          </div>
        ) }

        { messages.map( ( msg, i ) => (
          <div key={ i } className={ `ai-panel__message ai-panel__message--${ msg.role }` }>
            { 'assistant' === msg.role
              ? <div className="ai-panel__message-content" dangerouslySetInnerHTML={ { __html: formatReply( msg.content ) } } />
              : <div className="ai-panel__message-content">{ msg.content }</div> }
          </div>
        ) ) }

        { busy && (
          <div className="ai-panel__message ai-panel__message--assistant">
            <div className="ai-panel__message-content ai-panel__message--loading">
              Thinking<span className="ai-panel__dots"><span>.</span><span>.</span><span>.</span></span>
            </div>
          </div>
        ) }

        <div ref={ endRef } />
      </div>

      <div className="ai-panel__input-area">
        { 0 === messages.length && (
          <div className="ai-panel__suggestions">
            { SUGGESTIONS.map( s => (
              <button type="button" key={ s.title } onClick={ () => setInput( s.prompt ) }>
                <span className="ai-panel__suggestion-text">
                  <span className="ai-panel__suggestion-title">{ s.title }</span>
                  <span className="ai-panel__suggestion-desc">{ s.desc }</span>
                </span>
              </button>
            ) ) }
          </div>
        ) }
        <div className="ai-panel__input-row">
          <textarea
            ref={ inputRef }
            className="ai-panel__input"
            value={ input }
            onChange={ e => setInput( e.target.value ) }
            onKeyDown={ onKeyDown }
            placeholder="Ask a question or describe a form..."
            aria-label="Message the AI Assistant"
            rows={ 1 }
            disabled={ busy }
          />
          <button type="button" className="ai-panel__send" onClick={ send } disabled={ ! input.trim() || busy } aria-label="Send">
            { busy ? <span className="ai-panel__spinner" /> : (
              <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M2.01 21L23 12 2.01 3 2 10l15 2-15 2z"/></svg>
            ) }
          </button>
        </div>
        <p className="ai-panel__disclaimer">AI can get things wrong. Review the form before you publish it. Your request and this form are sent to { provider?.label ?? 'the AI service' }.</p>
      </div>
    </>
  )

  const body = () => {
    if ( loadError && ! status ) {
      return (
        <div className="ai-panel__setup">
          <p className="ai-panel__setup-text">{ loadError }</p>
          <button type="button" className="ai-panel__setup-link" onClick={ load }>Try again</button>
        </div>
      )
    }
    if ( ! status ) return <div className="ai-panel__setup"><p className="ai-panel__setup-text">Loading…</p></div>
    return provider ? chatBody() : setup( status.providers )
  }

  const ready = status?.providers.filter( p => p.ready ) ?? []

  return (
    <>
      { launcher }
      <div className={ `ai-panel${ isOpen ? ' ai-panel--open' : '' }` } aria-hidden={ ! isOpen }>
        <div className="ai-panel__header">
          <span className="ai-panel__title">AI Assistant</span>
          <button type="button" className="ai-panel__close" onClick={ close } aria-label="Close the AI Assistant">
            <svg width="14" height="14" viewBox="0 0 14 14" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" aria-hidden="true">
              <line x1="1" y1="1" x2="13" y2="13"/><line x1="13" y1="1" x2="1" y2="13"/>
            </svg>
          </button>
        </div>
        { provider && (
          <div className="ai-panel__provider">
            { ready.length > 1 ? (
              <select value={ provider.id } onChange={ e => pick( e.target.value ) } aria-label="AI service" disabled={ busy }>
                { ready.map( p => <option key={ p.id } value={ p.id }>{ p.label }</option> ) }
              </select>
            ) : <strong>{ provider.label }</strong> }
            { provider.note && <span className="ai-panel__provider-note">{ provider.note }</span> }
            <ProviderLink link={ provider.link } />
          </div>
        ) }
        { body() }
      </div>
    </>
  )
}
