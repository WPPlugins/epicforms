import React from 'react'

// Fields
import Title                from '@epicformbuilder/public/form/components/Title'
import Subtitle             from '@epicformbuilder/public/form/components/Subtitle'
import Blank                from '@epicformbuilder/public/form/components/Blank'
import FreeText             from '@epicformbuilder/public/form/components/FreeText'
import Text                 from '@epicformbuilder/public/form/components/Text'
import Email                from '@epicformbuilder/public/form/components/Email'
import Phone                from '@epicformbuilder/public/form/components/Phone'
import Paragraph            from '@epicformbuilder/public/form/components/Paragraph'
import Select               from '@epicformbuilder/public/form/components/Select'
import Checkbox             from '@epicformbuilder/public/form/components/Checkbox'
import Radio                from '@epicformbuilder/public/form/components/Radio'
import Date                 from '@epicformbuilder/public/form/components/Date'
import Time                 from '@epicformbuilder/public/form/components/Time'
import Confirm              from '@epicformbuilder/public/form/components/Confirm'
import Submit               from '@epicformbuilder/public/form/components/Submit'
import FullName             from '@epicformbuilder/public/form/components/FullName'
import FirstName            from '@epicformbuilder/public/form/components/FirstName'
import LastName             from '@epicformbuilder/public/form/components/LastName'
import Address1             from '@epicformbuilder/public/form/components/Address1'
import Address2             from '@epicformbuilder/public/form/components/Address2'
import Country              from '@epicformbuilder/public/form/components/Country'
import State                from '@epicformbuilder/public/form/components/State'
import City                 from '@epicformbuilder/public/form/components/City'
import PostCode             from '@epicformbuilder/public/form/components/PostCode'
import SuccessMessage       from '@epicformbuilder/public/form/components/SuccessMessage'
import FailureMessage       from '@epicformbuilder/public/form/components/FailureMessage'
import ProcessingMessage    from '@epicformbuilder/public/form/components/ProcessingMessage'

import { PluginsContextType } from '@epicformbuilder/common/contexts/Plugins'

const registry: Record<string, React.ComponentType<any>> = {
    // Fields
    Title, Subtitle, Blank, FreeText,
    Text, Email, Phone, Paragraph, Password: null as any, Select, Checkbox, Radio,
    Date, Time, Confirm, Submit,
    FullName, FirstName, LastName, Address1, Address2, Country, State, City, PostCode,

    SuccessMessage, FailureMessage, ProcessingMessage,
}

export const ERROR_COMPONENT_FAILURE = 'Component not found'

export const ERROR_PLUGIN_MISSING = 'Plugin is missing'
export const ERROR_PLUGIN_LOAD_FAILED = 'Plugin failed to load'

export function getComponent(
    name: string,
    pluginsContext: PluginsContextType
) {
    if ( registry[name] ) return registry[name]

    if ( pluginsContext.pluginExists( name ) ) {
        const plugin = pluginsContext.getPlugin( name )
        if ( plugin?.Field ) return plugin.Field
        if ( plugin?.Action ) return plugin.Action
        throw new Error(
            `Component ${name} exists in plugin but is not exported correctly. Field component must be exported as 'Field' from the plugin.`,
            { cause: ERROR_COMPONENT_FAILURE }
        )
    }

    // A *purchased* addon that failed to load must surface as a load error — never
    // fall through to the "not installed" message (which reads as an upsell to a
    // paying customer).
    const loadErr = pluginsContext?.loadError?.( name )
    if ( loadErr ) {
        throw new Error(
            `Plugin "${name}" failed to load: ${loadErr.message}. Try refreshing the page.`,
            { cause: ERROR_PLUGIN_LOAD_FAILED }
        )
    }

    throw new Error(
        `Plugin "${name}" is missing. Check if it is installed and activated`,
        { cause: ERROR_PLUGIN_MISSING }
    )
}

export { default as Label } from '@epicformbuilder/public/form/components/Label'
export { default as Hint } from '@epicformbuilder/public/form/components/Hint'
export { default as Error } from '@epicformbuilder/public/form/components/Error'
export { default as NotFound } from '@epicformbuilder/public/form/components/NotFound'
