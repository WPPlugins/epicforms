import { isSafeRedirect } from '@epicformbuilder/common/services/SafeRedirect'
import componentDefaults from '../defaults.json'

const { properties } = componentDefaults.Redirect

type Action = { component?: string, label?: string, active?: boolean, url?: unknown }
type Form = { actions?: Action[] }

export const COMPONENT = 'Redirect'

const MESSAGE = 'Redirect URL must be a valid http(s) address.'

/**
 * Blocks Publish while an active Redirect's URL isn't an http(s) address:
 * the browser would refuse to go there and every visitor would silently
 * stay on the form. With several Redirects, the message says which one.
 */
export default function validate( form: Form ): string | null {
  const redirects = ( form?.actions ?? [] ).filter( action => COMPONENT === action?.component )
  const broken = redirects.find( action => action.active && ! isSafeRedirect( action.url ) )

  if ( ! broken ) return null
  if ( redirects.length < 2 ) return MESSAGE

  // A renamed one by its label, one still on the default label by its place in the list.
  const name = broken.label && broken.label !== properties.label
    ? `Redirect "${ broken.label }"`
    : `Redirect #${ redirects.indexOf( broken ) + 1 }`

  return `${ name }: the URL must be a valid http(s) address.`
}
