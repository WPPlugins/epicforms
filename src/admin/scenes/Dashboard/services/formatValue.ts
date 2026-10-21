const MAX_LENGTH = 200

function isPlainObject( value: unknown ): value is Record<string, unknown> {
  return null !== value && 'object' === typeof value && ! Array.isArray( value )
}

function truncate( text: string ): string {
  return text.length > MAX_LENGTH ? `${ text.slice( 0, MAX_LENGTH - 1 ) }…` : text
}

/**
 * Converts any JSON-shaped submission value into safe, human-readable
 * display text.
 *
 * This is the universal fallback used by both dashboard `Regular` renderers
 * (Response detail view and the submissions-list summary) whenever a field's
 * component has no dedicated `Response`/`Summary` part registered — which,
 * today, is every add-on component (payments, uploads, signature, …), since
 * none of them register one yet. It must therefore never assume the shape
 * of the value: it could be a plain scalar, a signature data URI, a
 * payment-add-on object (`{ status, amount, currency, id, ... }`), or an
 * array of uploaded-file objects (`[{ name, size, url, ... }, ...]`).
 *
 * Rendering an object or an array of objects directly as a React child
 * throws ("Objects are not valid as a React child"); this function is the
 * fix for that — always returns a plain string, never the original value.
 *
 * @param value Any stored field value.
 * @returns Display text. Empty string for null/undefined/''; the caller
 *          decides how to render "no value" (e.g. `<em>empty</em>` or `__`).
 */
export function formatValue( value: unknown ): string {
  if ( null === value || undefined === value || '' === value ) return ''

  if ( Array.isArray( value ) ) {
    return truncate(
      value
        .map( item => formatValue( item ) )
        .filter( item => '' !== item )
        .join( ', ' )
    )
  }

  if ( isPlainObject( value ) ) {
    if ( 'string' === typeof value.name && '' !== value.name ) return truncate( value.name )
    if ( 'string' === typeof value.label && '' !== value.label ) return truncate( value.label )

    // Nested objects/arrays are skipped (not summarised further) — only the
    // object's own primitive entries are shown, e.g. a payment object's
    // status/amount/currency/id.
    const entries = Object.entries( value )
      .filter( ( [ , v ] ) => [ 'string', 'number', 'boolean' ].includes( typeof v ) )
      .map( ( [ k, v ] ) => `${ k }: ${ v }` )

    return truncate( entries.join( ', ' ) )
  }

  return truncate( String( value ) )
}

export default formatValue
