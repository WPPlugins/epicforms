/* Request headers for Epic Forms' own REST requests (admin and public).

   An add-on that runs the dashboard or a form outside a normal WordPress
   login (its own token, say) sets `window.__EPICFORMBUILDER_REQUEST_HEADERS__`
   to an object of headers, or to a function returning one. It is read on
   every request, so a renewed token applies at once. Entries that aren't a
   valid header name with a string value are dropped, and a provider that
   throws adds nothing: the request still goes out as it would without it.

   @since 1.5.0 */

type Headers = Record<string, string>

declare global {
  interface Window {
    __EPICFORMBUILDER_REQUEST_HEADERS__?: Headers | ( () => Headers )
  }
}

const HEADER_NAME = /^[A-Za-z0-9!#$%&'*+.^_`|~-]+$/

/** The add-on headers alone (no nonce): for requests that never send one. */
export function addOnHeaders (): Headers {
  const provider = ( window as any ).__EPICFORMBUILDER_REQUEST_HEADERS__
  let given: unknown

  try {
    given = 'function' === typeof provider ? provider() : provider
  } catch {
    return {}
  }

  if ( ! given || 'object' !== typeof given || Array.isArray( given ) ) return {}

  const headers: Headers = {}
  for ( const [ name, value ] of Object.entries( given as Record<string, unknown> ) ) {
    if ( 'string' === typeof value && HEADER_NAME.test( name ) ) headers[ name ] = value
  }
  return headers
}

/** The page's REST nonce, if WordPress printed one. */
function nonce (): string | undefined {
  const w = window as any
  const value = w.__EPICFORMBUILDER__?.__WP_API__?.nonce ?? w.wpApiSettings?.nonce
  return 'string' === typeof value && '' !== value ? value : undefined
}

/**
 * Headers for an Epic Forms REST request: the nonce, then `base`, then the
 * add-on's headers (which may replace either).
 */
export function restHeaders ( base: Headers = {} ): Headers {
  const value = nonce()
  return { ...( value ? { 'X-WP-Nonce': value } : {} ), ...base, ...addOnHeaders() }
}
