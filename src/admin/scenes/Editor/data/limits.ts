import PluginsLoader from '@epicformbuilder/common/services/PluginsLoader'

/** Components that only make sense once per form. Structural, not a paid limit. */
const SINGLE_INSTANCE: ReadonlySet<string> = new Set( [ 'SuccessMessage', 'FailureMessage', 'ProcessingMessage', 'Turnstile', 'HCaptcha', 'ReCaptchaV3' ] )

/** Core components of which a form holds at most one per group. */
const CORE_EXCLUSIVE_GROUPS: Record<string, string> = {
  Turnstile: 'captcha',
  HCaptcha: 'captcha',
  ReCaptchaV3: 'captcha',
}

export function maxPerForm( component: string ): number {
  const declared = PluginsLoader.getEditorPart( component )?.maxPerForm
  if ( 'number' === typeof declared && declared > 0 ) return declared
  return SINGLE_INSTANCE.has( component ) ? 1 : Infinity
}

/** The exclusive group a component belongs to (core's, else its add-on's), if any. */
export function exclusiveGroup( component: string ): string | undefined {
  return CORE_EXCLUSIVE_GROUPS[ component ] ?? PluginsLoader.getEditorPart( component )?.exclusiveGroup
}
