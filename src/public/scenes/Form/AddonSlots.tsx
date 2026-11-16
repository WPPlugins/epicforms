import { Component, Fragment, type ComponentType, type ReactNode } from 'react'

import PluginsLoader from '@epicformbuilder/common/services/PluginsLoader'
import type { FormSlotProps, PublicPart } from '@epicformbuilder/common/types/addon'

type SlotName = 'AboveForm' | 'BelowForm' | 'BesideSubmit'

interface BoundaryState {
  hasError: boolean
}

// Isolates one add-on's part so a crash in it never takes down the form:
// the part just disappears, the rest of the form carries on.
class PartBoundary extends Component<{ children: ReactNode }, BoundaryState> {
  state: BoundaryState = { hasError: false }

  static getDerivedStateFromError(): BoundaryState {
    return { hasError: true }
  }

  componentDidCatch( error: Error ) {
    console.error( 'EpicForms: add-on part failed', error )
  }

  render() {
    return this.state.hasError ? null : this.props.children
  }
}

// One public slot: renders that part of every add-on that defines it, each in
// its own error boundary, in registration order. Each part gets the form and
// whether it is an editor preview.
function slot( name: SlotName ): ComponentType<{ form: any, preview?: boolean }> {
  function AddonSlot( { form, preview = false }: { form: any, preview?: boolean } ) {
    return (
      <Fragment>
        { PluginsLoader.publicParts().map( ( [ addon, part ]: [ string, PublicPart ] ) => {
          const Part = part?.[ name ]
          return Part ? <PartBoundary key={ addon }><Part form={ form } preview={ preview } /></PartBoundary> : null
        } ) }
      </Fragment>
    )
  }
  AddonSlot.displayName = `AddonSlot(${ name })`
  return AddonSlot
}

export const AboveForm = slot( 'AboveForm' )
export const BelowForm = slot( 'BelowForm' )
export const BesideSubmit = slot( 'BesideSubmit' )
