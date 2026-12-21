import { restHeaders } from '@epicformbuilder/common/services/requestHeaders'

const fetchInit = () => {
  return {
    headers: restHeaders({ 'Accept': 'application/json' })
  }
}

/**
 * Sends a PATCH/PUT/DELETE as POST with X-HTTP-Method-Override, which the
 * WordPress REST server honours. Some hosts, proxies and WordPress
 * Playground drop the body of a PATCH/PUT (the save then silently writes
 * nothing), so WordPress's own apiFetch tunnels these methods the same way.
 */
const tunnelMethod = (method, init) => ({
  ...init,
  method: 'POST',
  headers: { ...init.headers, 'X-HTTP-Method-Override': method }
})

export function more(fn, start, limit) {
  return fn.call(this, start, limit)
}

/**
 * Fetches initial configuration and available endpoints.
 * @returns {Promise<any>}
 */
export function fetchConfiguration() {
  const wpApi = window.__EPICFORMBUILDER__.__WP_API__
  /*`.../wp_json/epicforms/v1.0.0/admin/config`,*/
  return window.fetch(
    `${ wpApi.root }epicforms/v1.0.0/admin/config`,
      fetchInit()
  )
    .then(data => data.json())
}

export function fetchRecentStatistics () {
  const router = window.__EPICFORMBUILDER__.__ROUTER__
  const wpApi = window.__EPICFORMBUILDER__.__WP_API__

  return window.fetch(
    router.urlFor(
      wpApi.root,
      'api.admin.statistics.recent.get',
      {},
      {}
    ),
    fetchInit()
  )
    .then(data => data.json())
}

export function realtimeExportSubmissions(form, type, start, end) {
  const router = window.__EPICFORMBUILDER__.__ROUTER__
  const wpApi = window.__EPICFORMBUILDER__.__WP_API__
  const queryParameters = {}
  return window.fetch(
    router.urlFor(
      wpApi.root,
      'api.admin.form.export.realtime',
      { form, type, start, end },
      queryParameters
    ),
    {
      ...fetchInit(),
      method: 'POST'
    }
  )
}

/**
 * Deletes one of a form's exports, its file and its record.
 *
 * @since 1.7.0
 * @returns {Promise<void>} Rejects when it couldn't be deleted.
 */
export function deleteExport (form, exportUid) {
  const router = window.__EPICFORMBUILDER__.__ROUTER__
  const wpApi = window.__EPICFORMBUILDER__.__WP_API__

  return window.fetch(
    router.urlFor(wpApi.root, 'api.admin.form.export.delete', { form, export: exportUid }, {}),
    tunnelMethod('DELETE', fetchInit())
  )
    .then(jsonOrReject)
    .then(() => undefined)
}

/**
 * How many submissions an export of these days would hold (spam isn't exported).
 *
 * @since 1.7.0
 * @returns {Promise<{count: number}>}
 */
export function fetchExportCount (form, start, end) {
  const router = window.__EPICFORMBUILDER__.__ROUTER__
  const wpApi = window.__EPICFORMBUILDER__.__WP_API__

  return window.fetch(
    router.urlFor(wpApi.root, 'api.admin.form.count', { form, start, end }, {}),
    fetchInit()
  )
    .then(jsonOrReject)
}

export function fetchExports(uid, start, limit) {
  const router = window.__EPICFORMBUILDER__.__ROUTER__
  const wpApi = window.__EPICFORMBUILDER__.__WP_API__
  const queryParameters = Object.assign(
    {},
    start && { start },
    limit && { limit }
  )

  return window.fetch(
    router.urlFor(
      wpApi.root,
      'api.admin.forms.exports',
      { form: uid },
      queryParameters
    ),
    fetchInit()
  )
    .then(data => data.json())
}

export function fetchRecentSubmissions (start, limit) {
  const router = window.__EPICFORMBUILDER__.__ROUTER__
  const wpApi = window.__EPICFORMBUILDER__.__WP_API__
  const queryParameters = Object.assign(
    {},
    start && { start },
    limit && { limit }
  )

  return window.fetch(
    router.urlFor(
      wpApi.root,
      'api.admin.submissions.recent.get',
      {},
      queryParameters
    ),
    fetchInit()
  )
    .then(data => data.json())
}

export function fetchSubmission (uid) {
  const router = window.__EPICFORMBUILDER__.__ROUTER__
  const wpApi = window.__EPICFORMBUILDER__.__WP_API__
  return window.fetch(
    router.urlFor(
      wpApi.root,
      'api.admin.submission.get',
      { response: uid },
      {}
    ),
    fetchInit()
  )
    .then(data => data.json())
}

export function fetchSubmissions (uid, start, limit) {
  const router = window.__EPICFORMBUILDER__.__ROUTER__
  const wpApi = window.__EPICFORMBUILDER__.__WP_API__
  const queryParameters = Object.assign(
    {},
    start && { start },
    limit && { limit }
  )

  return window.fetch(
    router.urlFor(
      wpApi.root,
      'api.admin.forms.submissions',
      { form: uid },
      queryParameters
    ),
    fetchInit()
  )
    .then(data => data.json())
}

export function fetchForms (start, limit, search) {
  const router = window.__EPICFORMBUILDER__.__ROUTER__
  const wpApi = window.__EPICFORMBUILDER__.__WP_API__
  const term = 'string' === typeof search ? search.trim() : ''
  const queryParameters = Object.assign(
    {},
    start && { start },
    limit && { limit },
    term && { search: term }
  )

  return window.fetch(
    router.urlFor(
      wpApi.root,
      'api.admin.forms',
      {},
      queryParameters
    ),
    fetchInit()
  )
    .then(data => data.json())
}

export function fetchForm (uid) {
  const router = window.__EPICFORMBUILDER__.__ROUTER__
  const wpApi = window.__EPICFORMBUILDER__.__WP_API__
  return window.fetch(
    router.urlFor(
      wpApi.root,
      'api.admin.forms.get',
      { form: uid },
      {}
    ),
    fetchInit()
  )
    .then(data => data.json())
}

export function fetchFormDraft (uid) {
  const router = window.__EPICFORMBUILDER__.__ROUTER__
  const wpApi = window.__EPICFORMBUILDER__.__WP_API__
  return window.fetch(
    router.urlFor(
      wpApi.root,
      'api.admin.form.draft.get',
      { form: uid },
      {}
    ),
    fetchInit()
  )
    .then(data => data.json())
}

/**
 * A form's statistics for those days. Rejects with the server's error, so
 * the page shows it rather than zeros.
 */
export function fetchFormStatistics (uid, start, end) {
  const router = window.__EPICFORMBUILDER__.__ROUTER__
  const wpApi = window.__EPICFORMBUILDER__.__WP_API__
  return window.fetch(
    router.urlFor(
      wpApi.root,
      'api.admin.forms.statistics',
      { form: uid, start, end },
      {}
    ),
    fetchInit()
  )
    .then(jsonOrReject)
}

/* A refused create (an add-on's cap, say) answers with a WP_Error: reject
   with its message so the popup can show it. */
const NOT_CREATED = 'The form wasn’t created. Please try again.'
const createdOrError = response => response.json().catch(() => null).then(body =>
  response.ok ? body : Promise.reject(new Error(body?.message || NOT_CREATED))
)

export function createForm (name, description, alias) {
  const router = window.__EPICFORMBUILDER__.__ROUTER__
  const wpApi = window.__EPICFORMBUILDER__.__WP_API__
  const init = fetchInit()
  return window.fetch(
    router.urlFor(
      wpApi.root,
      'api.admin.forms.create',
      {},
      {}
    ),
    Object.assign(
      init,
      {
        method: 'POST',
        body: JSON.stringify({ name, description, alias }),
        headers: Object.assign(
          init.headers,
          {
            'Content-Type': 'application/json;charset=utf-8'
          }
        )
      }
    )
  )
    .then(createdOrError)
}

export function updateFormDraft(uid, data) {
  const router = window.__EPICFORMBUILDER__.__ROUTER__
  const wpApi = window.__EPICFORMBUILDER__.__WP_API__
  /* @TODO: this is kinda hack but to rewrite everything is too complicated */
  const { published, ...payload } = data
  const init = fetchInit()
  return window.fetch(
    router.urlFor(
      wpApi.root,
      'api.admin.form.draft.update',
      { form: uid },
      {}
    ),
    tunnelMethod('PATCH', Object.assign(
      init,
      {
        body: JSON.stringify(payload),
        headers: Object.assign(
          init.headers,
          {
            'Content-Type': 'application/json;charset=utf-8'
          }
        )
      }
    ))
  )
    .then(data => data.json())
}

export function publishFormDraft(uid) {
  const router = window.__EPICFORMBUILDER__.__ROUTER__
  const wpApi = window.__EPICFORMBUILDER__.__WP_API__
  const init = fetchInit()
  return window.fetch(
    router.urlFor(
      wpApi.root,
      'api.admin.form.draft.publish',
      { form: uid },
      {}
    ),
    Object.assign(
      init,
      {
        method: 'POST',
        headers: Object.assign(
          init.headers,
          {
            'Content-Type': 'application/json;charset=utf-8'
          }
        )
      }
    )
  )
    .then(data => data.json())
}

export function updateFormPartName (form, data) {
  const router = window.__EPICFORMBUILDER__.__ROUTER__
  const wpApi = window.__EPICFORMBUILDER__.__WP_API__
  const init = fetchInit()
  return window.fetch(
    router.urlFor(
      wpApi.root,
      'api.admin.forms.name',
      { form },
      {}
    ),
    tunnelMethod('PATCH', Object.assign(
      init,
      {
        body: JSON.stringify(data),
        headers: Object.assign(
          init.headers,
          {
            'Content-Type': 'application/json;charset=utf-8'
          }
        )
      }
    ))
  )
    .then(data => data.json())
}

/* A form's standalone page: fetch, create or restore, update, remove. */
function formPageRequest (uid, route, method, body) {
  const router = window.__EPICFORMBUILDER__.__ROUTER__
  const wpApi = window.__EPICFORMBUILDER__.__WP_API__
  const init = fetchInit()
  const options = body === undefined
    ? init
    : Object.assign(
      init,
      {
        body: JSON.stringify(body),
        headers: Object.assign(
          init.headers,
          {
            'Content-Type': 'application/json;charset=utf-8'
          }
        )
      }
    )
  return window.fetch(
    router.urlFor(
      wpApi.root,
      route,
      { form: uid },
      {}
    ),
    method === 'GET' || method === 'POST' ? { ...options, method } : tunnelMethod(method, options)
  )
    .then(r => r.json())
}

export function fetchFormPage (uid) {
  return formPageRequest(uid, 'api.admin.forms.page.get', 'GET')
}

export function enableFormPage (uid) {
  return formPageRequest(uid, 'api.admin.forms.page.enable', 'POST')
}

export function updateFormPage (uid, data) {
  return formPageRequest(uid, 'api.admin.forms.page.update', 'PATCH', data)
}

export function disableFormPage (uid) {
  return formPageRequest(uid, 'api.admin.forms.page.disable', 'DELETE')
}

/* The "Accepting entries" switch: one route, read with GET, changed with PUT. */
export function fetchAccepting (uid) {
  return formPageRequest(uid, 'api.admin.forms.accepting', 'GET')
}

export function setAccepting (uid, accepting) {
  return formPageRequest(uid, 'api.admin.forms.accepting', 'PUT', { accepting })
}

export function deleteForm (uid) {
  const router = window.__EPICFORMBUILDER__.__ROUTER__
  const wpApi = window.__EPICFORMBUILDER__.__WP_API__
  return window.fetch(
    router.urlFor(
      wpApi.root,
      'api.admin.forms.delete',
      { form: uid },
      {}
    ),
    tunnelMethod('DELETE', fetchInit())
  )
    .then(data => data.json())
}

/**
 * Deletes a submission. An inbox entry is soft-deleted; a spam entry is
 * deleted for good with its uploaded files, and comes back with
 * `{ result: false, filesKept: [...] }` when a file couldn't be removed,
 * unless `force` deletes it anyway.
 */
export function deleteSubmission (uid, force = false) {
  const router = window.__EPICFORMBUILDER__.__ROUTER__
  const wpApi = window.__EPICFORMBUILDER__.__WP_API__
  return window.fetch(
    router.urlFor(
      wpApi.root,
      'api.admin.submission.delete',
      { submission: uid },
      force ? { force: 1 } : {}
    ),
    tunnelMethod('DELETE', fetchInit())
  )
    .then(data => data.json())
}

/* A WP_Error parses as JSON too: reject it so callers can show its message. */
const jsonOrReject = response => response.json().catch(() => ({})).then(body =>
  response.ok ? body : Promise.reject(body)
)

/**
 * One page of the spam folder, grouped by day like the inbox lists.
 *
 * @param form   Form uid, or null for every form.
 */
export function fetchSpam (form, start, limit) {
  const router = window.__EPICFORMBUILDER__.__ROUTER__
  const wpApi = window.__EPICFORMBUILDER__.__WP_API__
  const queryParameters = Object.assign(
    {},
    form && { form },
    start && { start },
    limit && { limit }
  )

  return window.fetch(
    router.urlFor(wpApi.root, 'api.admin.spam.get', {}, queryParameters),
    fetchInit()
  )
    .then(jsonOrReject)
}

/** How many entries the spam folder holds: `{ count }`. */
export function fetchSpamCount (form) {
  const router = window.__EPICFORMBUILDER__.__ROUTER__
  const wpApi = window.__EPICFORMBUILDER__.__WP_API__

  return window.fetch(
    router.urlFor(wpApi.root, 'api.admin.spam.count', {}, form ? { form } : {}),
    fetchInit()
  )
    .then(jsonOrReject)
}

/**
 * The Dashboard's status line: unread, today's and spam entries across all forms.
 *
 * @since 1.7.0
 * @returns {Promise<{unread: number, today: number, spam: number}>}
 */
export function fetchSubmissionsSummary () {
  const router = window.__EPICFORMBUILDER__.__ROUTER__
  const wpApi = window.__EPICFORMBUILDER__.__WP_API__

  return window.fetch(
    router.urlFor(wpApi.root, 'api.admin.submissions.summary', {}, {}),
    fetchInit()
  )
    .then(jsonOrReject)
}

/** Moves an inbox entry to the spam folder. */
export function markSpam (uid) {
  const router = window.__EPICFORMBUILDER__.__ROUTER__
  const wpApi = window.__EPICFORMBUILDER__.__WP_API__

  return window.fetch(
    router.urlFor(wpApi.root, 'api.admin.submission.spam', { submission: uid }, {}),
    { ...fetchInit(), method: 'POST' }
  )
    .then(jsonOrReject)
}

/** Moves a spam entry to the inbox: `{ result, notified, message }`. */
export function notSpam (uid) {
  const router = window.__EPICFORMBUILDER__.__ROUTER__
  const wpApi = window.__EPICFORMBUILDER__.__WP_API__

  return window.fetch(
    router.urlFor(wpApi.root, 'api.admin.submission.not-spam', { submission: uid }, {}),
    { ...fetchInit(), method: 'POST' }
  )
    .then(jsonOrReject)
}

/**
 * Sends one email (or add-on action) of an entry again, with the latest
 * published form's settings: `{ result, actionLog: { rows, blocked } }`.
 */
export function resendAction (uid, actionId) {
  const router = window.__EPICFORMBUILDER__.__ROUTER__
  const wpApi = window.__EPICFORMBUILDER__.__WP_API__

  return window.fetch(
    router.urlFor(wpApi.root, 'api.admin.submission.action.resend', { submission: uid, action: actionId }, {}),
    { ...fetchInit(), method: 'POST' }
  )
    .then(jsonOrReject)
}

/**
 * Sends a test message with a Telegram, Slack or Discord alert's settings as
 * they are in the editor, published or not. The token or webhook link goes
 * to this site only. Resolves `{ result, message }`; rejects `{ message }`.
 *
 * @param {{ component: string, botToken?: string, chatId?: string, webhookUrl?: string, formTitle?: string }} settings
 */
export function testAlert (settings) {
  const router = window.__EPICFORMBUILDER__.__ROUTER__
  const wpApi = window.__EPICFORMBUILDER__.__WP_API__
  const init = fetchInit()

  return window.fetch(
    router.urlFor(wpApi.root, 'api.admin.alerts.test', {}, {}),
    {
      ...init,
      method: 'POST',
      headers: { ...init.headers, 'Content-Type': 'application/json;charset=utf-8' },
      body: JSON.stringify(settings),
    }
  )
    .then(jsonOrReject)
}

/**
 * Deletes the spam folder for good (one form's, or every form's), repeating
 * the request while the server says there is more.
 *
 * @return Promise<{ removed, kept }>
 */
export async function deleteAllSpam (form) {
  const router = window.__EPICFORMBUILDER__.__ROUTER__
  const wpApi = window.__EPICFORMBUILDER__.__WP_API__
  const total = { removed: 0, kept: 0 }

  for ( let pass = 0; pass < 100; pass++ ) {
    const body = await window.fetch(
      router.urlFor(wpApi.root, 'api.admin.spam.delete', {}, form ? { form } : {}),
      tunnelMethod('DELETE', fetchInit())
    )
      .then(jsonOrReject)

    total.removed += body.removed || 0
    total.kept += body.kept || 0

    if ( ! body.more ) break
  }

  return total
}

export function getNumberOfPublishedForms () {
  const router = window.__EPICFORMBUILDER__.__ROUTER__
  const wpApi = window.__EPICFORMBUILDER__.__WP_API__
  return window.fetch(
    router.urlFor(
      wpApi.root,
      'api.admin.forms.published-number',
      {},
      {}
    ),
    fetchInit()
  )
    .then(data => data.json())
    .then(data => data.number)
}

export function updateTimezoneSettings (timezone) {
  const router = window.__EPICFORMBUILDER__.__ROUTER__
  const wpApi = window.__EPICFORMBUILDER__.__WP_API__
  const init = fetchInit()
  return window.fetch(
    router.urlFor(
      wpApi.root,
      'api.admin.settings.timezone.update',
      {},
      {}
    ),
    tunnelMethod('PATCH', Object.assign(
      init,
      {
        body: JSON.stringify({ timezone }),
        headers: Object.assign(
          init.headers,
          {
            'Content-Type': 'application/json;charset=utf-8'
          }
        )
      }
    ))
  )
    .then(data => data.json())
}

export function duplicateForm (formUid, data) {
  const router = window.__EPICFORMBUILDER__.__ROUTER__
  const wpApi = window.__EPICFORMBUILDER__.__WP_API__
  const init = fetchInit()
  return window.fetch(
    router.urlFor(
      wpApi.root,
      'api.admin.form.draft.clone',
      { form: formUid  },
      {}
    ),
    Object.assign(
      init,
      {
        method: 'POST',
        body: JSON.stringify(data),
        headers: Object.assign(
          init.headers,
          {
            'Content-Type': 'application/json;charset=utf-8'
          }
        )
      }
    )
  )
    .then(createdOrError)
}

export async function fetchSettings() {
  const router = window.__EPICFORMBUILDER__.__ROUTER__
  const wpApi = window.__EPICFORMBUILDER__.__WP_API__
  return window.fetch(
      router.urlFor(
          wpApi.root,
          'api.admin.settings.get',
          {},
          {}
      ),
      fetchInit()
  )
  .then( data => data.json() )
}

export function updateSettings( settings ) {
  const router = window.__EPICFORMBUILDER__.__ROUTER__
  const wpApi = window.__EPICFORMBUILDER__.__WP_API__

  return window.fetch(
      router.urlFor(
          wpApi.root,
          'api.admin.settings.update',
          {},
          {}
      ),
      {
        ...tunnelMethod( 'PATCH', fetchInit() ),
        body: JSON.stringify( settings )
      }
  )
  .then( data => data.json() )
}

/**
 * Checks the site's spam check keys with the service and saves them.
 * Resolves `{ check: 'valid' | 'unreachable', spam_check }`; rejects with
 * the server's message when the keys are refused.
 */
export async function saveSpamCheck( body ) {
  const router = window.__EPICFORMBUILDER__.__ROUTER__
  const wpApi = window.__EPICFORMBUILDER__.__WP_API__
  const init = fetchInit()

  const response = await window.fetch(
    router.urlFor( wpApi.root, 'api.admin.settings.spamCheck', {}, {} ),
    {
      ...init,
      method: 'POST',
      headers: { ...init.headers, 'Content-Type': 'application/json' },
      body: JSON.stringify( body ),
    }
  )
  const data = await response.json().catch( () => null )

  if ( ! response.ok || ! data?.result ) {
    throw new Error( data?.message || 'The keys could not be saved. Please try again.' )
  }

  return data
}

/**
 * The problems found in the last 7 days, explained in plain words.
 * Resolves `{ problems, quiet, debugUntil, since }`.
 */
export function fetchLogProblems() {
  const router = window.__EPICFORMBUILDER__.__ROUTER__
  const wpApi = window.__EPICFORMBUILDER__.__WP_API__

  return window.fetch(
      router.urlFor( wpApi.root, 'api.admin.log.problems', {}, {} ),
      fetchInit()
  )
  .then( response => {
    if ( ! response.ok ) {
      throw new Error( 'The problems could not be loaded.' )
    }
    return response.json()
  } )
}

/**
 * Marks a problem as sorted; it comes back only if it happens again later.
 */
export async function markLogSorted( key, last ) {
  const router = window.__EPICFORMBUILDER__.__ROUTER__
  const wpApi = window.__EPICFORMBUILDER__.__WP_API__
  const init = fetchInit()

  const response = await window.fetch(
    router.urlFor( wpApi.root, 'api.admin.log.sorted', {}, {} ),
    {
      ...init,
      method: 'POST',
      headers: { ...init.headers, 'Content-Type': 'application/json' },
      body: JSON.stringify( { key, last } ),
    }
  )

  if ( ! response.ok ) {
    throw new Error( 'The problem could not be marked as sorted.' )
  }
}

/**
 * The log files kept for this site, newest day first.
 * Resolves `[ { day, name, size, download } ]`.
 */
export function fetchLogDays() {
  const router = window.__EPICFORMBUILDER__.__ROUTER__
  const wpApi = window.__EPICFORMBUILDER__.__WP_API__

  return window.fetch(
      router.urlFor( wpApi.root, 'api.admin.log.days', {}, {} ),
      fetchInit()
  )
  .then( data => data.json() )
}

