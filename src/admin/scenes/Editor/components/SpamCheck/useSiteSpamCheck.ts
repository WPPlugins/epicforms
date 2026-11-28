import { useSyncExternalStore } from 'react'

import { getSpamCheck, subscribeSpamCheck, type SiteSpamCheck } from '@epicformbuilder/admin/data/spamCheck'

/** The site's spam check keys state, kept current when Settings change it. */
export default function useSiteSpamCheck (): SiteSpamCheck {
  return useSyncExternalStore( subscribeSpamCheck, getSpamCheck )
}

export const hasKeys = ( site: SiteSpamCheck ): boolean => !! site.service && site.siteKeySet && site.secretSet
