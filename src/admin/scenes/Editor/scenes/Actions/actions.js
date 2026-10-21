export const OPEN_LEFT_PANEL = 'scenes/Builder/scenes/Actions/OPEN_LEFT_PANEL'
export const openLeftPanel = payload => ({ type: OPEN_LEFT_PANEL, payload })

export const CLOSE_LEFT_PANEL = 'scenes/Builder/scenes/Actions/CLOSE_LEFT_PANEL'
export const closeLeftPanel = payload => ({ type: CLOSE_LEFT_PANEL, payload })

export const OPEN_RIGHT_PANEL = 'scenes/Builder/scenes/Actions/OPEN_RIGHT_PANEL'
/**
 * @param id - Unique Component ID
 */
export const openRightPanel = id => ({ type: OPEN_RIGHT_PANEL, id })

export const CLOSE_RIGHT_PANEL = 'scenes/Builder/scenes/Actions/CLOSE_RIGHT_PANEL'
export const closeRightPanel = payload => ({ type: CLOSE_RIGHT_PANEL, payload })

export const OPEN_SETTINGS_FOR_ACTION = 'scenes/Builder/scenes/Actions/OPEN_SETTINGS_FOR_ACTION'
export const openSettingsForAction = id => ({ type: OPEN_SETTINGS_FOR_ACTION, id })