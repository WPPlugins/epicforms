/**
 * Builds the context every field in a rendered form receives.
 *
 * Addon fields — file uploads, payments — read `submission` from here. The
 * token is per rendered form rather than global, so two forms on one page
 * each get their own and cannot submit with each other's.
 *
 * @param {object}   reactHookForm   The useForm() return value.
 * @param {Function} submitHandler   The form's submit handler.
 * @param {string}   formId          UID of the form being rendered.
 * @param {string=}  submissionToken Signed submission token, absent in the editor.
 * @returns {object}
 */
export function buildFormContext (reactHookForm, submitHandler, formId, submissionToken) {
  return {
    ...reactHookForm,
    submitHandler,
    form: { id: formId },
    submission: submissionToken,
  }
}
