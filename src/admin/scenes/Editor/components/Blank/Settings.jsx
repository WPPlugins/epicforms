import React from 'react'
import { SettingsTab, HelpCenter } from '@epicformbuilder/admin/editor/components'

export default function Blank ({ id }) {

  const tabs = {
    help: true
  }

  return (
    <div className="tabs">

      {/*<SettingsTab*/}
      {/*  id="blank-settings-help"*/}
      {/*  label="help center"*/}
      {/*  checked={ tabs.help }*/}
      {/*>*/}
      {/*  <HelpCenter component="blank" />*/}
      {/*</SettingsTab>*/}

    </div>
  )
}