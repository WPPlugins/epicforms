import { fetchForm, sendSubmission } from '../services/api'
import { closedFromResponse, withoutClosed } from './closed'

export const REQUEST_LOAD = 'scenes/Form/REQUEST_LOAD'
export const requestLoad = id => ({ type: REQUEST_LOAD, id })

export const RESPONSE_LOAD_SUCCESS = 'scenes/Form/RESPONSE_LOAD_SUCCESS'
/**
 * @param closed  Why the form takes no entries right now (see ./closed), or
 *                null when it is open.
 */
export const receiveLoadSuccess = (form, submissionToken, closed = null) => ({ type: RESPONSE_LOAD_SUCCESS, form, submissionToken, closed })

export const RESPONSE_LOAD_ERROR = 'scenes/Form/RESPONSE_LOAD_ERROR'
export const receiveLoadError = id => ({ type: RESPONSE_LOAD_ERROR, id })

/**
 * @param id       Form uid.
 * @param preview  True in the block editor and the Elementor editor: the
 *                 server then sends the form of a closed form too, with the
 *                 reason for its owner.
 */
export const load = (id, preview = false) => {
  return dispatch => {
    dispatch( requestLoad( id ) )
    return fetchForm( id, { preview } )
      .then(
        response => response,
        error => dispatch( receiveLoadError( id ) )
      )
      .then(({ form, submission }) => {
          dispatch( receiveLoadSuccess( withoutClosed( form ), submission, closedFromResponse( form ) ) )
        }
      )
  }
}

export const REQUEST_SEND = 'scenes/Form/REQUEST_SEND'
export const requestSend = () => ({ type: REQUEST_SEND })

export const RESPONSE_SEND_SUCCESS = 'scenes/Form/RESPONSE_SEND_SUCCESS'
/**
 * @param messages  The form's success messages with their #tags filled in by
 *                  the server (action id => text), from the create response.
 */
export const receiveSendSuccess = messages => ({ type: RESPONSE_SEND_SUCCESS, messages })

export const RESPONSE_SEND_ERROR = 'scenes/Form/RESPONSE_SEND_ERROR'
/**
 * @param message  The rejection's visitor-safe message (a WP_Error's
 *                  `message`), so the FailureMessage component can show why
 *                  the submission failed instead of a generic default.
 * @param status   The rejection's HTTP status (a WP_Error's `data.status`),
 *                  e.g. 401 for an expired submission token.
 * @param code     The rejection's WP_Error code, e.g. `epicforms_form_unavailable`.
 * @param data     The rejection's WP_Error `data`, e.g. the `closed` reason or
 *                  the `field` a guest's email is missing from.
 */
export const receiveSendError = (message, status, code = '', data = null) => ({ type: RESPONSE_SEND_ERROR, message, status, code, data })

export const RESET_SEND = 'scenes/Form/RESET_SEND'
export const resetSend = () => ({ type: RESET_SEND })

/* Clears the outcome the visitor is being shown (`result`) so the success /
   failure message disappears on its own after a delay, without waiting for the
   next submission. `sending` is left alone — the form is already re-armed. */
export const RESET_RESULT = 'scenes/Form/RESET_RESULT'
export const dismissResult = () => ({ type: RESET_RESULT })

/**
 * How long the processing message stays on screen at a minimum. On a fast
 * connection the request settles in a few dozen milliseconds, which makes the
 * message flash by unread.
 */
export const MIN_PROCESSING_MESSAGE_MS = 1000

const wait = ms => 0 < ms
    ? new Promise(resolve => setTimeout(resolve, ms))
    : Promise.resolve()

/**
 * @param form              Form uid.
 * @param submission        Signed submission token issued for this form by
 *                          the form endpoint (see `X-Epicforms-Submission`).
 * @param data              Prepared submission values.
 * @param minProcessingMs   Keep the IN_PROGRESS state up for at least this long,
 *                          so the processing message is readable. Pass 0 when the
 *                          form shows no processing message and the padding would
 *                          only slow the submission down.
 * @param headers           Extra request headers (the spam honeypot's flag).
 */
export const send = (form, submission, data, minProcessingMs = 0, headers = {}) => {

  return dispatch => {
    const startedAt = Date.now()
    dispatch(requestSend())

    /* Padding both outcomes: a fast rejection would otherwise skip past the
       processing message just as a fast success does. */
    const settle = () => wait(minProcessingMs - (Date.now() - startedAt))

    return sendSubmission(form, submission, data, headers)
      .then(
        response => settle().then(() => {
          dispatch(receiveSendSuccess(response?.messages))
          return response
        }),
        error => settle().then(() => {
          dispatch(receiveSendError(error?.message, error?.data?.status, error?.code, error?.data))
          return Promise.reject(error)
        })
      )
  }
}

export const SET_VALUE = 'scenes/Form/SET_DATA'
export const setValue = (id, value) => ({ type: SET_VALUE, id, value })
