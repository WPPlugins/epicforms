import type { SpamCheck } from './controller'

export { coreSpamCheck } from './providers'
export { createSpamCheck } from './controller'
export type { SpamCheck } from './controller'

/**
 * Core's Spam check, right before a protected form submits: run the service
 * hidden and report its token, or "unsure", under this form load's
 * submission token. Nothing is sent when the check couldn't run. Never
 * throws: the form always submits, and the server decides. `verify` sends
 * the result (the form's verifyCaptcha call, bound to its uid).
 */
export async function runCaptcha (
  spamCheck: SpamCheck | null,
  submissionToken: string,
  verify: ( result: { token: string } | { unsure: true }, submission: string, siteKey: string ) => Promise<void>,
): Promise<void> {
  if ( ! spamCheck || ! submissionToken ) return

  let result = null
  try {
    result = await spamCheck.check()
  } catch {
    result = null
  }

  if ( ! result ) return

  try {
    await verify( result, submissionToken, spamCheck.siteKey )
  } catch {
    // Not recorded: the verdict treats it as a check that didn't run.
  }
}

/**
 * Runs one submit at a time: a second one (a double click, Enter pressed
 * again) while the first is still checking or sending is ignored.
 */
export async function guardedSubmit<T> ( running: { current: boolean }, submit: () => Promise<T> ): Promise<T | undefined> {
  if ( running.current ) return undefined
  running.current = true
  try {
    return await submit()
  } finally {
    running.current = false
  }
}
