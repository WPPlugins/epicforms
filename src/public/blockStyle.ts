import list from './block-style.json'

type Attributes = Record<string, unknown>

// A size field can hand over a bare unit ("px") with no number: unset.
const units = new Set( list.declarations.filter( ( d: { unit?: boolean } ) => d.unit ).map( d => d.attribute ) )

const set = ( attributes: Attributes, name: string ): string => {
  const value = attributes[ name ]
  if ( 'string' !== typeof value ) return ''
  return units.has( name ) && ! /\d/.test( value ) ? '' : value
}

/* The block's inline styles and classes, the same as its PHP render writes:
   only the styles set in the sidebar, each with its marker class, so an
   untouched block follows the theme (see block-style.json). wp-block-button
   lets the theme's Button block styles reach the form's buttons. */
export function blockStyle( attributes: Attributes ): { declarations: string, classes: string[] } {
  const declarations = list.declarations
    .map( ( { property, attribute, preset }: { property: string, attribute: string, preset?: string } ) => {
      const value = set( attributes, attribute )
      if ( '' === value ) return ''
      return `${ property }: ${ preset ? `var(--${ preset }-${ value })` : value };`
    } )
    .filter( Boolean )
    .join( '\n' )

  const classes = [ 'epicforms--theme', 'wp-block-button' ].concat(
    list.classes
      .filter( marker => marker.attributes.some( attribute => '' !== set( attributes, attribute ) ) )
      .map( marker => marker.class )
  )

  return { declarations, classes }
}
