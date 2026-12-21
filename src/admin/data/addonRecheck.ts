/**
 * A counter add-ons bump to ask the editor to run every `validate()` and
 * `warn()` again, for checks that read data arriving after the form loaded
 * (a list of accounts, say). Lives outside React, so a call before the editor
 * mounts, or with no editor mounted, is safe: the editor's first check already
 * sees the add-on's data.
 */
let count = 0
const listeners = new Set<() => void>()

export function recheckAddons (): void {
  count += 1
  listeners.forEach( fn => fn() )
}

export function getAddonRecheck (): number {
  return count
}

export function subscribeAddonRecheck ( fn: () => void ): () => void {
  listeners.add( fn )
  return () => { listeners.delete( fn ) }
}
