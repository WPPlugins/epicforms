import React, { useState, useEffect } from 'react'

import { updateSettings, fetchSettings } from '../../../../services/api'
import { AddonSettingsSections } from '../../../../components/AddonSlots'
import SpamCheckSettings from './SpamCheckSettings'
import { featureEnabled } from '../../../../services/features'
import { TitleRow, Panel, PanelHead, Switch } from '../../../../components/Kit'
import './settings.scss'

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

  function handleHoneypotChange(value) {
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

  function handleMadeByChange(value) {
    setShowMadeBy(value)
    setSaving(true)
    updateSettings({ show_made_by: value })
      .then(() => setSaving(false))
      .catch(() => setSaving(false))
  }

  function handleDeleteDataChange(value) {
    const previous = deleteDataOnUninstall
    setDeleteDataOnUninstall(value)
    setSavingDeleteData(true)
    updateSettings({ delete_data_on_uninstall: value })
      .then(() => setSavingDeleteData(false))
      .catch(() => {
        // Never leave the switch showing a state the server did not accept —
        // this one decides whether the data survives an uninstall.
        setDeleteDataOnUninstall(previous)
        setSavingDeleteData(false)
      })
  }

  function handleEmbedPopupChange(show) {
    if ( show ) {
      localStorage.removeItem( EMBED_POPUP_KEY )
    } else {
      localStorage.setItem( EMBED_POPUP_KEY, '1' )
    }
    setHideEmbedPopup( ! show )
  }

  return (
    <div className="epicforms-kit admin-page ef-settings">
      <TitleRow title="Settings" />

      <Panel>
        <PanelHead title="Publish popup" />
        <div className="ef-settings__body">
          <Switch checked={ ! hideEmbedPopup } onChange={ handleEmbedPopupChange } label="Show embed instructions after publishing a form" />
        </div>
      </Panel>

      { featureEnabled( 'madeBySetting' ) && (
        <Panel>
          <PanelHead title="Branding" />
          <div className="ef-settings__body">
            <Switch checked={ showMadeBy } onChange={ handleMadeByChange } disabled={ saving } label={ 'Show "Made with Epic Forms" badge on forms' } />
          </div>
        </Panel>
      ) }

      <Panel>
        <PanelHead title="Spam protection" />
        <div className="ef-settings__body">
          <Switch
            checked={ honeypot }
            onChange={ handleHoneypotChange }
            disabled={ ! settingsLoaded || savingHoneypot }
            label="Catch spam bots with a hidden field on every form"
          />
          <p className="ef-settings__note">
            Visitors never see this field. Bots that fill it in go to the Spam folder. Separately, a
            submission sent within 2 seconds of the form loading always goes there too. Nothing is
            thrown away: spam stays in the Spam folder of your submissions for 30 days, and you can
            mark any of it Not spam.
          </p>
        </div>
      </Panel>

      <Panel>
        <PanelHead title="Spam check" />
        <div className="ef-settings__body">
          { settingsLoaded ? <SpamCheckSettings saved={ spamCheck } /> : <p className="ef-settings__note">Loading…</p> }
        </div>
      </Panel>

      <Panel>
        <PanelHead title="Data" />
        <div className="ef-settings__body">
          <Switch
            checked={ deleteDataOnUninstall }
            onChange={ handleDeleteDataChange }
            disabled={ ! settingsLoaded || savingDeleteData }
            label="Delete all Epic Forms data when the plugin is deleted"
          />
          <p className="ef-settings__note">
            { deleteDataOnUninstall ? (
              <span className="ef-settings__danger">
                Deleting the plugin will permanently remove every form, submission,
                statistic, export and uploaded file. This cannot be undone.
              </span>
            ) : (
              'Your forms and submissions are kept when the plugin is deleted, so reinstalling restores them.'
            )}
            { ' ' }
            Deactivating the plugin never removes anything.
          </p>
        </div>
      </Panel>

      <AddonSettingsSections />
    </div>
  )
}
