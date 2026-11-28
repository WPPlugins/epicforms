export interface SearchableTile {
  name: string
  label?: string
}

/** Whether a list tile matches what was typed in the search box (label or name, any case). */
export function matchesTile ( tile: SearchableTile, query: string ): boolean {
  const q = query.trim().toLowerCase()
  if ( '' === q ) {
    return true
  }
  return [ tile.label, tile.name ].some( text => 'string' === typeof text && text.toLowerCase().includes( q ) )
}

/** The list's sections with only matching tiles; sections left empty are dropped. */
export function filterSections<T extends { tiles: SearchableTile[] }> ( sections: T[], query: string ): T[] {
  if ( '' === query.trim() ) {
    return sections
  }
  return sections
    .map( section => ( { ...section, tiles: section.tiles.filter( tile => matchesTile( tile, query ) ) } ) )
    .filter( section => section.tiles.length > 0 )
}
