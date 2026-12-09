import * as ReactHookForm from 'react-hook-form'
import * as ReactRedux from 'react-redux'

import Router from '../../public/Router'
import { fetchConfiguration as fetchPublicConfiguration } from '../../public/services/api'
import { fetchConfiguration as fetchAdminConfiguration } from '../../admin/services/api'
import { Error, Hint, Label } from '@epicformbuilder/public/form/components'
import * as Form from '@epicformbuilder/public/data'
import * as API from '@epicformbuilder/public/services/api'

class ConfigurationLoader {
  private loaded = false

  /**
   * @param formUid  For the public application, the form the page shows
   *                 (since 1.6.0): /config is asked with it. The first form
   *                 on the page names it, as the configuration loads once.
   */
  async load( application: "public" | "admin", formUid?: string ): Promise<void> {
    if ( this.loaded ) return Promise.resolve()

    "public" === application ?
        await this.setGlobalPublicConfiguration( formUid ) :
        await this.setGlobalAdminConfiguration()

    this.loaded  = true
  }

  async setGlobalAdminConfiguration(): Promise<void> {
    const data = await fetchAdminConfiguration()

    window.__EPICFORMBUILDER__ = Object.freeze( {
      ...window.__EPICFORMBUILDER__,
      __USER__: data.__USER__,
      __WP_SETTINGS__: data.__WP_SETTINGS__,
      __NAMED_ROUTES__: data.__NAMED_ROUTES__,
      __ROUTER__: new Router(data.__NAMED_ROUTES__),
      __PLUGINS__: data.__PLUGINS__,
      __FILE_STORAGES__: data.__FILE_STORAGES__ ?? [],
      __MAX_UPLOAD__: data.__MAX_UPLOAD__ ?? 0,
      __SPAM_CHECK__: data.__SPAM_CHECK__ ?? { service: '', siteKeySet: false, secretSet: false },
      __FEATURES__: data.__FEATURES__ ?? {},
      __REACTHOOKFORM__: ReactHookForm,
      __REACTREDUX__: ReactRedux,
      __COMPONENTS__: { Label, Hint, Error },
      __API__: API,
      __DATA__: Form,
    } )
  }

  async setGlobalPublicConfiguration( formUid?: string ): Promise<void> {
    const data = await fetchPublicConfiguration( formUid )

    window.__EPICFORMBUILDER__ = Object.freeze( {
      ...window.__EPICFORMBUILDER__,
      __MADE_BY__: data.__MADE_BY__,
      __HONEYPOT__: data.__HONEYPOT__,
      __NAMED_ROUTES__: data.__NAMED_ROUTES__,
      __ROUTER__: new Router( data.__NAMED_ROUTES__ ),
      __PLUGINS__: data.__PLUGINS__,
      __REACTHOOKFORM__: ReactHookForm,
      __REACTREDUX__: ReactRedux,
      __COMPONENTS__: { Label, Hint, Error },
      __DATA__: Form,
      __API__: API,
    } )
  }
}

export default new ConfigurationLoader()
