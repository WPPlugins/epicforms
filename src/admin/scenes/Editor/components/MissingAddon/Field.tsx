import React from 'react'

export default function MissingAddonField( { component }: { component: string } ) {
  return (
    <div className="components-missing-addon">
      { `"${ component }" is provided by an add-on that is not active or needs updating. The form keeps its settings.` }
    </div>
  )
}
