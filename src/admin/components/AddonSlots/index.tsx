import { Fragment } from 'react'
import { useParams } from 'react-router'

import PluginsLoader from '@epicformbuilder/common/services/PluginsLoader'
import type { EditorPanelProps } from '@epicformbuilder/common/types/addon'
import ErrorBoundary from './ErrorBoundary'

// Renders every add-on-contributed header item as a <li className="navbar__item">,
// each isolated in its own error boundary so one throwing add-on never blanks
// the rest of the header.
export function AddonHeaderItems(): JSX.Element {
  return (
    <Fragment>
      { PluginsLoader.adminParts().flatMap( ( part, partIndex ) =>
        ( part.headerItems ?? [] ).map( ( Item, itemIndex ) => (
          <li className="navbar__item" key={ `${ partIndex }-${ itemIndex }` }>
            <ErrorBoundary>
              <Item />
            </ErrorBoundary>
          </li>
        ) )
      ) }
    </Fragment>
  )
}

// Renders every add-on-contributed settings section, appended after core's
// own settings blocks, using the same block__item / settings__item markup.
export function AddonSettingsSections(): JSX.Element {
  return (
    <Fragment>
      { PluginsLoader.adminParts().flatMap( ( part, partIndex ) =>
        ( part.settingsSections ?? [] ).map( ( { id, title, Component } ) => (
          <div className="block__item" key={ `${ partIndex }-${ id }` }>
            <div className="settings__item">
              <div className="settings__title" style={ { marginBottom: 12 } }>
                { title }
              </div>
              <ErrorBoundary>
                <Component />
              </ErrorBoundary>
            </div>
          </div>
        ) )
      ) }
    </Fragment>
  )
}

// Renders the add-on page registered for the current #/addon/:path route,
// or a not-found note when no add-on claims that path.
export function AddonPage(): JSX.Element {
  const { path } = useParams()
  const page = path ? PluginsLoader.adminPage( path ) : null

  if ( ! page ) {
    return <p>Add-on page not found.</p>
  }

  const { Component } = page

  return (
    <section className="settings">
      <div className="block">
        <div className="block__item">
          { /* key={ path } remounts the boundary on navigation, so an error
               caught on one add-on page doesn't stick around once the route
               moves to a different (working) page. */ }
          <ErrorBoundary key={ path }>
            <Component />
          </ErrorBoundary>
        </div>
      </div>
    </section>
  )
}

type AddonEditorPanelsProps = Omit<EditorPanelProps, 'isOpen' | 'open' | 'close'> & {
  openPanel: string | null
  setOpenPanel: ( key: string | null ) => void
}

// Renders every add-on-contributed editor panel. Each draws its own launcher
// and panel; the editor tracks which one (if any) is open. Panels are keyed by
// part index + id, so two add-ons that pick the same id stay independent.
export function AddonEditorPanels( { openPanel, setOpenPanel, form, replaceForm }: AddonEditorPanelsProps ): JSX.Element {
  return (
    <Fragment>
      { PluginsLoader.adminParts().flatMap( ( part, partIndex ) =>
        ( part.editorPanels ?? [] ).map( ( { id, Component } ) => {
          const key = `${ partIndex }-${ id }`
          return (
            <ErrorBoundary key={ key }>
              <Component
                isOpen={ openPanel === key }
                open={ () => setOpenPanel( key ) }
                close={ () => setOpenPanel( null ) }
                form={ form }
                replaceForm={ replaceForm }
              />
            </ErrorBoundary>
          )
        } )
      ) }
    </Fragment>
  )
}
