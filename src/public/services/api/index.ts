import {
    FormType
} from '@epicformbuilder/public/services/api/types'
import { addOnHeaders, restHeaders } from '@epicformbuilder/common/services/requestHeaders'

const fetchInit = () => {
  return {
    headers: restHeaders({ 'Accept': 'application/json' })
  }
}

/**
 * @param formUid  The form the page shows (since 1.6.0), sent as `?form=` so
 *                 a site that keeps forms per owner can tell whose page it
 *                 is. Left out where no form is picked yet.
 */
export function fetchConfiguration(formUid?: string): Promise<{
  __WEBSITE_URL__: string,
  __NAMED_ROUTES__: Map<string, string>,
}> {
  const wpApi = window.__EPICFORMBUILDER__.__WP_API__
  /* .../wp_json/epicforms/v1.0.0/public/config?form=<uid> */
  let url = `${ wpApi.root }epicforms/v1.0.0/public/config`
  if ( formUid ) {
    url += ( wpApi.root.includes('?') ? '&' : '?' ) + 'form=' + encodeURIComponent( formUid )
  }
  return window.fetch(
    url,
      fetchInit()
  )
    .then(data => data.json())
}

/**
 * @param options.preview  True in the block editor and the Elementor editor:
 *                         the server then also sends a closed form's fields
 *                         to its owner (`?preview=1`), with the reason.
 */
export function fetchForm(uid: string, { preview = false }: { preview?: boolean } = {}) {
  const router = window.__EPICFORMBUILDER__.__ROUTER__
  const wpApi = window.__EPICFORMBUILDER__.__WP_API__
  return window.fetch(
      router.urlFor(
          wpApi.root,
          'api.public.form.get',
          { form: uid },
          preview ? { preview: 1 } : {}
      ),
      fetchInit()
  )
      .then(async response => ({
        form: await response.json(),
        submission: response.headers.get('X-Epicforms-Submission') || '',
      }))
}

export async function fetchPublishedForms (): Promise<FormType[]> {
    const router = window.__EPICFORMBUILDER__.__ROUTER__
    const wpApi = window.__EPICFORMBUILDER__.__WP_API__
    const response = await window.fetch(
        router.urlFor(
            wpApi.root,
            'api.admin.forms.published',
            {},
            {
              start: 0,
              limit: 1000,
            }
        ),
        fetchInit()
    )
    const body = await response.json().catch( () => null )
    // A failed request answers with a WP_Error object, which the form pickers
    // can't map over; reject so they can show the error instead of crashing.
    if ( ! response.ok || ! Array.isArray( body ) ) {
        throw new Error( body?.message || 'The list of forms could not be loaded.' )
    }
    return body
}

/**
 * @param headers  Extra request headers, e.g. the spam honeypot's flag. They
 *                 can't replace the content type or the submission token.
 */
export function sendSubmission(form, submission, data, headers: Record<string, string> = {}) {
  const router = window.__EPICFORMBUILDER__.__ROUTER__
  const wpApi = window.__EPICFORMBUILDER__.__WP_API__

  return window.fetch(
    router.urlFor(
      wpApi.root,
      'api.public.form.submission.create',
      { form },
      {}
    ),
    {
      ...fetchInit(),
      method: 'POST',
      headers: {
        ...headers,
        ...addOnHeaders(),
        'Content-Type': 'application/json;charset=utf-8',
        'X-Epicforms-Submission': submission,
      },
      body: JSON.stringify(data)
    }
  )
    .then(async response => {
      const body = await response.json()

      /* A WP_Error (expired token, deleted form, an item the server never
         issued, an addon veto) parses as JSON just as well as a success body
         does, so `response.ok` is the only signal that tells them apart.
         Trusting the body alone reports every server rejection as success. */
      if (!response.ok) {
        return Promise.reject(body)
      }

      return body
    })
}

/**
 * Hands a captcha token to the server, which checks it with the provider and
 * records the result for this submission. Never throws and never says what
 * the provider thought: whatever happens, the form goes on to submit, and the
 * server's spam verdict decides.
 *
 * @since 1.2.0
 */
/**
 * Reports the hidden Spam check's result for one submission: the service's
 * token, or that it was unsure, plus the site key the browser used. Posted to
 * the form's own route (since 1.6.0), whose form the submission token must
 * be for.
 */
export async function verifyCaptcha(formUid: string, result: { token: string } | { unsure: true }, submission: string, siteKey: string, timeoutMs = 10000): Promise<void> {
  const router = window.__EPICFORMBUILDER__.__ROUTER__
  const wpApi = window.__EPICFORMBUILDER__.__WP_API__
  const controller = 'function' === typeof AbortController ? new AbortController() : null
  const timer = controller ? setTimeout(() => controller.abort(), timeoutMs) : null

  try {
    await window.fetch(
      router.urlFor(wpApi.root, 'api.public.captcha.verify', { form: formUid }, {}),
      {
        ...fetchInit(),
        method: 'POST',
        credentials: 'same-origin',
        signal: controller?.signal,
        headers: {
          ...fetchInit().headers,
          'Content-Type': 'application/json;charset=utf-8',
          'X-Epicforms-Submission': submission,
        },
        body: JSON.stringify('token' in result ? { token: result.token, siteKey } : { unsure: true, siteKey }),
      }
    )
  } catch {
    // Unreachable or timed out: nothing recorded, the verdict says so.
  } finally {
    if (timer) clearTimeout(timer)
  }
}
