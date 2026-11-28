export interface GeneralSection {
  id: string
  title: string
}

const CORE: GeneralSection[] = [
  { id: 'details', title: 'Details' },
  { id: 'availability', title: 'Availability' },
  { id: 'form-page', title: 'Form page' },
  { id: 'tracking', title: 'Tracking' },
]

/** The General tab's sections, for its headings and section list: core's, then one per add-on section. */
export function generalSections ( addonSections: GeneralSection[] ): GeneralSection[] {
  const seen = new Set<string>()
  const addons = addonSections
    .filter( s => ! seen.has( s.id ) && seen.add( s.id ) )
    .map( s => ( { id: `addon-${ s.id }`, title: s.title } ) )
  return [ ...CORE, ...addons ]
}

/** The element id of a General section (prefixed: wp-admin has its own ids). */
export const sectionDomId = ( id: string ): string => `general-section-${ id }`
