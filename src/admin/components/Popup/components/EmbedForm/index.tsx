import React, { useState } from 'react'

import CloseSVG from '../../../../images/close.svg?react'
import usePopup from '@epicformbuilder/admin/hooks/Popup'

const STORAGE_KEY = 'epicforms_hide_embed_popup'

export default function EmbedForm() {
  const { popup, closePopup } = usePopup<'embed-form'>()
  const [ copied, setCopied ] = useState( false )
  const [ dontShow, setDontShow ] = useState( false )

  const uid = popup.type === 'embed-form' ? popup.uid : ''
  const published = popup.type === 'embed-form' ? popup.published : false
  const shortcode = `[epicforms id="${uid}"]`

  function handleCopy() {
    navigator.clipboard.writeText( shortcode )
    setCopied( true )
    setTimeout( () => setCopied( false ), 2000 )
  }

  function handleClose() {
    if ( dontShow ) {
      localStorage.setItem( STORAGE_KEY, '1' )
    }
    closePopup()
  }

  const styles = {
    popup: {
      maxWidth: 460,
      background: '#fff',
      color: '#334155',
      borderRadius: 12,
      padding: '2rem',
    } as React.CSSProperties,
    iconCircle: {
      width: 56,
      height: 56,
      borderRadius: '50%',
      display: 'inline-flex',
      alignItems: 'center',
      justifyContent: 'center',
    } as React.CSSProperties,
    title: {
      textAlign: 'center',
      fontSize: 20,
      fontWeight: 600,
      color: '#1e293b',
      margin: '0 0 0.25rem',
    } as React.CSSProperties,
    subtitle: {
      textAlign: 'center',
      color: '#64748b',
      fontSize: 14,
      margin: '0 0 1.5rem',
      lineHeight: 1.5,
    } as React.CSSProperties,
    section: {
      marginBottom: '1.25rem',
    } as React.CSSProperties,
    sectionLabel: {
      fontSize: 12,
      fontWeight: 600,
      color: '#64748b',
      textTransform: 'uppercase',
      letterSpacing: '0.05em',
      margin: '0 0 8px',
    } as React.CSSProperties,
    shortcodeRow: {
      display: 'flex',
      gap: 8,
      alignItems: 'center',
    } as React.CSSProperties,
    code: {
      flex: 1,
      padding: '10px 14px',
      border: '1px solid #e2e8f0',
      borderRadius: 8,
      fontSize: 13,
      fontFamily: 'SFMono-Regular, Menlo, monospace',
      background: '#f8fafc',
      color: '#334155',
      cursor: 'pointer',
      userSelect: 'all' as const,
      overflow: 'hidden',
      textOverflow: 'ellipsis',
      whiteSpace: 'nowrap',
    } as React.CSSProperties,
    copyBtn: {
      padding: '10px 18px',
      border: 'none',
      borderRadius: 8,
      fontSize: 13,
      fontWeight: 500,
      cursor: 'pointer',
      color: '#fff',
      transition: 'all 0.2s',
      whiteSpace: 'nowrap',
      minWidth: 72,
    } as React.CSSProperties,
    step: {
      display: 'flex',
      alignItems: 'flex-start',
      gap: 10,
      marginBottom: 6,
    } as React.CSSProperties,
    stepNumber: {
      flexShrink: 0,
      width: 20,
      height: 20,
      borderRadius: '50%',
      background: '#f1f5f9',
      color: '#64748b',
      fontSize: 11,
      fontWeight: 600,
      display: 'flex',
      alignItems: 'center',
      justifyContent: 'center',
      marginTop: 1,
    } as React.CSSProperties,
    stepText: {
      color: '#475569',
      fontSize: 13,
      lineHeight: 1.5,
      margin: 0,
    } as React.CSSProperties,
    divider: {
      borderTop: '1px solid #f1f5f9',
      margin: '1.25rem 0',
    } as React.CSSProperties,
    footer: {
      display: 'flex',
      alignItems: 'center',
      justifyContent: 'space-between',
    } as React.CSSProperties,
    checkLabel: {
      display: 'flex',
      alignItems: 'center',
      gap: 6,
      fontSize: 12,
      color: '#94a3b8',
      cursor: 'pointer',
    } as React.CSSProperties,
    doneBtn: {
      padding: '9px 24px',
      border: 'none',
      borderRadius: 8,
      fontSize: 13,
      fontWeight: 500,
      cursor: 'pointer',
      background: '#3b82f6',
      color: '#fff',
      transition: 'all 0.15s',
    } as React.CSSProperties,
  }

  if ( ! published ) {
    return (
      <div className="popup popup_embed-form show-popup" style={ styles.popup }>
        <div className="popup__close" onClick={ closePopup }>
          <CloseSVG/>
        </div>

        <div style={{ textAlign: 'center', marginBottom: '1.25rem' }}>
          <div style={{ ...styles.iconCircle, background: '#fefce8' }}>
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#eab308" strokeWidth="2.5" strokeLinecap="round" strokeLinejoin="round">
              <circle cx="12" cy="12" r="10" />
              <line x1="12" y1="8" x2="12" y2="12" />
              <line x1="12" y1="16" x2="12.01" y2="16" />
            </svg>
          </div>
        </div>

        <h3 style={ styles.title }>Publish First</h3>
        <p style={{ ...styles.subtitle, marginBottom: '1.25rem' }}>
          This form needs to be published before it can be embedded on your site. Open the form in the editor and click <strong>Publish</strong>.
        </p>

        <div style={{ textAlign: 'center' }}>
          <button type="button" onClick={ closePopup } style={ styles.doneBtn }>
            OK
          </button>
        </div>
      </div>
    )
  }

  return (
    <div className="popup popup_embed-form show-popup" style={ styles.popup }>
      <div className="popup__close" onClick={ handleClose }>
        <CloseSVG/>
      </div>

      <div style={{ textAlign: 'center', marginBottom: '1.25rem' }}>
        <div style={{ ...styles.iconCircle, background: '#f0fdf4' }}>
          <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#22c55e" strokeWidth="2.5" strokeLinecap="round" strokeLinejoin="round">
            <polyline points="20 6 9 17 4 12" />
          </svg>
        </div>
      </div>

      <h3 style={ styles.title }>Form Published</h3>
      <p style={ styles.subtitle }>Your form is live. Here's how to add it to your site.</p>

      <div style={ styles.section }>
        <p style={ styles.sectionLabel }>Shortcode</p>
        <div style={ styles.shortcodeRow }>
          <code style={ styles.code } onClick={ handleCopy }>
            { shortcode }
          </code>
          <button
            type="button"
            onClick={ handleCopy }
            style={{ ...styles.copyBtn, background: copied ? '#22c55e' : '#3b82f6' }}
          >
            { copied ? 'Copied!' : 'Copy' }
          </button>
        </div>
        <p style={{ color: '#94a3b8', fontSize: 12, margin: '6px 0 0', lineHeight: 1.5 }}>
          Paste into any page, post, or widget area.
        </p>
      </div>

      <div style={ styles.section }>
        <p style={ styles.sectionLabel }>Gutenberg Block</p>
        <div style={ styles.step }>
          <span style={ styles.stepNumber }>1</span>
          <p style={ styles.stepText }>Open any page in the block editor</p>
        </div>
        <div style={ styles.step }>
          <span style={ styles.stepNumber }>2</span>
          <p style={ styles.stepText }>Click <strong>+</strong> to add a block, search for <strong>Epic Forms</strong></p>
        </div>
        <div style={ styles.step }>
          <span style={ styles.stepNumber }>3</span>
          <p style={ styles.stepText }>Select your form from the dropdown</p>
        </div>
      </div>

      <div style={{ ...styles.section, marginBottom: 0 }}>
        <p style={ styles.sectionLabel }>Elementor Widget</p>
        <div style={ styles.step }>
          <span style={ styles.stepNumber }>1</span>
          <p style={ styles.stepText }>Edit a page with Elementor</p>
        </div>
        <div style={ styles.step }>
          <span style={ styles.stepNumber }>2</span>
          <p style={ styles.stepText }>Drag the <strong>Epic Forms</strong> widget onto the page</p>
        </div>
        <div style={ styles.step }>
          <span style={ styles.stepNumber }>3</span>
          <p style={ styles.stepText }>Choose your form from the settings panel</p>
        </div>
      </div>

      <div style={ styles.divider } />

      <div style={ styles.footer }>
        <label style={ styles.checkLabel }>
          <input
            type="checkbox"
            checked={ dontShow }
            onChange={ e => setDontShow( e.target.checked ) }
            style={{ accentColor: '#3b82f6' }}
          />
          Don't show again
        </label>
        <button type="button" onClick={ handleClose } style={ styles.doneBtn }>
          Got it
        </button>
      </div>
    </div>
  )
}
