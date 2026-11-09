/**
 * Whether the browser may be sent to this Redirect URL: an absolute http(s)
 * address with no whitespace. Anything else (a `javascript:` URL, which would
 * run script in the visitor's page, another scheme, a relative or empty
 * value) is refused. The server applies the same test before a Redirect
 * reaches the public form
 * (Epicformbuilder_Models_Form_Json_Action_Redirect_After_Submit::safe_url()),
 * and the editor refuses to publish a URL that fails it.
 */
export function isSafeRedirect( url: unknown ): boolean {
  return 'string' === typeof url && /^https?:\/\/\S+$/i.test( url )
}
