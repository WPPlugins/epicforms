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

export function fetchForm(uid: string) {
  const router = window.__EPICFORMBUILDER__.__ROUTER__
  const wpApi = window.__EPICFORMBUILDER__.__WP_API__
  return window.fetch(
      router.urlFor(
          wpApi.root,
          'api.public.form.get',
          { form: uid },
          {}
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

export function sendSubmission(form, submission, data) {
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
