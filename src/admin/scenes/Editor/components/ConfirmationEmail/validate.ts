import { validateEmail } from '@epicformbuilder/admin/data/selectors'
import componentDefaults from '../defaults.json'

const { properties } = componentDefaults.Autoresponder

type Component = { component?: string, tag?: string, label?: string, active?: boolean, to?: string, replyTo?: string }
type Form = { steps?: Array<{ fields?: Component[] }>, actions?: Component[] }

export const COMPONENT = 'Autoresponder'

/**
 * Blocks Publish while an active Confirmation email has no Email field to
 * send to, or a Reply-To that isn't an email address: the server would
 * otherwise skip it without a word.
 */
export default function validate( form: Form ): string | null {
  const emailTags = ( form.steps ?? [] )
    .flatMap( step => step?.fields ?? [] )
    .filter( field => 'Email' === field.component )
    .map( field => field.tag )
  const emails = ( form.actions ?? [] ).filter( action => COMPONENT === action.component )

  // With several, say which one needs fixing: a renamed one by its label,
  // one still on a default label by its place in the list.
  const name = ( action: Component ): string => {
    if ( emails.length < 2 ) return 'Confirmation email'
    const renamed = action.label && action.label !== properties.label
    return renamed ? `Confirmation email "${ action.label }"` : `Confirmation email #${ emails.indexOf( action ) + 1 }`
  }

  for ( const action of emails.filter( a => a.active ) ) {
    if ( ! action.to || ! emailTags.includes( action.to ) ) return `${ name( action ) }: choose the Email field to send it to.`
    if ( action.replyTo && ! validateEmail( action.replyTo ) ) return `${ name( action ) }: the Reply-To address is not a valid email.`
  }

  return null
}
