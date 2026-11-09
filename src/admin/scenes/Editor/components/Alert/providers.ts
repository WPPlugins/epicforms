/* Instant submission alerts the editor offers: a message in Telegram, Slack
   or Discord when a new entry arrives. The site owner brings their own bot
   token or webhook link. The patterns match the server's checks
   (Epicformbuilder_Services_Alerts), so Publish is blocked for settings the
   server would refuse. A new alert's properties are in ../defaults.json,
   which the server reads too. */

import componentDefaults from '../defaults.json'

export interface SetupStep {
  text: string
  link?: { href: string, label: string }
}

export interface AlertProvider {
  component: string
  /** Palette tile. */
  label: string
  /** What the editor and its messages call it. */
  name: string
  /** Where the alert goes, for "Check your …". */
  where: string
  /** The settings it needs: a bot token and chat ID, or a webhook link. */
  kind: 'telegram' | 'webhook'
  /** What a webhook link starts with. */
  urlStart?: string
  steps: SetupStep[]
  defaults: { properties: Record<string, unknown> }
}

export const TELEGRAM_TOKEN = /^\d{3,20}:[A-Za-z0-9_-]{30,64}$/
export const TELEGRAM_CHAT = /^(?:-?\d{1,20}|@[A-Za-z][A-Za-z0-9_]{3,31})$/
export const SLACK_URL = /^https:\/\/hooks\.slack\.com\/services\/[A-Za-z0-9]+\/[A-Za-z0-9]+\/[A-Za-z0-9]+$/
export const DISCORD_URL = /^https:\/\/(?:discord|discordapp)\.com\/api\/(?:v\d{1,2}\/)?webhooks\/\d{5,30}\/[A-Za-z0-9_-]{20,128}$/

export const ALERT_PROVIDERS: AlertProvider[] = [
  {
    component: 'Telegram',
    label: 'Telegram',
    name: 'Telegram',
    where: 'Telegram chat',
    kind: 'telegram',
    steps: [
      {
        text: 'In Telegram, open @BotFather, send /newbot and follow the steps. Copy the token it gives you into Bot token.',
        link: { href: 'https://t.me/BotFather', label: 'Open @BotFather' },
      },
      { text: 'Add your bot to the group or channel that should get the alerts (in a channel, as an administrator), or send your bot a message for alerts in a private chat.' },
      {
        text: 'Then open https://api.telegram.org/bot<your token>/getUpdates in your browser. The number after "chat":{"id": is the chat ID; a group’s starts with a minus sign. A public channel can use its @username instead.',
        link: { href: 'https://core.telegram.org/bots/features#botfather', label: 'Telegram’s guide to bots' },
      },
    ],
    defaults: componentDefaults.Telegram,
  },
  {
    component: 'Slack',
    label: 'Slack',
    name: 'Slack',
    where: 'Slack channel',
    kind: 'webhook',
    urlStart: 'https://hooks.slack.com/services/',
    steps: [
      {
        text: 'Create a Slack app for your workspace (or open one you have), switch on Incoming Webhooks and add a webhook for the channel that should get the alerts.',
        link: { href: 'https://api.slack.com/messaging/webhooks', label: 'Slack’s guide to incoming webhooks' },
      },
      { text: 'Copy the webhook link, which starts with https://hooks.slack.com/services/, into Webhook link.' },
    ],
    defaults: componentDefaults.Slack,
  },
  {
    component: 'Discord',
    label: 'Discord',
    name: 'Discord',
    where: 'Discord channel',
    kind: 'webhook',
    urlStart: 'https://discord.com/api/webhooks/',
    steps: [
      {
        text: 'In Discord, open the settings of the channel that should get the alerts, then Integrations, Webhooks, New Webhook.',
        link: { href: 'https://support.discord.com/hc/en-us/articles/228383668-Intro-to-Webhooks', label: 'Discord’s guide to webhooks' },
      },
      { text: 'Choose Copy Webhook URL and paste the link, which starts with https://discord.com/api/webhooks/, into Webhook link.' },
    ],
    defaults: componentDefaults.Discord,
  },
]

export const ALERT_COMPONENTS: string[] = ALERT_PROVIDERS.map( p => p.component )

export const alertProvider = ( component: string ): AlertProvider | undefined =>
  ALERT_PROVIDERS.find( p => p.component === component )

export type AlertSettings = { component?: string, botToken?: unknown, chatId?: unknown, webhookUrl?: unknown }

const text = ( value: unknown ): string => 'string' === typeof value ? value.trim() : ''

/**
 * What's wrong with one alert's settings, or null. Same wording as the
 * server's, without the "publish the form" part.
 */
export function settingsProblem( action: AlertSettings ): string | null {
  const provider = alertProvider( String( action?.component ) )
  if ( ! provider ) return null

  if ( 'telegram' === provider.kind ) {
    const token = text( action.botToken )
    const chat = text( action.chatId )
    if ( '' === token ) return 'add the bot token from @BotFather.'
    if ( ! TELEGRAM_TOKEN.test( token ) ) return 'the bot token doesn’t look right. It looks like 123456789:AAH… Copy it again from @BotFather.'
    if ( '' === chat ) return 'add the chat ID.'
    if ( ! TELEGRAM_CHAT.test( chat ) ) return 'the chat ID doesn’t look right. It is a number such as -1001234567890, or a public channel’s @username.'
    return null
  }

  const url = text( action.webhookUrl )
  const pattern = 'Slack' === provider.component ? SLACK_URL : DISCORD_URL
  if ( '' === url ) return `paste the webhook link from ${ provider.name }.`
  if ( ! pattern.test( url ) ) return `this isn’t a webhook link ${ provider.name } gives out. It starts with ${ provider.urlStart }`
  return null
}
