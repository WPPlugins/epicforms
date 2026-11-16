// @ts-ignore: plain JS module
import { updateComponentProperty, updateFormAvailability } from '../../../../data/form/actions'

import { EMAIL_FIELD_HINT, NO_EMAIL_FIELD_HINT, UNCHOSEN_EMAIL_FIELD_HINT } from './availabilityCopy'

type FormWithSteps = {
  steps?: Array<{ fields?: Array<{ id?: string, component?: string, label?: string }> }>
} | null | undefined

/** Every Email field of the form, across all steps, for the per-person limit to count guests by. */
export function emailFields( form: FormWithSteps ): { id: string, label: string }[] {
  return ( form?.steps ?? [] )
    .flatMap( step => step.fields ?? [] )
    .filter( field => 'Email' === field.component && 'string' === typeof field.id )
    .map( field => ( { id: field.id as string, label: ( field.label ?? '' ).trim() || 'Email' } ) )
}

type EmailChoice = { id: string, label: string }

/** The hint under the guest email select, by what the owner has actually chosen. */
export function emailFieldHint( emails: EmailChoice[], chosen: string ): string {
  if ( 0 === emails.length ) return NO_EMAIL_FIELD_HINT
  return emails.some( field => field.id === chosen ) ? EMAIL_FIELD_HINT : UNCHOSEN_EMAIL_FIELD_HINT
}

/**
 * The Email field to choose for the owner when the per-person limit is
 * switched on: the only one on the form, when none is chosen yet. '' = leave it.
 */
export function emailFieldToAutoChoose( emails: EmailChoice[], chosen: string ): string {
  return '' === chosen && 1 === emails.length ? emails[ 0 ].id : ''
}

/**
 * Picks the Email field the per-person limit counts guests by, and makes it
 * Required: a guest who leaves it empty couldn't be counted (the server
 * refuses them, and Publish is blocked while the field isn't Required).
 */
export const chooseEmailField = ( id: string ) => ( dispatch: ( action: unknown ) => unknown ) => {
  dispatch( updateFormAvailability( 'person.emailField', id ) )
  if ( '' !== id ) dispatch( updateComponentProperty( id, 'required', true ) )
}
