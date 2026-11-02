import type { ComponentType } from 'react'

// Props core hands a pinned part's Header in the editor (drawn above the
// canvas, on every step, outside the draggable grid).
export interface PinnedHeaderProps {
  item: any                             // this pinned component's own data
  form: any                             // the form being edited
  step: number                          // the step shown on the canvas
  setStep: ( step: number ) => void
  openSettings: () => void              // opens this component's Settings in the sidebar
}

// Props core hands a pinned part's Header/Footer on the public form. Step
// state (step, setStep, stepCount) comes from useFormContext().
export interface PinnedRegionProps {
  item: any
  form: any
}

export interface EditorPart {
  category: 'fields' | 'actions'
  section: string                       // palette section title, e.g. 'Payments'
  label: string
  icon: ComponentType
  Field: ComponentType<any>             // canvas preview
  Settings: ComponentType<any>          // settings sidebar
  defaults: { properties: Record<string, unknown>, layout?: Record<string, unknown> }
  maxPerForm?: number
  exclusiveGroup?: string               // at most one component per group per form
  validate?: ( form: unknown ) => string | null   // non-null blocks Publish with that message
  pinned?: boolean                      // added to form.pinned (outside the step grid), not to the current step
  Header?: ComponentType<PinnedHeaderProps>   // a pinned part's bar above the editor canvas
  Footer?: ComponentType<PinnedHeaderProps>   // a pinned part's bar below the editor canvas
  onRemove?: ( form: any, item: any ) => any   // a pinned part's Delete: the form to keep once it is gone (core then drops the item)
  Response?: ComponentType<any>         // dashboard: full response row
  Summary?: ComponentType<any>          // dashboard: submissions list cell
  Badge?: ComponentType<{ field: any, fields: Record<string, any> }>   // dashboard: submission card badge (e.g. amount paid); return null to hide
}

export interface BotLock {
  show: boolean
  score: number
  threshold: number
}

export interface SubmitContext {
  submissionToken: string
}

export interface PublicPart {
  Field?: ComponentType<any>
  Action?: unknown
  initialValue?: unknown                // react-hook-form default for this component
  recordsPendingValues?: boolean        // value holds server-recorded items (uploads)
  beforeSubmit?: ( form: unknown, setLock: ( lock: BotLock ) => void, ctx: SubmitContext ) => void | Promise<void>
  afterSuccess?: ( form: unknown, action: unknown ) => boolean   // true = handled (e.g. redirected)
  Header?: ComponentType<PinnedRegionProps>   // a pinned part, drawn above the current step's fields
  Footer?: ComponentType<PinnedRegionProps>   // a pinned part, drawn below the current step's fields
  hidden?: ( form: unknown, values: Record<string, unknown> ) => Iterable<string>   // ids (fields, actions) to hide for these values; core unions every add-on's. Core 1.1.0+
}

export interface AdminPage {
  path: string
  title: string
  Component: ComponentType<any>
}

export interface AdminSettingsSection {
  id: string
  title: string
  Component: ComponentType<any>
}

// Props core hands an editor panel. One panel is open at a time, and opening
// one closes the Fields/Actions/Settings sidebar (and vice versa).
export interface EditorPanelProps {
  isOpen: boolean
  open: () => void
  close: () => void
  form: any                             // the form being edited
  replaceForm: ( form: any ) => void    // swaps in a whole form; the edited form keeps its id
}

// A panel docked to the right of the form editor. The component renders both
// its own launcher (shown while closed) and the panel itself.
export interface EditorPanel {
  id: string
  Component: ComponentType<EditorPanelProps>
}

// Props core hands a field action: an entry in a canvas field's three-dots
// menu, drawn after Delete and Duplicate. Core 1.1.0+.
export interface FieldActionProps {
  id: string                            // the field whose menu this is
  component: string                     // that field's component name
  form: any                             // the form being edited
  step: number                          // the step shown on the canvas
  replaceForm: ( form: any ) => void    // swaps in a whole form; the edited form keeps its id
  selectField: ( id: string, step: number ) => void   // shows that step and opens the field's Settings
}

// One or more `constructor__dots-link` entries for every field's menu. Render
// null to add nothing for a given field.
export interface FieldAction {
  id: string
  Component: ComponentType<FieldActionProps>
}

// Props core hands a component-settings section: drawn at the bottom of every
// field's and action's Settings panel. Core 1.1.0+.
export interface ComponentSettingsProps {
  item: any                             // the field or action whose Settings are open
  kind: 'field' | 'action'
  form: any                             // the form being edited
  replaceForm: ( form: any ) => void    // swaps in a whole form; the edited form keeps its id
}

export interface ComponentSettingsSection {
  id: string
  Component: ComponentType<ComponentSettingsProps>
}

// Props core hands a field badge: a small marker drawn at a canvas field's
// top-left corner. Core 1.1.0+.
export interface FieldBadgeProps {
  id: string                            // the field the badge belongs to
  form: any                             // the form being edited
}

// Render null to draw nothing for a given field.
export interface FieldBadge {
  id: string
  Component: ComponentType<FieldBadgeProps>
}

export interface AdminParts {
  headerItems?: ComponentType<any>[]
  settingsSections?: AdminSettingsSection[]
  pages?: AdminPage[]
  editorPanels?: EditorPanel[]
  fieldActions?: FieldAction[]
  componentSettings?: ComponentSettingsSection[]
  fieldBadges?: FieldBadge[]
}

export interface RegisteredAddon {
  name: string
  component: PublicPart
  editor?: Record<string, EditorPart>   // keyed by component name
  admin?: AdminParts
}
