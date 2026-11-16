import PluginsLoader from '@epicformbuilder/common/services/PluginsLoader'
import type { FormSettingsSection } from '@epicformbuilder/common/types/addon'

/**
 * Every add-on's form settings section, in registration order. A section
 * without an id, or repeating an earlier section's id (whose settings it
 * would overwrite in the form's `addons`), is left out: it is neither drawn
 * nor asked to validate.
 */
export function addonFormSettings(): FormSettingsSection[] {
  const seen = new Set<string>()

  return PluginsLoader.adminParts().flatMap( part => part.formSettings ?? [] ).filter( section => {
    if ( ! section || 'string' !== typeof section.id || ! section.id || seen.has( section.id ) ) {
      return false
    }

    seen.add( section.id )
    return true
  } )
}
