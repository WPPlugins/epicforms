import { verifyCaptcha } from '../../../services/api'
import type { Captcha } from './controller'

export { coreCaptcha } from './providers'
export { createCaptcha, WAIT_MESSAGE } from './controller'
export type { Captcha } from './controller'

/**
 * Core's captcha step, right before a protected form submits: get the
 * provider's token (waiting for the visitor only if an interactive widget
 * needs them) and hand it to the server under this form load's submission
 * token. Never throws: no token, or a server that can't be reached, still
 * lets the form submit, and the server decides.
 */
export async function runCaptcha ( captcha: Captcha | null, submissionToken: string, verify = verifyCaptcha ): Promise<void> {
  if ( ! captcha || ! submissionToken ) return

  let token: string | null = null
  try {
    token = await captcha.token()
  } catch {
    token = null
  }

  if ( token ) await verify( token, submissionToken )
}
