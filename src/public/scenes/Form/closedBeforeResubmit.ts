/**
 * What a submit during the thank-you window should do. A background refetch
 * after the last success may have found the form closed or full; the message
 * replaces the form once the thank-you is dismissed, but a visitor who submits
 * again before that would only be refused (the replay guard answers 409). So
 * the closed reason, if there is one, is shown at once instead of sending.
 * Returns the reason to show, or null to go on and submit.
 */
export function closedBeforeResubmit<T>( closedAfterSuccess: T | null | undefined ): T | null {
  return closedAfterSuccess ? closedAfterSuccess : null
}
