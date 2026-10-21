import React from 'react'

// Deliberately renders no inputs: the component's stored JSON is never edited
// while the add-on that owns it is inactive or outdated.
export default function MissingAddonSettings( { component }: { component: string } ) {
  return (
    <div className="components-panel__section components-missing-addon">
      { `"${ component }" is provided by an add-on that is not active or needs updating. The form keeps its settings.` }
    </div>
  )
}
