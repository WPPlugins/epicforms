import {
  CLOSE_LEFT_PANEL,
  CLOSE_RIGHT_PANEL,
  OPEN_LEFT_PANEL,
  OPEN_RIGHT_PANEL,
  OPEN_SETTINGS_FOR_ACTION
} from './actions'

const PANEL_OPEN = 2
const PANEL_CLOSE = 1
const PANEL_CLOSED = 0

const initialState = {
  panelState: [PANEL_CLOSED, PANEL_CLOSED],
  settingsActionId: null
}

export const reducer = (state = initialState, action) => {
  switch (action.type) {
    case OPEN_LEFT_PANEL:
      return Object.assign({}, state, { panelState: [PANEL_OPEN, PANEL_CLOSED], settingsActionId: null })
    case OPEN_RIGHT_PANEL:
    case OPEN_SETTINGS_FOR_ACTION:
      return Object.assign({}, state, {
        panelState: [PANEL_CLOSED, PANEL_OPEN],
        settingsActionId: action.id
      })
    case CLOSE_LEFT_PANEL:
      return Object.assign({}, state, { panelState: [PANEL_CLOSE, PANEL_CLOSED] })
    case CLOSE_RIGHT_PANEL:
      return Object.assign({}, state, { panelState: [PANEL_CLOSED, PANEL_CLOSE], settingsActionId: null })
    default:
      return state
  }
}

/* SELECTORS */

/**
 * Returns the class name for main form builder container
 * @param store - Redux store
 */
export const getContainerClassName = store => store.panelState.reduce((result, item, index) => {
  return 0 === index
    ? (PANEL_OPEN === item ? 'left-sidebar-open' : (PANEL_CLOSE === item ? 'left-sidebar-close' : result))
    : (PANEL_OPEN === item ? 'right-sidebar-open' : (PANEL_CLOSE === item ? 'right-sidebar-close' : result))
}, '')

/**
 * Returns boolean if left panel is opened
 * @param store - Redux store
 */
export const isLeftPanelOpened = store => PANEL_OPEN === store.panelState[0]

export const isRightPanelOpened = store => PANEL_OPEN === store.panelState[1]