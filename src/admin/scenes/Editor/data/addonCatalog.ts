/**
 * Static list of components that ship as separate add-on plugins.
 *
 * Rendered as greyed "crown" teaser tiles in the builder palette (WP.org
 * Guideline 5 allows pointing out features provided by a separate plugin).
 * Informational only: a teaser can never add a component to the form (no
 * click-to-add, no drag) — clicking one only toggles a small note naming the
 * plugin that provides it ("… is available in Epic Forms Pro."), with a
 * "Learn more" link. No prices, no "Upgrade"/"Premium"/"Unlock"/"Buy" wording
 * anywhere; the separate plugin is named by its name, nothing more.
 *
 * It lists every field and action tile Epic Forms Pro adds, under Pro's
 * component names, so Pro's real tile takes a teaser's place once Pro is
 * active. Add an entry here when Pro gets a new tile.
 *
 * `url` must resolve (verify with
 * `curl -s -o /dev/null -w '%{http_code}' -L <url>` before adding/changing
 * one); every entry links to its own page under `https://epicformbuilder.com/plugins/`,
 * or to the Epic Forms Pro page where there is none (Steps).
 *
 * A teaser's icon is looked up via `getIcon(component)` (icons.ts) — same
 * lowercase-component-name lookup core uses for everything else, so there's
 * no separate icon key to keep in sync here.
 */
export interface CatalogEntry {
  /** Component name, as used by getDefaults()/getEditorPart() etc. */
  component: string
  /** Palette tile label. */
  label: string
  /** Add-on plugin slug (directory name), e.g. `epicforms-signature`. */
  addon: string
  /** Add-on display name for the "<Label> is available with the <name> add-on." note. */
  addonName: string
  url: string
  category: 'fields' | 'actions'
  /** Palette section title — must match the section the add-on itself declares via `EditorPart.section`. */
  section: string
  twinSize?: boolean
  /**
   * Name of the hardcoded core tile this teaser should render immediately
   * after, within the same section (e.g. the old, pre-extraction palette
   * placed Signature right after Paragraph). Ignored if that core tile
   * isn't in the section's core list — the teaser then appends at the end.
   */
  after?: string
}

const base = 'https://epicformbuilder.com/plugins/'

export const addonCatalog: CatalogEntry[] = [
  // Fields — layout
  { component: 'Multistep', label: 'Steps', addon: 'epicforms-multistep', addonName: 'Steps', url: 'https://epicformbuilder.com/pro', category: 'fields', section: 'layout' },

  // Fields — Basic Fields
  { component: 'Signature', label: 'Signature', addon: 'epicforms-signature', addonName: 'Signature', url: `${ base }signature`, category: 'fields', section: 'Basic Fields', after: 'Paragraph' },

  // Fields — E-commerce product cards
  { component: 'Pricing', label: 'Pricing', addon: 'epicforms-pricing', addonName: 'Pricing', url: `${ base }pricing-fields`, category: 'fields', section: 'E-commerce product cards' },
  { component: 'PriceCustom', label: 'Custom Price', addon: 'epicforms-pricecustom', addonName: 'Custom Price', url: `${ base }custom-price`, category: 'fields', section: 'E-commerce product cards' },
  { component: 'Total', label: 'Total', addon: 'epicforms-total', addonName: 'Total', url: `${ base }total`, category: 'fields', section: 'E-commerce product cards' },
  { component: 'Coupon', label: 'Coupon', addon: 'epicforms-coupon', addonName: 'Coupon', url: `${ base }coupons`, category: 'fields', section: 'E-commerce product cards' },

  // Fields — Shop
  { component: 'Product', label: 'Product', addon: 'epicforms-shop', addonName: 'Shop', url: `${ base }shop`, category: 'fields', section: 'Shop' },
  { component: 'ProductList', label: 'Product list', addon: 'epicforms-shop', addonName: 'Shop', url: `${ base }shop`, category: 'fields', section: 'Shop' },

  // Fields — payment gateways
  { component: 'PayPal', label: 'PayPal', addon: 'epicforms-paypal', addonName: 'PayPal', url: `${ base }paypal`, category: 'fields', section: 'payment gateways', twinSize: true },
  { component: 'Stripe', label: 'Stripe', addon: 'epicforms-stripe', addonName: 'Stripe', url: `${ base }stripe`, category: 'fields', section: 'payment gateways', twinSize: true },
  { component: 'AuthorizeNet', label: 'Authorize.net', addon: 'epicforms-authorizenet', addonName: 'Authorize.net', url: `${ base }authorize-net`, category: 'fields', section: 'payment gateways', twinSize: true },

  // Actions — integrations
  { component: 'Mailchimp', label: 'Mailchimp', addon: 'epicforms-mailchimp', addonName: 'Mailchimp', url: `${ base }mailchimp`, category: 'actions', section: 'integrations' },
  { component: 'Brevo', label: 'Brevo', addon: 'epicforms-brevo', addonName: 'Brevo', url: `${ base }brevo`, category: 'actions', section: 'integrations' },
  { component: 'Kit', label: 'Kit', addon: 'epicforms-kit', addonName: 'Kit', url: `${ base }kit`, category: 'actions', section: 'integrations' },
  { component: 'MailerLite', label: 'MailerLite', addon: 'epicforms-mailerlite', addonName: 'MailerLite', url: `${ base }mailerlite`, category: 'actions', section: 'integrations' },
  { component: 'ActiveCampaign', label: 'ActiveCampaign', addon: 'epicforms-activecampaign', addonName: 'ActiveCampaign', url: `${ base }activecampaign`, category: 'actions', section: 'integrations' },
  { component: 'Zapier', label: 'Zapier', addon: 'epicforms-zapier', addonName: 'Zapier', url: `${ base }zapier`, category: 'actions', section: 'integrations' },
  { component: 'Webhook', label: 'Webhook', addon: 'epicforms-webhook', addonName: 'Webhook', url: `${ base }webhook`, category: 'actions', section: 'integrations' },
  { component: 'GoogleSheets', label: 'Google Sheets', addon: 'epicforms-googlesheets', addonName: 'Google Sheets', url: `${ base }google-sheets`, category: 'actions', section: 'integrations' },
]
