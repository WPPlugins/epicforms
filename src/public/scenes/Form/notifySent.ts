import type { PublicPart, SentContext } from '../../../common/types/addon'

/**
 * Tells every add-on that the form was sent (PublicPart.onSent), once per
 * send. One that throws is logged and the rest still hear it.
 */
export function notifySent( parts: Array<[ string, PublicPart ]>, form: unknown, ctx: SentContext ): void {
  for ( const [ name, part ] of parts ) {
    if ( 'function' !== typeof part?.onSent ) continue

    try {
      part.onSent( form, { ...ctx } )
    } catch ( err ) {
      console.error( `EpicForms: add-on '${ name }' onSent() failed`, err )
    }
  }
}
