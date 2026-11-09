import { EVENT_NAME_MAX, isValidEventName, trackingSettings } from '@epicformbuilder/common/services/ConversionTracking'

export const EVENT_NAME_MESSAGE = `Conversion tracking: the event name can only use letters, digits, underscores (_) and dashes (-), up to ${ EVENT_NAME_MAX } characters.`

/**
 * Blocks Publish while the custom dataLayer event name isn't one Google Tag
 * Manager and Google Analytics accept as is. An empty name is fine: the
 * form then uses the default, epicforms_submit.
 */
export default function validateTracking( form: { tracking?: unknown } ): string | null {
  const { event } = trackingSettings( form )

  return '' === event || isValidEventName( event ) ? null : EVENT_NAME_MESSAGE
}
