import { useEffect } from 'react'

/**
 * Folds the WordPress admin menu to icons; the returned function puts it back
 * as it was. Only the page's class changes: the user's own setting (mfold)
 * is never written, so other admin pages keep their menu as the user left it.
 */
export function foldAdminMenu ( body: HTMLElement ): () => void {
  const wasFolded = body.classList.contains( 'folded' )
  body.classList.add( 'folded' )
  return () => {
    if ( ! wasFolded ) {
      body.classList.remove( 'folded' )
    }
  }
}

/** Keeps the WordPress menu folded while the form editor is open. */
export function useFoldedAdminMenu (): void {
  useEffect( () => foldAdminMenu( document.body ), [] )
}
