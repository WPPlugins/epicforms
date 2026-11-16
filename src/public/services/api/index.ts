import {
    FormType
} from '@epicformbuilder/public/services/api/types'

const fetchInit = () => {
  return {
    headers: {
      'Accept': 'application/json',
      'X-WP-Nonce': window.__EPICFORMBUILDER__.__WP_API__.nonce
    }
  }
}

export function fetchConfiguration(): Promise<{
  __WEBSITE_URL__: string,
  __NAMED_ROUTES__: Map<string, string>,
}> {
  const wpApi = window.__EPICFORMBUILDER__.__WP_API__
  /* .../wp_json/epicforms/v1.0.0/public/config */
  return window.fetch(
    `${ wpApi.root }epicforms/v1.0.0/public/config`,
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
export async function verifyCaptcha(token: string, submission: string, timeoutMs = 10000): Promise<void> {
  const router = window.__EPICFORMBUILDER__.__ROUTER__
  const wpApi = window.__EPICFORMBUILDER__.__WP_API__
  const controller = 'function' === typeof AbortController ? new AbortController() : null
  const timer = controller ? setTimeout(() => controller.abort(), timeoutMs) : null

  try {
    await window.fetch(
      router.urlFor(wpApi.root, 'api.public.captcha.verify', {}, {}),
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
        body: JSON.stringify({ token }),
      }
    )
  } catch {
    // Unreachable or timed out: nothing recorded, the verdict says so.
  } finally {
    if (timer) clearTimeout(timer)
  }
}
