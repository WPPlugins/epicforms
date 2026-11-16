import { createReducer } from '@reduxjs/toolkit'
import {
  RESPONSE_LOAD_ERROR,
  RESPONSE_LOAD_SUCCESS,
  REQUEST_LOAD,

  REQUEST_SEND,
  RESPONSE_SEND_SUCCESS,
  RESPONSE_SEND_ERROR,
  RESET_SEND,
  RESET_RESULT,

  SET_VALUE
} from './actions'

/* Only a plain object of strings is kept as the success messages. */
const isMessageMap = messages => null !== messages && 'object' === typeof messages && ! Array.isArray(messages)
    && Object.values(messages).every(text => 'string' === typeof text)

export const FAILED = 1
export const SUCCEEDED = 0
export const IN_PROGRESS = 2
export const IDLE = 3

/**
 * `sending` tracks the request itself — it gates the submit button, the payment
 * fields and the duplicate-submission guard, and returns to IDLE as soon as the
 * form is re-armed for the next submission. `result` tracks the outcome the
 * visitor is being shown, and outlives that reset so the success / failure
 * message stays on screen until a new submission starts.
 */
export const reducer = createReducer(
    {
        loading: IN_PROGRESS,
        sending: IDLE,
        result: IDLE,
        form: {},
        submission: {},
        submissionToken: '',
        /* The server's rejection reason for the current `result`, so the
           visitor sees why a submission failed rather than a generic
           default. Cleared on the next attempt along with `result`. */
        errorMessage: '',
        errorStatus: null,
        errorCode: '',
        errorData: null,
        /* Why the form takes no entries right now (see ./closed), or null.
           For a visitor `form` is empty then; in an editor preview both are set. */
        closed: null,
        /* The server's filled-in success messages (action id => text) for
           the current `result`, shown instead of their #tag templates. */
        messages: {},
    },
    builder => {
        builder

            // Loading form.
            .addCase(REQUEST_LOAD, (state, action) => {
                state.loading = IN_PROGRESS
            })
            .addCase(RESPONSE_LOAD_SUCCESS, (state, action) => {
                state.loading = SUCCEEDED
                state.form = action.form
                state.submissionToken = action.submissionToken
                state.closed = action.closed ?? null
            })
            .addCase(RESPONSE_LOAD_ERROR, (state, action) => {
                state.loading = FAILED
            })

            // Sending form.
            .addCase(REQUEST_SEND, (state, action) => {
                state.sending = IN_PROGRESS
                state.result = IDLE
                state.errorMessage = ''
                state.errorStatus = null
                state.errorCode = ''
                state.errorData = null
                state.messages = {}
            })
            .addCase(RESPONSE_SEND_SUCCESS, (state, action) => {
                state.sending = SUCCEEDED
                state.result = SUCCEEDED
                state.messages = isMessageMap(action.messages) ? action.messages : {}
            })
            .addCase(RESPONSE_SEND_ERROR, (state, action) => {
                state.sending = FAILED
                state.result = FAILED
                state.errorMessage = action.message || ''
                state.errorStatus = action.status ?? null
                state.errorCode = action.code || ''
                state.errorData = action.data ?? null
            })
            /* Re-arms the form for the next submission. `result` is deliberately
               left alone so the message the visitor just got stays visible. */
            .addCase(RESET_SEND, (state, action) => {
                state.sending = IDLE
            })
            /* Dismisses the shown outcome so the message clears on a timer
               rather than lingering until the next submission. */
            .addCase(RESET_RESULT, (state, action) => {
                state.result = IDLE
                state.errorMessage = ''
                state.errorStatus = null
                state.errorCode = ''
                state.errorData = null
                state.messages = {}
            })

            // Setting value.
            .addCase(SET_VALUE, (state, action) => {
                state.submission[action.id] = action.value
            })
    }
)
