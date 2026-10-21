const fetchInit = () => {
  return {
    headers: {
      'Accept': 'application/json',
      'X-WP-Nonce': window.__EPICFORMBUILDER__.__WP_API__.nonce
    }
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

export function fetchForms (start, limit) {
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
    .then(data => data.json())
}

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
    .then(data => data.json())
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

export function deleteSubmission (uid) {
  const router = window.__EPICFORMBUILDER__.__ROUTER__
  const wpApi = window.__EPICFORMBUILDER__.__WP_API__
  return window.fetch(
    router.urlFor(
      wpApi.root,
      'api.admin.submission.delete',
      { submission: uid },
      {}
    ),
    tunnelMethod('DELETE', fetchInit())
  )
    .then(data => data.json())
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
    .then(data => data.json())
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

export function fetchLogFiles() {
  const router = window.__EPICFORMBUILDER__.__ROUTER__
  const wpApi = window.__EPICFORMBUILDER__.__WP_API__

  return window.fetch(
      router.urlFor(
          wpApi.root,
          'api.admin.log.files',
          {},
          {}
      ),
      fetchInit()
  )
  .then( data => data.json() )
}

export async function fetchLogFileContent( file, offset ) {
  const router = window.__EPICFORMBUILDER__.__ROUTER__
  const wpApi = window.__EPICFORMBUILDER__.__WP_API__

  return window.fetch(
      router.urlFor(
          wpApi.root,
          'api.admin.log.file.chunk',
          {},
          { file, offset }
      ),
      fetchInit()
  )
  .then( data => data.json() )
}

