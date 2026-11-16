import type { Silently } from './observe'

interface ResetMethods {
  reset: ( values: Record<string, unknown>, options: { keepIsSubmitSuccessful: boolean } ) => void
}

/**
 * Takes the form back to its plain defaults after a send, without telling the
 * add-ons that follow its changes (PublicPart.onFormChange). The browser's
 * own reset comes first: it clears inputs react-hook-form doesn't control
 * (the honeypot, an add-on's own input) and a plain `reset( defaults )`
 * doesn't. The caller sets the step to 0 afterwards.
 */
export function resetAfterSend( element: HTMLFormElement | null, methods: ResetMethods, defaults: Record<string, unknown>, silently: Silently ): void {
  silently( () => {
    element?.reset()
    methods.reset( defaults, { keepIsSubmitSuccessful: true } )
  }, 0 )
}
