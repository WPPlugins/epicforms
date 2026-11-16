import { availabilitySettings } from '@epicformbuilder/common/services/Availability'

export const CLOSE_BEFORE_OPEN_MESSAGE = 'The form\'s close date must be after its open date.'
export const LIMIT_NUMBER_MESSAGE = 'Entry limits must be whole numbers of 1 or more.'
export const EMAIL_FIELD_GONE_MESSAGE = 'The per-person limit uses an email field that is no longer on the form.'
export const EMAIL_FIELD_NOT_REQUIRED_MESSAGE = 'The per-person limit\'s email field must be Required.'

type FormWithAvailability = {
  steps?: Array<{ fields?: Array<{ id?: string, component?: string, required?: unknown }> }>
  availability?: unknown
}

const isRecord = ( value: unknown ): value is Record<string, unknown> => 'object' === typeof value && null !== value && ! Array.isArray( value )

/** Whether a limit's stored count, as the owner left it, is a whole number of 1 or more (a count never set takes its default). */
const countIsValid = ( limit: unknown ): boolean => {
  if ( ! isRecord( limit ) || ! ( 'count' in limit ) ) return true

  return 'number' === typeof limit.count && Number.isInteger( limit.count ) && limit.count >= 1
}

/**
 * Blocks Publish while the schedule or entry limits are misconfigured: a
 * close date that isn't after the open date, a limit that isn't a whole
 * number of 1 or more, a per-person limit whose email field is gone or no
 * longer Required. Only enabled limits are checked, and dates only when both
 * are set. The server's publish check (Epicformbuilder_Services_Agent_Forms::publish_problems)
 * says the same, in the same words.
 */
export default function validateAvailability( form: FormWithAvailability ): string[] {
  const problems: string[] = []
  const settings = availabilitySettings( form )
  const raw = isRecord( form.availability ) ? form.availability : {}

  // 'Y-m-d H:i' strings sort in time order.
  if ( '' !== settings.opensAt && '' !== settings.closesAt && settings.closesAt <= settings.opensAt ) {
    problems.push( CLOSE_BEFORE_OPEN_MESSAGE )
  }

  if ( ( settings.total.enabled && ! countIsValid( raw.total ) ) || ( settings.person.enabled && ! countIsValid( raw.person ) ) ) {
    problems.push( LIMIT_NUMBER_MESSAGE )
  }

  if ( settings.person.enabled && '' !== settings.person.emailField ) {
    const field = ( form.steps ?? [] )
      .flatMap( step => step.fields ?? [] )
      .find( item => item.id === settings.person.emailField && 'Email' === item.component )

    if ( ! field ) problems.push( EMAIL_FIELD_GONE_MESSAGE )
    else if ( true !== field.required ) problems.push( EMAIL_FIELD_NOT_REQUIRED_MESSAGE )
  }

  return problems
}
