import { ALERT_COMPONENTS, alertProvider, settingsProblem } from './providers'

type Action = { component?: string, label?: string, active?: boolean, botToken?: unknown, chatId?: unknown, webhookUrl?: unknown }
type Form = { actions?: Action[] }

/**
 * Blocks Publish while an active Telegram, Slack or Discord alert is missing
 * its token, chat ID or webhook link, or has one the server would refuse:
 * otherwise every alert would fail without anyone noticing. Pure function
 * of the form, so every alert on it gives the same (first) answer.
 */
export default function validate( form: Form ): string | null {
  const alerts = ( form?.actions ?? [] ).filter( a => ALERT_COMPONENTS.includes( String( a?.component ) ) )

  for ( const action of alerts.filter( a => a.active ) ) {
    const problem = settingsProblem( action )
    if ( problem ) return `${ name( action, alerts ) }: ${ problem }`
  }

  return null
}

/** Which alert, when a form has several: by its label once renamed, else by its place among the same provider's. */
function name( action: Action, alerts: Action[] ): string {
  const provider = alertProvider( String( action.component ) )!
  const same = alerts.filter( a => a.component === action.component )
  const fallback = `${ provider.name } alert`

  if ( same.length < 2 ) return fallback
  const renamed = action.label && action.label !== provider.defaults.properties.label

  return renamed ? `${ fallback } "${ action.label }"` : `${ fallback } #${ same.indexOf( action ) + 1 }`
}
