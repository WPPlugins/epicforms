/**
 * Why a form takes no entries right now, as the server reports it.
 *
 * `note` is for the form's owner only (what to change); visitors never get it.
 *
 * @since 1.3.0
 */
export type Closed = { code: string; message: string; note?: string }

const isObject = ( value: unknown ): value is Record<string, unknown> =>
  null !== value && 'object' === typeof value && ! Array.isArray( value )

const asClosed = ( value: unknown ): Closed | null => {
  if ( ! isObject( value ) ) return null
  const { code, message, note } = value
  if ( 'string' !== typeof code || 'string' !== typeof message ) return null
  if ( undefined !== note && 'string' !== typeof note ) return null

  return undefined === note ? { code, message } : { code, message, note }
}

/** A form response's `closed` value, when it is well-formed. */
export function closedFromResponse( json: unknown ): Closed | null {
  return isObject( json ) ? asClosed( json.closed ) : null
}

/** The `closed` value of a submit-time refusal (`epicforms_form_unavailable`). */
export function closedFromError( body: unknown ): Closed | null {
  if ( ! isObject( body ) || 'epicforms_form_unavailable' !== body.code ) return null

  return isObject( body.data ) ? asClosed( body.data.closed ) : null
}

/**
 * A `closed` value in either shape a field may hold: the `Closed` itself, or a
 * submit-time refusal body (`epicforms_form_unavailable`). Null when it is neither.
 *
 * @since 1.3.0
 */
export function toClosed( value: unknown ): Closed | null {
  // A refusal body is only ever read as one: a malformed one is not a Closed.
  if ( isObject( value ) && 'epicforms_form_unavailable' === value.code ) return closedFromError( value )

  return asClosed( value )
}

/** A form response without its `closed` value, so what is left is the form (or nothing). */
export function withoutClosed( json: unknown ): Record<string, unknown> {
  if ( ! isObject( json ) ) return {}
  const { closed, ...form } = json

  return form
}

/**
 * What to do with the form refetched in the background for a fresh submission
 * token (after a 401, or after a successful submit).
 *
 * A closed form's response has no token, so the old one is kept instead of
 * being overwritten with ''. After a 401 the closed message is shown at once;
 * after a success the thank-you stays and `closed` is only remembered, to show
 * once the form would appear again for another entry.
 */
export function resolveRefresh(
  result: { form?: unknown, submission?: string } | null | undefined,
  currentToken: string,
  after: 'unauthorized' | 'success',
): { token: string, closed: Closed | null, showClosed: boolean } {
  const closed = closedFromResponse( result?.form )

  return {
    token: result?.submission || currentToken,
    closed,
    showClosed: null !== closed && 'unauthorized' === after,
  }
}
