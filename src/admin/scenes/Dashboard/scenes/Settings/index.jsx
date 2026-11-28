import React, { useState, useEffect } from 'react'

import { updateSettings, fetchSettings } from '../../../../services/api'
import { AddonSettingsSections } from '../../../../components/AddonSlots'
import SpamCheckSettings from './SpamCheckSettings'
import { featureEnabled } from '../../../../services/features'

const EMBED_POPUP_KEY = 'epicforms_hide_embed_popup'

export default function Settings () {

  const [hideEmbedPopup, setHideEmbedPopup] = useState(
    localStorage.getItem( EMBED_POPUP_KEY ) === '1'
  )

  const [showMadeBy, setShowMadeBy] = useState(
    window?.__EPICFORMBUILDER__?.__USER__?.show_made_by ?? false
  )
  const [saving, setSaving] = useState(false)

  const [deleteDataOnUninstall, setDeleteDataOnUninstall] = useState(false)
  const [settingsLoaded, setSettingsLoaded] = useState(false)
  const [savingDeleteData, setSavingDeleteData] = useState(false)

  // On unless switched off: absent from the stored settings means on.
  const [honeypot, setHoneypot] = useState(true)
  const [savingHoneypot, setSavingHoneypot] = useState(false)

  // The site's spam check keys (never the secret), once the settings are read.
  const [spamCheck, setSpamCheck] = useState(null)

  useEffect(() => {
    fetchSettings().then(data => {
      setDeleteDataOnUninstall(data?.delete_data_on_uninstall === true)
      setHoneypot(data?.honeypot !== false)
      setSpamCheck(data?.spam_check ?? null)
      setSettingsLoaded(true)
    }).catch(() => {})
  }, [])

  function handleHoneypotChange(e) {
    const value = e.target.checked
    const previous = honeypot
    setHoneypot(value)
    setSavingHoneypot(true)
    updateSettings({ honeypot: value })
      .then(response => {
        if (!response?.result) setHoneypot(previous)
        setSavingHoneypot(false)
      })
      .catch(() => {
        setHoneypot(previous)
        setSavingHoneypot(false)
      })
  }

  function handleMadeByChange(e) {
    const value = e.target.checked
    setShowMadeBy(value)
    setSaving(true)
    updateSettings({ show_made_by: value })
      .then(() => setSaving(false))
      .catch(() => setSaving(false))
  }

  function handleDeleteDataChange(e) {
    const value = e.target.checked
    const previous = deleteDataOnUninstall
    setDeleteDataOnUninstall(value)
    setSavingDeleteData(true)
    updateSettings({ delete_data_on_uninstall: value })
      .then(() => setSavingDeleteData(false))
      .catch(() => {
        // Never leave the box showing a state the server did not accept —
        // this one decides whether the data survives an uninstall.
        setDeleteDataOnUninstall(previous)
        setSavingDeleteData(false)
      })
  }

  return (
    <div className="wrapper-content">
      <section>
        <div className="top-title">
          Settings
        </div>
      </section>

      <section className="settings">
        <div className="block">
          <div className="block__item">
            <div className="settings__item">
              <div className="settings__title" style={{ marginBottom: 12 }}>
                Publish popup
              </div>
              <div>
                <label style={{ display: 'flex', alignItems: 'center', gap: 8, cursor: 'pointer', fontSize: 14 }}>
                  <input
                    type="checkbox"
                    checked={ ! hideEmbedPopup }
                    onChange={ e => {
                      const show = e.target.checked
                      if ( show ) {
                        localStorage.removeItem( EMBED_POPUP_KEY )
                      } else {
                        localStorage.setItem( EMBED_POPUP_KEY, '1' )
                      }
                      setHideEmbedPopup( ! show )
                    }}
                    style={{ accentColor: '#3b82f6' }}
                  />
                  Show embed instructions after publishing a form
                </label>
              </div>
            </div>
          </div>

          { featureEnabled( 'madeBySetting' ) && (
            <div className="block__item">
              <div className="settings__item">
                <div className="settings__title" style={{ marginBottom: 12 }}>
                  Branding
                </div>
                <div>
                  <label style={{
                    display: 'flex',
                    alignItems: 'center',
                    gap: 8,
                    cursor: 'pointer',
                    fontSize: 14,
                  }}>
                    <input
                      type="checkbox"
                      checked={ showMadeBy }
                      onChange={ handleMadeByChange }
                      disabled={ saving }
                      style={{ accentColor: '#3b82f6' }}
                    />
                    Show "Made with Epic Forms" badge on forms
                  </label>
                </div>
              </div>
            </div>
          ) }

          <div className="block__item">
            <div className="settings__item">
              <div className="settings__title" style={{ marginBottom: 12 }}>
                Spam protection
              </div>
              <div>
                <label style={{ display: 'flex', alignItems: 'center', gap: 8, cursor: 'pointer', fontSize: 14 }}>
                  <input
                    type="checkbox"
                    checked={ honeypot }
                    onChange={ handleHoneypotChange }
                    disabled={ ! settingsLoaded || savingHoneypot }
                    style={{ accentColor: '#3b82f6' }}
                  />
                  Catch spam bots with a hidden field on every form
                </label>
                <div style={{ fontSize: 12, color: '#94a3b8', marginTop: 4, marginLeft: 24 }}>
                  Visitors never see this field. Bots that fill it in go to the Spam folder. Separately, a
                  submission sent within 2 seconds of the form loading always goes there too. Nothing is
                  thrown away: spam stays in the Spam folder of your submissions for 30 days, and you can
                  mark any of it Not spam.
                </div>
                { settingsLoaded && <SpamCheckSettings saved={ spamCheck } /> }
              </div>
            </div>
          </div>

          <div className="block__item">
            <div className="settings__item">
              <div className="settings__title" style={{ marginBottom: 12 }}>
                Data
              </div>
              <div>
                <label style={{ display: 'flex', alignItems: 'center', gap: 8, cursor: 'pointer', fontSize: 14 }}>
                  <input
                    type="checkbox"
                    checked={ deleteDataOnUninstall }
                    onChange={ handleDeleteDataChange }
                    disabled={ ! settingsLoaded || savingDeleteData }
                    style={{ accentColor: '#3b82f6' }}
                  />
                  Delete all Epic Forms data when the plugin is deleted
                </label>
                <div style={{ fontSize: 12, color: '#94a3b8', marginTop: 4, marginLeft: 24 }}>
                  { deleteDataOnUninstall ? (
                    <span style={{ color: '#ef4444' }}>
                      Deleting the plugin will permanently remove every form, submission,
                      statistic, export and uploaded file. This cannot be undone.
                    </span>
                  ) : (
                    'Your forms and submissions are kept when the plugin is deleted, so reinstalling restores them.'
                  )}
                  { ' ' }
                  Deactivating the plugin never removes anything.
                </div>
              </div>
            </div>
          </div>

          <AddonSettingsSections />
        </div>
      </section>
    </div>
  )
}
