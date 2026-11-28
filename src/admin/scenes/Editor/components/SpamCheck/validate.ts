import { getSpamCheck, type SiteSpamCheck } from '@epicformbuilder/admin/data/spamCheck'

type Form = { actions?: Array<{ component?: string, active?: boolean }> }

export const NO_KEYS = 'Spam check: add your keys in Settings → Spam protection.'

/**
 * Blocks Publish and Preview while the form has an active Spam check and the
 * site has no service, site key or secret: like an unconnected payment field,
 * the check could never run.
 */
export default function validateSpamCheck ( form: Form, site: SiteSpamCheck = getSpamCheck() ): string | null {
  const active = ( form?.actions ?? [] ).some( a => 'SpamCheck' === a?.component && a.active )

  if ( ! active ) return null

  return site.service && site.siteKeySet && site.secretSet ? null : NO_KEYS
}
