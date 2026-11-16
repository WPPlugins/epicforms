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
 * @param {{step: number, setStep: Function, stepCount: number}=} steps Step state for pinned parts (Back/Next).
 * @param {ReadonlySet<string>=} hidden Ids add-ons hide right now (PublicPart.hidden).
 * @param {((closed: unknown) => boolean)=} closeForm Replaces the form with the Closed message box (since 1.3.0). Takes a `{code, message, note?}` value or an `epicforms_form_unavailable` refusal body; returns false when it is neither. Absent in the editor.
 * @param {import('react').ComponentType=} BesideSubmit Renders every add-on's PublicPart.BesideSubmit (since 1.3.0), for add-on navigation such as step buttons. Absent in the editor.
 * @param {((node: import('react').ReactNode | null) => void)=} showPanel Shows `node` in place of the form (since 1.3.0): the form stays mounted, hidden, and keeps its answers. `null` shows the form again. Absent in the editor.
 * @returns {object}
 */
export function buildFormContext (reactHookForm, submitHandler, formId, submissionToken, steps = { step: 0, setStep: () => {}, stepCount: 1 }, hidden = new Set(), closeForm, BesideSubmit, showPanel) {
  return {
    ...reactHookForm,
    submitHandler,
    form: { id: formId },
    submission: submissionToken,
    step: steps.step,
    setStep: steps.setStep,
    stepCount: steps.stepCount,
    hidden,
    closeForm,
    BesideSubmit,
    showPanel,
  }
}
