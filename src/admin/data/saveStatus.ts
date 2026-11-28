import {
  SAVE,
  SAVING,
  FAILED_SAVING,
  PUBLISH,
  PUBLISHING,
  FAILED_PUBLISHING,
  PUBLISHED,
} from './reducer'

export interface SaveStatus {
  /** The top bar's button text: the next step for the form, or what it is busy with. */
  button: string
  /** What a click on the button does; null while it is disabled. */
  action: 'save' | 'publish' | null
  /** Shown beside the button only when the last request failed. */
  error: string | null
}

const STATES: Record<number, SaveStatus> = {
  [ SAVE ]: { button: 'Save', action: 'save', error: null },
  [ SAVING ]: { button: 'Saving…', action: null, error: null },
  [ FAILED_SAVING ]: { button: 'Save', action: 'save', error: 'Couldn’t save' },
  [ PUBLISH ]: { button: 'Publish', action: 'publish', error: null },
  [ PUBLISHING ]: { button: 'Publishing…', action: null, error: null },
  [ FAILED_PUBLISHING ]: { button: 'Publish', action: 'publish', error: 'Couldn’t publish' },
  [ PUBLISHED ]: { button: 'Published', action: null, error: null },
}

/**
 * The editor's save button for a `savingAndPublishing` state: Save while an
 * edit isn't stored yet (autosave clicks it for you after a few seconds),
 * then Publish. `blocked` (a misconfigured form) only stops publishing: a
 * draft can always be saved.
 */
export function saveStatus ( status: number, blocked: boolean ): SaveStatus {
  const state = STATES[ status ] ?? STATES[ PUBLISHED ]
  return blocked && 'publish' === state.action
    ? { ...state, action: null }
    : { ...state }
}
