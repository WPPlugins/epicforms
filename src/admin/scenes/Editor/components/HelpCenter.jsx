import React from 'react'
import HowToLink from './HowToLink'

export default function HelpCenter ({ component }) {
  return (
    <div className="component-settings__section-help">
      <HowToLink legal="how_to_use_data_tags" text="How to use Data Tags?" />
      <HowToLink legal="what_are_predefined_data_tags" text="What are predefined Data Tags?" />
    </div>
  )
}