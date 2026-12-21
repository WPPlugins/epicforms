import { Fragment } from 'react'
import { useLocation, useParams } from 'react-router'

import PluginsLoader from '@epicformbuilder/common/services/PluginsLoader'
import type { ComponentSettingsProps, EditorPanelProps, EntryActionProps, EntryFolder, FieldActionProps, FieldBadgeProps } from '@epicformbuilder/common/types/addon'
import ErrorBoundary from './ErrorBoundary'
import { Panel, PanelHead } from '../Kit'
import { addonFormSettings } from './formSettings'

// Renders every add-on-contributed header item as a <li className="navbar__item">,
// each isolated in its own error boundary so one throwing add-on never blanks
// the rest of the header. Each item gets the dashboard's current route as
// `pathname` (e.g. '/settings', '/addon/account') and is drawn again on every
// navigation, so it can underline itself like core's own links do, and stop
// when the visitor moves on to Settings or Logs.
export function AddonHeaderItems(): JSX.Element {
  const { pathname } = useLocation()

  return (
    <Fragment>
      { PluginsLoader.adminParts().flatMap( ( part, partIndex ) =>
        ( part.headerItems ?? [] ).map( ( Item, itemIndex ) => (
          <li className="navbar__item" key={ `${ partIndex }-${ itemIndex }` }>
            <ErrorBoundary>
              <Item pathname={ pathname } />
            </ErrorBoundary>
          </li>
        ) )
      ) }
    </Fragment>
  )
}

// Renders every add-on-contributed settings section, appended after core's
// own Settings panels: a kit panel headed by the section's title.
export function AddonSettingsSections(): JSX.Element {
  return (
    <Fragment>
      { PluginsLoader.adminParts().flatMap( ( part, partIndex ) =>
        ( part.settingsSections ?? [] ).map( ( { id, title, Component } ) => (
          <Panel key={ `${ partIndex }-${ id }` }>
            <PanelHead title={ title } />
            <div className="ef-settings__body">
              <ErrorBoundary>
                <Component />
              </ErrorBoundary>
            </div>
          </Panel>
        ) )
      ) }
    </Fragment>
  )
}

// Renders the add-on page registered for the current #/addon/:path route,
// or a not-found note when no add-on claims that path. The page draws its
// own frame (the admin kit's `epicforms-kit admin-page`), like core's pages.
export function AddonPage(): JSX.Element {
  const { path } = useParams()
  const page = path ? PluginsLoader.adminPage( path ) : null

  if ( ! page ) {
    return <p>Add-on page not found.</p>
  }

  const { Component } = page

  // key={ path } remounts the boundary on navigation, so an error caught on
  // one add-on page doesn't stick around once the route moves to a different
  // (working) page.
  return (
    <ErrorBoundary key={ path }>
      <Component />
    </ErrorBoundary>
  )
}

type AddonEditorPanelsProps = Omit<EditorPanelProps, 'isOpen' | 'open' | 'close'> & {
  openPanel: string | null
  setOpenPanel: ( key: string | null ) => void
}

// Renders every add-on-contributed editor panel. Each draws its own launcher
// and panel; the editor tracks which one (if any) is open. Panels are keyed by
// part index + id, so two add-ons that pick the same id stay independent.
export function AddonEditorPanels( { openPanel, setOpenPanel, form, replaceForm, launcherTarget = null }: AddonEditorPanelsProps ): JSX.Element {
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
                launcherTarget={ launcherTarget }
              />
            </ErrorBoundary>
          )
        } )
      ) }
    </Fragment>
  )
}

// Renders every add-on-contributed entry for one field's three-dots menu,
// each in its own error boundary so a throwing entry leaves Delete and
// Duplicate working.
export function AddonFieldActions( props: FieldActionProps ): JSX.Element {
  return (
    <Fragment>
      { PluginsLoader.adminParts().flatMap( ( part, partIndex ) =>
        ( part.fieldActions ?? [] ).map( ( { id, Component } ) => (
          <ErrorBoundary key={ `${ partIndex }-${ id }` }>
            <Component { ...props } />
          </ErrorBoundary>
        ) )
      ) }
    </Fragment>
  )
}

// Renders every add-on-contributed section at the bottom of a field's or an
// action's Settings panel, each in its own error boundary.
export function AddonComponentSettings( props: ComponentSettingsProps ): JSX.Element {
  return (
    <Fragment>
      { PluginsLoader.adminParts().flatMap( ( part, partIndex ) =>
        ( part.componentSettings ?? [] ).map( ( { id, Component } ) => (
          <ErrorBoundary key={ `${ partIndex }-${ id }` }>
            <Component { ...props } />
          </ErrorBoundary>
        ) )
      ) }
    </Fragment>
  )
}

// Renders every add-on-contributed badge for one canvas field in a single
// strip on its left border, near the top. With no add-on badges it renders nothing, so
// the canvas is unchanged.
export function AddonFieldBadges( props: FieldBadgeProps ): JSX.Element | null {
  const badges = PluginsLoader.adminParts().flatMap( ( part, partIndex ) =>
    ( part.fieldBadges ?? [] ).map( ( { id, Component } ) => ( { key: `${ partIndex }-${ id }`, Component } ) )
  )

  if ( 0 === badges.length ) {
    return null
  }

  return (
    <div className="constructor__badges">
      { badges.map( ( { key, Component } ) => (
        <ErrorBoundary key={ key }>
          <Component { ...props } />
        </ErrorBoundary>
      ) ) }
    </div>
  )
}

// Renders every add-on-contributed control for one entry's page (a download
// button, say), each in its own error boundary.
export function AddonEntryActions( props: EntryActionProps ): JSX.Element {
  return (
    <Fragment>
      { PluginsLoader.adminParts().flatMap( ( part, partIndex ) =>
        ( part.entryActions ?? [] ).map( ( { id, Component } ) => (
          <ErrorBoundary key={ `${ partIndex }-${ id }` }>
            <Component { ...props } />
          </ErrorBoundary>
        ) )
      ) }
    </Fragment>
  )
}

type AddonFormSettingsProps = {
  form: any
  updateAddon: ( name: string, value: unknown ) => void
}

// Renders every add-on-contributed form settings section at the end of the
// General tab, each under its title and in its own error boundary. The
// section gets its own `form.addons[ id ]` and a way to replace it. A server
// that sends no add-on settings sends them as [], which counts as none. A
// section repeating an earlier id is ignored (see addonFormSettings).
export function AddonFormSettings( { form, updateAddon }: AddonFormSettingsProps ): JSX.Element | null {
  const sections = addonFormSettings().filter( section => section.Component )

  if ( 0 === sections.length ) {
    return null
  }

  const addons = form?.addons && ! Array.isArray( form.addons ) ? form.addons : {}

  return (
    <Fragment>
      { sections.map( ( { id, title, Component } ) => (
        /* A card of the General tab, like core's own sections (scenes/Editor/scenes/General) */
        <section key={ id } id={ `general-section-addon-${ id }` } className="general-card" aria-labelledby={ `general-section-addon-${ id }-title` }>
          <h2 id={ `general-section-addon-${ id }-title` } className="general-card__title">{ title }</h2>
          <ErrorBoundary>
            <Component form={ form } settings={ addons[ id ] } update={ value => updateAddon( id, value ) } />
          </ErrorBoundary>
        </section>
      ) ) }
    </Fragment>
  )
}

// Ids core's own entries folders use; an add-on folder can't take them.
const RESERVED_FOLDER_IDS = [ 'inbox', 'spam' ]

// Every add-on-contributed entries folder, in registration order. A folder
// that is malformed (no id, no Component, a label that isn't a non-empty
// string), reuses a core folder's id or repeats an earlier add-on's id is
// left out.
//
// `scope` 'all' (since 1.7.0) keeps only folders that declare `allForms: true`,
// for the all-forms list on the Dashboard.
export function addonEntryFolders( scope: 'form' | 'all' = 'form' ): EntryFolder[] {
  const seen = new Set<string>( RESERVED_FOLDER_IDS )

  const valid = PluginsLoader.adminParts().flatMap( part => part.entryFolders ?? [] ).filter( folder => {
    if ( ! folder || 'string' !== typeof folder.id || ! folder.id || ! folder.Component || seen.has( folder.id ) ) {
      return false
    }

    if ( 'string' !== typeof folder.label || '' === folder.label ) {
      return false
    }

    seen.add( folder.id )
    return true
  } )

  return 'all' === scope ? valid.filter( folder => true === folder.allForms ) : valid
}

// Resolves a folder's count for one form (or, with null, all forms) to a
// number, or null while it can't be known: no `count`, a throw, a rejection
// or something that isn't a number.
export function addonFolderCount( folder: EntryFolder, formId: string | null ): Promise<number | null> {
  try {
    return Promise.resolve( folder.count?.( formId ) )
      .then( n => ( 'number' === typeof n && Number.isFinite( n ) ? n : null ) )
      .catch( () => null )
  } catch {
    return Promise.resolve( null )
  }
}

// Draws one add-on entries folder in place of the entries list, in its own
// error boundary so a throwing folder never blanks the entries screen.
// `refreshCount` re-reads the folder's count for its tab.
export function AddonEntryFolder( { folder, formId, refreshCount }: { folder: EntryFolder, formId: string | null, refreshCount: () => void } ): JSX.Element {
  const { Component } = folder

  return (
    <ErrorBoundary key={ folder.id }>
      <Component formId={ formId } refreshCount={ refreshCount } />
    </ErrorBoundary>
  )
}
