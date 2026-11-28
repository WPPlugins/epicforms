/**
 * Whether a dashboard section is on (admin config `__FEATURES__`, filled by
 * the `epicforms_admin_features` filter). Only an explicit `false` turns one
 * off, so a key the server didn't send is on.
 *
 * @since 1.5.0
 */
export function featureEnabled ( key: string ): boolean {
  return false !== ( window as any )?.__EPICFORMBUILDER__?.__FEATURES__?.[ key ]
}
