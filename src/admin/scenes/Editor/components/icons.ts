import type { ComponentType } from 'react'
import PluginsLoader from '@epicformbuilder/common/services/PluginsLoader'

// Fields
import TitleSVG from '@epicformbuilder/admin/images/components/title.svg?react'
import SubtitleSVG from '@epicformbuilder/admin/images/components/subtitle.svg?react'
import BlankSVG from '@epicformbuilder/admin/images/components/blank.svg?react'
/*import ImageGallerySVG from '@epicformbuilder/admin/images/components/imageGallery.svg?react'
import DownloadLinkSVG from '@epicformbuilder/admin/images/components/downloadLink.svg?react'*/
import FreeTextSVG from '@epicformbuilder/admin/images/components/freeText.svg?react'
import TextSVG from '@epicformbuilder/admin/images/components/text.svg?react'
import EmailSVG from '@epicformbuilder/admin/images/components/email.svg?react'
import PhoneSVG from '@epicformbuilder/admin/images/components/phone.svg?react'
import ParagraphSVG from '@epicformbuilder/admin/images/components/paragraph.svg?react'
import CheckboxSVG from '@epicformbuilder/admin/images/components/chackbox.svg?react'
import RadioSVG from '@epicformbuilder/admin/images/components/radio.svg?react'
import SelectSVG from '@epicformbuilder/admin/images/components/selector.svg?react'
import ConsentSVG from '@epicformbuilder/admin/images/components/confirmation.svg?react'
import SubmitSVG from '@epicformbuilder/admin/images/components/submitButton.svg?react'
import FullNameSVG from '@epicformbuilder/admin/images/components/fullName.svg?react'
import FirstNameSVG from '@epicformbuilder/admin/images/components/firstName.svg?react'
import LastNameSVG from '@epicformbuilder/admin/images/components/lastName.svg?react'
import Address1SVG from '@epicformbuilder/admin/images/components/address1.svg?react'
import Address2SVG from '@epicformbuilder/admin/images/components/address2.svg?react'
import CountrySVG from '@epicformbuilder/admin/images/components/country.svg?react'
import StateSVG from '@epicformbuilder/admin/images/components/state.svg?react'
import CitySVG from '@epicformbuilder/admin/images/components/city.svg?react'
import PostCodeSVG from '@epicformbuilder/admin/images/components/zip.svg?react'
import DateSVG from '@epicformbuilder/admin/images/components/date.svg?react'
import TimeSVG from '@epicformbuilder/admin/images/components/time.svg?react'
/*import ProductSVG from '@epicformbuilder/admin/images/components/product.svg?react'*/
/*import RegistrationSVG from '@epicformbuilder/admin/images/components/registration.svg?react'
import DonationSVG from '@epicformbuilder/admin/images/components/donation.svg?react'*/
/*import MultistepPNG from '@epicformbuilder/admin/images/components/multistep.png'
import PaperPNG from '@epicformbuilder/admin/images/components/paper.png'*/

// Actions
import NotificationSVG from '@epicformbuilder/admin/images/components/subscribtion.svg?react'
import ConfirmationEmailSVG from '@epicformbuilder/admin/images/components/autoresponder.svg?react'
import RedirectSVG from '@epicformbuilder/admin/images/components/redirect.svg?react'
import CaptchaSVG from '@epicformbuilder/admin/images/components/shield-check.svg?react'
import TelegramSVG from '@epicformbuilder/admin/images/components/telegram.svg?react'
import SlackSVG from '@epicformbuilder/admin/images/components/slack.svg?react'
import DiscordSVG from '@epicformbuilder/admin/images/components/discord.svg?react'
/*import ConfirmationSVG from '@epicformbuilder/admin/images/components/confirmation.svg?react'*/

// Add-on catalog icons (src/admin/scenes/Editor/data/addonCatalog.ts). Shared
// by the real tile (once the add-on is active) and its greyed teaser tile —
// icons, labels and links only, no add-on logic lives in core.
import SignatureSVG from '@epicformbuilder/admin/images/components/signaturePad.svg?react'
import FileUploadSVG from '@epicformbuilder/admin/images/components/fileUpload.svg?react'
import PricingSVG from '@epicformbuilder/admin/images/components/pricing.svg?react'
import PayPalSVG from '@epicformbuilder/admin/images/components/paypal.svg?react'
import StripeSVG from '@epicformbuilder/admin/images/components/stripe.svg?react'
import AuthorizeNetSVG from '@epicformbuilder/admin/images/components/authorizenet.svg?react'
import MailchimpSVG from '@epicformbuilder/admin/images/components/mailchimp_monkey.svg?react'
import ZapierSVG from '@epicformbuilder/admin/images/components/zapier.svg?react'
import GoogleSheetsSVG from '@epicformbuilder/admin/images/components/google-sheets.svg?react'
import StepsSVG from '@epicformbuilder/admin/images/components/steps.svg?react'
import CouponSVG from '@epicformbuilder/admin/images/components/coupon.svg?react'
import ShopSVG from '@epicformbuilder/admin/images/components/shop.svg?react'
import WebhookSVG from '@epicformbuilder/admin/images/components/webhook.svg?react'
import BrevoSVG from '@epicformbuilder/admin/images/components/brevo.svg?react'
import KitSVG from '@epicformbuilder/admin/images/components/kit.svg?react'
import MailerLiteSVG from '@epicformbuilder/admin/images/components/mailerlite.svg?react'
import ActiveCampaignSVG from '@epicformbuilder/admin/images/components/activecampaign.svg?react'

// Core components only. Add-on icons come from the add-on registry.
const icons: Record<string, any> = {
  // Fields
  title: TitleSVG,
  subtitle: SubtitleSVG,
  blank: BlankSVG,
  freetext: FreeTextSVG,
  text: TextSVG,
  email: EmailSVG,
  phone: PhoneSVG,
  paragraph: ParagraphSVG,
  checkbox: CheckboxSVG,
  radio: RadioSVG,
  select: SelectSVG,
  confirm: ConsentSVG,
  submit: SubmitSVG,
  fullname: FullNameSVG,
  firstname: FirstNameSVG,
  lastname: LastNameSVG,
  address1: Address1SVG,
  address2: Address2SVG,
  country: CountrySVG,
  state: StateSVG,
  city: CitySVG,
  postcode: PostCodeSVG,
  date: DateSVG,
  time: TimeSVG,

  // Actions
  notification: NotificationSVG,
  autoresponder: ConfirmationEmailSVG,
  redirect: RedirectSVG,
  spamcheck: CaptchaSVG,
  telegram: TelegramSVG,
  slack: SlackSVG,
  discord: DiscordSVG,

  // Add-on catalog (see import block above)
  signature: SignatureSVG,
  file: FileUploadSVG,
  pricing: PricingSVG,
  pricecustom: PricingSVG,
  total: PricingSVG,
  paypal: PayPalSVG,
  stripe: StripeSVG,
  authorizenet: AuthorizeNetSVG,
  mailchimp: MailchimpSVG,
  zapier: ZapierSVG,
  googlesheets: GoogleSheetsSVG,
  multistep: StepsSVG,
  coupon: CouponSVG,
  product: ShopSVG,
  productlist: ShopSVG,
  webhook: WebhookSVG,
  brevo: BrevoSVG,
  kit: KitSVG,
  mailerlite: MailerLiteSVG,
  activecampaign: ActiveCampaignSVG,
}

/** Palette icon for a component: core icon, else the add-on's, else a generic one. */
export const getIcon = ( name: string ): ComponentType =>
  icons[name.toLowerCase()] ?? PluginsLoader.getEditorPart( name )?.icon ?? BlankSVG

export default icons
