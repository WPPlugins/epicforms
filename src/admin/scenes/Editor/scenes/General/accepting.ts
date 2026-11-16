/** The server's answer for the Accepting entries switch, or null when it isn't one (a WP_Error body, no body). */
export function toAccepting( data: unknown ): boolean | null {
  if ( 'object' !== typeof data || null === data || ! ( 'accepting' in data ) ) return null

  const { accepting } = data as { accepting: unknown }

  return 'boolean' === typeof accepting ? accepting : null
}
