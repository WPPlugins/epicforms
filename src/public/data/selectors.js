export const getFormSelector = store => store.form

/* SELECTORS */

/* Is a submission in flight / is the form re-armed. */
export const getSendingStatusSelector = store => store.sending

/* The outcome currently being shown to the visitor. Outlives the re-arm, so use
   this one (not `sending`) to decide whether a result message is on screen. */
export const getSendResultSelector = store => store.result

/* The server's visitor-safe rejection message for the current `result`, e.g.
   an addon veto ("Payment could not be verified.") or a token-expiry notice. */
export const getSendErrorMessageSelector = store => store.errorMessage

/* A success message's text with its #tags filled in by the server, or
   undefined when the server sent none for that action. */
export const getSuccessMessageSelector = id => store => store.messages?.[id]

/* The HTTP status of the current rejection, e.g. 401 for an expired or
   mismatched submission token. */
export const getSendErrorStatusSelector = store => store.errorStatus

/* The WP_Error code and data of the current rejection, e.g.
   `epicforms_form_unavailable` with the `closed` reason. */
export const getSendErrorCodeSelector = store => store.errorCode
export const getSendErrorDataSelector = store => store.errorData

export const getActionMessagesSelector = store =>
    store.form.actions.reduce(
        (acc, action) => {
          if (['SuccessMessage', 'FailureMessage', 'ProcessingMessage'].includes(action.component)) {
            acc[action.component] = action.message
          }
          return acc
        },
        {}
    )

export const getSubmissionSelector = store => store.submission

/* The signed submission token issued for this form by the form endpoint
   (not the field responses — see `getSubmissionSelector` for those). */
export const getSubmissionTokenSelector = store => store.submissionToken

export const getTagValueSelector = tag => store =>
    store.submission?.[store.form.steps.reduce(
        (acc, step) => acc || step.fields.find(field => tag === field.tag && 0 < field.tag.length),
        undefined
    )] || undefined
