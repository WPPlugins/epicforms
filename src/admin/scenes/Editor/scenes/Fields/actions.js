export const OPEN_LEFT_PANEL = 'scenes/Builder/scenes/FormFields/OPEN_LEFT_PANEL'
export const openLeftPanel = payload => ({ type: OPEN_LEFT_PANEL, payload })

export const CLOSE_LEFT_PANEL = 'scenes/Builder/scenes/FormFields/CLOSE_LEFT_PANEL'
export const closeLeftPanel = payload => ({ type: CLOSE_LEFT_PANEL, payload })

export const OPEN_RIGHT_PANEL = 'scenes/Builder/scenes/FormFields/OPEN_RIGHT_PANEL'
/**
 * @param id - Unique Component ID
 */
export const openRightPanel = id => ({ type: OPEN_RIGHT_PANEL, id })

export const CLOSE_RIGHT_PANEL = 'scenes/Builder/scenes/FormFields/CLOSE_RIGHT_PANEL'
export const closeRightPanel = payload => ({ type: CLOSE_RIGHT_PANEL, payload })

export const OPEN_SETTINGS_FOR_COMPONENT = 'scenes/Builder/scenes/FormFields/OPEN_SETTINGS_FOR_COMPONENT'
export const openSettingsForComponent = id => ({ type: OPEN_SETTINGS_FOR_COMPONENT, id })

export const CHANGE_STEP = 'scenes/Builder/scenes/FormFields/CHANGE_STEP'
export const changeStep = step => ({ type: CHANGE_STEP, step })