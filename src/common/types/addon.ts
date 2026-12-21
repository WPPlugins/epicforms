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
// state (step, setStep, stepCount) comes from useFormContext(), as does
// closeForm( closed ) (core 1.3.0+), which swaps the form for the Closed message.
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
  warn?: ( form: unknown ) => string[] | string | null   // advice shown above the editor; never blocks Publish. Core 1.4.0+.
  pinned?: boolean                      // added to form.pinned (outside the step grid), not to the current step
  Header?: ComponentType<PinnedHeaderProps>   // a pinned part's bar above the editor canvas
  Footer?: ComponentType<PinnedHeaderProps>   // a pinned part's bar below the editor canvas
  onRemove?: ( form: any, item: any ) => any   // a pinned part's Delete: the form to keep once it is gone (core then drops the item)
  /* A pinned part that splits the form into steps: move field `id` to step `to`, before field `before` there (null: at the end).
     Returns the new form, or null where the field can't go. Core's form outline calls it while a row is dragged. Core 1.5.0+. */
  moveFieldToStep?: ( form: any, id: string, to: number, before: string | null ) => any | null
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

// What core hands PublicPart.afterSuccess (core 1.2.0+): `tracked` settles
// once the conversion tracking calls have had their chance to send (under a
// second, never rejects). Wait for it before leaving the page.
export interface AfterSuccessContext {
  tracked: Promise<void>
}

// A payment's amount for conversion tracking (core 1.2.0+): `value` in the
// currency's main unit (49.99, not 4999), `currency` an ISO 4217 code.
export interface ConversionMoney {
  value: number
  currency: string
}

// What an add-on's PublicPart.startingState may hand core (core 1.3.0+).
// `values` are answers by field id, in the JSON shape a submission sends
// (ids the form doesn't have, and answers not shaped like the field's
// default, are ignored); `step` is the step to open on (ignored unless
// 0 <= step < the step count).
export interface StartingState {
  values?: Record<string, unknown>
  step?: number
}

// What core hands PublicPart.startingState (core 1.3.0+): `preview` is true
// when the form is drawn in the block editor or the Elementor editor, never on
// a live page.
export interface StartingStateContext {
  preview: boolean
}

// What core hands PublicPart.onFormChange (core 1.3.0+): the step shown,
// what changed (the answers, or the step), the signed token the form's next
// submission will be sent with, and whether the form is an editor preview.
export interface FormChangeContext {
  step: number
  reason: 'values' | 'step'
  submissionToken: string
  preview: boolean
}

// What core hands the BesideSubmit / AboveForm / BelowForm parts (core 1.3.0+).
export interface FormSlotProps {
  form: any
  preview: boolean                      // true in the block editor and the Elementor editor
}

// What core hands PublicPart.onSent (core 1.3.0+).
export interface SentContext {
  submissionToken: string               // the token the send that just succeeded used (not the fresh one the next send gets)
  preview: boolean                      // true in the block editor and the Elementor editor
}

export interface PublicPart {
  Field?: ComponentType<any>
  Action?: unknown
  initialValue?: unknown                // react-hook-form default for this component
  recordsPendingValues?: boolean        // value holds server-recorded items (uploads)
  beforeSubmit?: ( form: unknown, setLock: ( lock: BotLock ) => void, ctx: SubmitContext ) => void | Promise<void>
  afterSuccess?: ( form: unknown, action: unknown, ctx: AfterSuccessContext ) => boolean   // true = handled (e.g. redirected)
  onSent?: ( form: unknown, ctx: SentContext ) => void   // called once per successful send, for every add-on that defines it (afterSuccess runs once per action), before afterSuccess and core's reset; a throw is logged and ignored. Core 1.3.0+
  conversionValue?: ( value: unknown, field: any, form: unknown ) => ConversionMoney | null | undefined   // the amount a sent field paid, for conversion tracking. Core 1.2.0+
  Header?: ComponentType<PinnedRegionProps>   // a pinned part, drawn above the current step's fields
  Footer?: ComponentType<PinnedRegionProps>   // a pinned part, drawn below the current step's fields
  hidden?: ( form: unknown, values: Record<string, unknown> ) => Iterable<string>   // ids (fields, actions) to hide for these values; core unions every add-on's. Core 1.1.0+
  startingState?: ( form: unknown, ctx: StartingStateContext ) => StartingState | null | Promise<StartingState | null>   // answers and step the form opens with; core awaits every add-on (5 s each; a throw or timeout counts as null) before showing the form, and later add-ons win. Core 1.3.0+
  onFormChange?: ( form: unknown, values: Record<string, unknown>, ctx: FormChangeContext ) => void   // called on every change of the answers and of the step; a throw is logged and ignored. Core 1.3.0+
  BesideSubmit?: ComponentType<FormSlotProps>   // rendered for every form inside core's Submit, next to the button (render null to add nothing). Also reachable as useFormContext().BesideSubmit. Core 1.3.0+
  AboveForm?: ComponentType<FormSlotProps>   // rendered for every form, above the <form> (render null to add nothing). Core 1.3.0+
  BelowForm?: ComponentType<FormSlotProps>   // rendered for every form, below the <form> (render null to add nothing). Core 1.3.0+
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
  // Core 1.5.0+: the editor top bar's place for panel launchers. Portal the
  // launcher there (fall back to document.body when it's absent).
  launcherTarget?: HTMLElement | null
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

// One or more entries (`<a>` or `<button>`, an inline `<svg>` first as the
// icon) for a canvas field's menus: the toolbar's More menu and the
// right-click menu. Render null to add nothing for a given field.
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

// Props core hands a form settings section: drawn at the end of the editor's
// General tab, under its title. Core 1.3.0+.
export interface FormSettingsProps {
  form: any                             // the form being edited
  settings: unknown                     // this section's saved settings: form.addons[ id ] (undefined until first written)
  update: ( value: unknown ) => void    // replaces form.addons[ id ]
}

// An add-on's own form-level settings. `id` is the add-on's name and the key
// the settings are saved under in the form's `addons`. Core keeps them
// through save and publish, never reads them, and never sends them to the
// public form (the server's `epicforms_public_form` filter does that).
export interface FormSettingsSection {
  id: string
  title: string
  Component: ComponentType<FormSettingsProps>
  validate?: ( form: any ) => string | null   // non-null blocks Publish with that message
  warn?: ( form: any ) => string[] | string | null   // advice shown above the editor; never blocks Publish. Core 1.4.0+.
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

// Props core hands a file storage backend's settings: drawn in a File field's
// Settings, under Storage, while the field uses that backend. Core 1.2.0+.
export interface FileStorageSettingsProps {
  field: any                            // the File field (its `storageSettings` belong to the backend)
  form: any                             // the form being edited
  update: ( settings: Record<string, unknown> ) => void   // replaces the field's `storageSettings`
}

// The editor side of a storage backend an add-on registered on the server
// (`epicforms_file_storage_backends`); `id` is the backend's id. Core 1.2.0+.
export interface FileStoragePart {
  id: string
  Settings?: ComponentType<FileStorageSettingsProps>
  validate?: ( field: any, form: any ) => string | null   // non-null blocks Publish with that message
}

// Lookups core hands an AI operation while it applies one reply's operations.
// The model numbers steps, fields and actions as the form was before the
// reply, so later operations can't shift what an earlier number meant.
// Core 1.2.0+.
export interface AIOperationContext {
  step: ( index: unknown ) => number | null                     // a step number as the model read it -> its index now
  fieldId: ( step: unknown, index: unknown ) => string | null   // a field as the model read it -> its id
  actionId: ( index: unknown ) => string | null                 // an action as the model read it -> its id
  locate: ( id: string ) => { step: number, index: number } | null   // where a field is now
  newStep: <T extends object>( step: T ) => T                   // tags a step an operation adds, so later operations can name it: new steps are numbered after the form's own, in the order added
  warn: ( message: string ) => void                             // something the user should hear about
}

export type AIOperationResult = { form: any, done: string } | { error: string }

// An edit operation the AI Assistant may send, declared on the server in the
// `epicforms_ai_catalog` filter (operations); this is how the editor applies
// it. `apply` returns the changed form (never mutate the one it gets) or why
// it can't. Core 1.2.0+.
export interface AIOperation {
  name: string
  apply: ( form: any, op: Record<string, unknown>, ctx: AIOperationContext ) => AIOperationResult
}

// Props core hands an entry action: a control on one entry's page in the
// dashboard, drawn next to Mark as spam / Not spam. Core 1.2.0+.
export interface EntryActionProps {
  uid: string                           // the entry (submission) uid
  form: { title: string }               // the form it belongs to
  createdUTC: number | null             // when it arrived, seconds since the epoch
  spam: { reason: string } | null       // non-null while the entry is in the spam folder
}

// Render null to add nothing for a given entry.
export interface EntryAction {
  id: string
  Component: ComponentType<EntryActionProps>
}

// What core passes each header item (since 1.3.0): the dashboard's current
// route, e.g. '/settings' or '/addon/account'.
export interface HeaderItemProps {
  pathname?: string
}

// What core hands an entries folder's Component: the form's uid (null on the
// all-forms list, for a folder with `allForms`; core 1.7.0+), and
// `refreshCount()`, which re-reads the folder's count for its tab (call it
// after deleting or moving entries). Core 1.3.0+.
export interface EntryFolderProps {
  formId: string | null
  refreshCount: () => void
}

// A folder (tab) an add-on adds to one form's entries screen, after Spam.
// `label` is the tab's text (a non-empty string, or the folder is ignored);
// core appends the count as "label (count)" once `count( formId )` resolves
// to a number (a rejection, a throw or a non-number leaves the label alone).
// Selecting the tab (or opening `#/form/<id>/responses?folder=<id>`) draws
// `Component` in place of the entries list. `id` must differ from 'inbox'
// and 'spam'; a repeated id is ignored. Core 1.3.0+.
// `allForms: true` (core 1.7.0+) also puts the folder on the Dashboard's
// all-forms list, where `count` and `Component` get `formId: null`, meaning
// all of the current owner's forms; its rows should then show each entry's
// form name.
export interface EntryFolder {
  id: string
  label: string
  count?: ( formId: string | null ) => Promise<number>
  Component: ComponentType<EntryFolderProps>
  allForms?: boolean
}

/** A tile on the Templates screen; clicking it creates a form from the PHP filter `epicforms_form_template` with `id` as the alias. */
export interface FormTemplateTile {
  id: string
  title: string
  description: string
  tags: string[]
  icon?: string
}

export interface AdminParts {
  headerItems?: ComponentType<HeaderItemProps>[]
  settingsSections?: AdminSettingsSection[]
  pages?: AdminPage[]
  editorPanels?: EditorPanel[]
  fieldActions?: FieldAction[]
  componentSettings?: ComponentSettingsSection[]
  fieldBadges?: FieldBadge[]
  fileStorages?: FileStoragePart[]
  aiOperations?: AIOperation[]
  entryActions?: EntryAction[]
  formSettings?: FormSettingsSection[]
  entryFolders?: EntryFolder[]
  /** Extra tiles on the Templates screen, after the built-in ones; built-in ids cannot be replaced. Core 1.7.0+. */
  formTemplates?: FormTemplateTile[]
  /**
   * Called instead of opening the "available with the … add-on" note when
   * someone activates a locked add-on tile in the editor's palette (the first
   * add-on that registers one handles every tile). Core 1.5.0+.
   */
  upgrade?: ( request: UpgradeRequest ) => void
}

/** Which locked add-on tile was activated: the catalog's add-on slug and the tile's label. */
export interface UpgradeRequest {
  addon: string
  label: string
}

export interface RegisteredAddon {
  name: string
  component: PublicPart
  editor?: Record<string, EditorPart>   // keyed by component name
  admin?: AdminParts
}
