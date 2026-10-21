import React from 'react'

let components: Record<string, React.Component> = {}

export const getComponent = ( name: string ) => {
  return components[name]
}
