import { combineReducers } from 'redux'

import {
  RESPONSE_LOAD_ERROR,
  RESPONSE_LOAD_SUCCESS,
  REQUEST_LOAD,
  RESPONSE_SAVE_SUCCESS,
  RESPONSE_PUBLISH_SUCCESS,
  REQUEST_PUBLISH,
  REQUEST_SAVE,
  RESPONSE_SAVE_ERROR,
  RESPONSE_PUBLISH_ERROR
} from './form/actions'

import { reducer as dataFormReducer } from './form/reducer'

import { MARK_FORM_CHANGED } from './actions'

export const FAILED = 0
export const SUCCEEDED = 1
export const IN_PROGRESS = 2
export const NOT_SET = 3

export const SAVE = 0
export const SAVING = 1
export const FAILED_SAVING = 2
export const PUBLISH = 3
export const PUBLISHING = 4
export const FAILED_PUBLISHING = 5
export const PUBLISHED = 6

const progress = { loading: IN_PROGRESS, savingAndPublishing: PUBLISH }
const progressReducer = (state = progress, action) => {
  switch (action.type) {

    case REQUEST_LOAD:
      return Object.assign({}, state, { loading: IN_PROGRESS })
    /* The server says whether the stored draft differs from the live form */
    case RESPONSE_LOAD_SUCCESS:
      return Object.assign({}, state, { loading: SUCCEEDED, savingAndPublishing: action.unpublishedChanges ? PUBLISH : PUBLISHED })
    case RESPONSE_LOAD_ERROR:
      return Object.assign({}, state, { loading: FAILED })

    case MARK_FORM_CHANGED:
      return Object.assign({}, state, { savingAndPublishing: SAVE })

    case REQUEST_SAVE:
      return Object.assign({}, state, { savingAndPublishing: SAVING })
    /* Still SAVE when a request succeeds means the form was edited while it was in flight: that edit isn't stored yet */
    case RESPONSE_SAVE_SUCCESS:
      return SAVE === state.savingAndPublishing ? state : Object.assign({}, state, { savingAndPublishing: PUBLISH })
    case RESPONSE_SAVE_ERROR:
      return Object.assign({}, state, { savingAndPublishing: FAILED_SAVING })

    case REQUEST_PUBLISH:
      return Object.assign({}, state, { savingAndPublishing: PUBLISHING })
    case RESPONSE_PUBLISH_SUCCESS:
      return SAVE === state.savingAndPublishing ? state : Object.assign({}, state, { savingAndPublishing: PUBLISHED })
    case RESPONSE_PUBLISH_ERROR:
      return Object.assign({}, state, { savingAndPublishing: FAILED_PUBLISHING })

    default:
      return state
  }
}

const dataReducer = combineReducers({
  form: dataFormReducer
})

export const reducer = combineReducers({
  progress: progressReducer,
  data: dataReducer,
})
