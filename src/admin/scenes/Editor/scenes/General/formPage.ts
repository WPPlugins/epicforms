/* What the standalone page endpoints return (see
   admin/class-epicformbuilder-rest-admin-form-page-controller.php). */
export type PageEditor = 'elementor' | 'block'

export type FormPage =
  | { enabled: false }
  | {
      enabled: true
      pageId: number
      link: string
      slug: string
      allowIndexing: boolean
      editor: PageEditor
      editUrl: string
    }

export const EXPLANATION: string[] = [
  'A standalone page is a real page on your site that shows just this form, inside your theme\'s header and footer. Share its link anywhere: an email, a social post, a chat message, or a printed QR code.',
  'Nothing on your site links to it unless you add a link yourself. It isn\'t added to menus, site search or sitemaps, and search engines are asked not to index it unless you switch that on.',
  'Customise page opens it in Elementor when the page was made while Elementor was active, otherwise in the WordPress editor. If you open it in the other editor, the form may disappear (Elementor doesn\'t show WordPress blocks): add the Epic Forms widget or block back.',
  'Turning the page off moves it to the trash, so your changes can be restored by turning it on again. Renaming the form doesn\'t change the link.',
]

export function editorHint( editor: PageEditor ): string {
  return editor === 'elementor'
    ? 'Opens in Elementor, because Elementor is active on this site.'
    : 'Opens in the WordPress editor.'
}

export function qrFileName( slug: string ): string {
  return `${ slug }-qr.png`
}

/* Validates a REST response body. Anything malformed, such as a WP_Error body,
   gives null so the caller keeps its previous state. */
export function toFormPage( data: unknown ): FormPage | null {
  if ( typeof data !== 'object' || data === null ) {
    return null
  }
  const d = data as Record<string, unknown>
  if ( d.enabled === false ) {
    return { enabled: false }
  }
  if (
    d.enabled !== true
    || typeof d.pageId !== 'number'
    || typeof d.link !== 'string'
    || typeof d.slug !== 'string'
    || typeof d.allowIndexing !== 'boolean'
    || ( d.editor !== 'elementor' && d.editor !== 'block' )
    || typeof d.editUrl !== 'string'
  ) {
    return null
  }
  return {
    enabled: true,
    pageId: d.pageId,
    link: d.link,
    slug: d.slug,
    allowIndexing: d.allowIndexing,
    editor: d.editor,
    editUrl: d.editUrl,
  }
}

/* The message to show for a failed request: a WP_Error body with status 400
   (such as an invalid link ending) carries text written for the user. Any
   other failure gives null, and the caller shows its generic text. */
export function requestErrorMessage( data: unknown ): string | null {
  if ( typeof data !== 'object' || data === null ) {
    return null
  }
  const d = data as Record<string, unknown>
  const status = typeof d.data === 'object' && d.data !== null
    ? ( d.data as Record<string, unknown> ).status
    : undefined
  if ( status !== 400 || typeof d.message !== 'string' || d.message.trim() === '' ) {
    return null
  }
  return d.message
}

/* Copies text, resolving whether it worked. The Clipboard API is missing
   where the admin is served over plain HTTP, and the browser may refuse. */
export function copyToClipboard( text: string ): Promise<boolean> {
  if ( typeof navigator === 'undefined' || ! navigator.clipboard?.writeText ) {
    return Promise.resolve( false )
  }
  return navigator.clipboard.writeText( text ).then( () => true, () => false )
}
