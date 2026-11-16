import type { PersonPeriod, TotalPeriod } from '@epicformbuilder/common/services/Availability'

/* The texts the server shows when an owner leaves a message empty; the boxes
   show them as placeholders. Keep them the same as
   Epicformbuilder_Services_Availability. */
export const NOT_OPEN_PLACEHOLDER = 'This form isn\'t open yet. It opens on {date}.'
export const CLOSED_PLACEHOLDER = 'This form is closed.'
export const PERSON_LIMIT_PLACEHOLDER = 'You\'ve already sent this form.'

const PERIOD_LIMIT_PLACEHOLDERS = {
  day: 'We\'ve reached today\'s limit, please come back tomorrow.',
  week: 'We\'ve reached this week\'s limit, please come back next week.',
  month: 'We\'ve reached this month\'s limit, please come back next month.',
  year: 'We\'ve reached this year\'s limit, please come back next year.',
}

/** What a visitor reads when the form is full for the chosen period. A total limit over "In total" has no such text: the form closes, with the closed message. */
export function periodLimitPlaceholder( period: Exclude<TotalPeriod, 'lifetime'> ): string {
  return PERIOD_LIMIT_PLACEHOLDERS[ period ]
}

export const LIFETIME_LIMIT_MESSAGE_NOTE = 'When the entry limit is reached, visitors see the \u201cAfter it closes\u201d message.'

export const TOTAL_LIMIT_HINT = 'When the limit is reached the form closes for good. Deleting an entry frees its place.'
export const PERIOD_LIMIT_HINT = 'When the limit is reached the form stops taking entries until the next day, week, month or year begins. Deleting an entry frees its place.'

export const TOTAL_PERIODS: Array<{ value: TotalPeriod, label: string }> = [
  { value: 'lifetime', label: 'In total' },
  { value: 'day', label: 'Per day' },
  { value: 'week', label: 'Per week' },
  { value: 'month', label: 'Per month' },
  { value: 'year', label: 'Per year' },
]

export const PERSON_PERIODS: Array<{ value: PersonPeriod, label: string }> = [
  { value: 'ever', label: 'Ever' },
  { value: 'day', label: 'Per day' },
  { value: 'week', label: 'Per week' },
  { value: 'month', label: 'Per month' },
  { value: 'year', label: 'Per year' },
]

export const EMAIL_FIELD_HINT = 'Logged-in visitors are counted by their account. Guests are counted by this email, which becomes required.'
export const UNCHOSEN_EMAIL_FIELD_HINT = 'No email field is chosen, so only logged-in visitors are counted.'
export const NO_EMAIL_FIELD_HINT = 'This form has no email field, so only logged-in visitors are counted.'
