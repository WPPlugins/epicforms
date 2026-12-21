import React, { createContext, useEffect, useMemo, useSyncExternalStore } from 'react'
import { useSelector } from 'react-redux'
import {
    getFormSelector,
    getFormHasNonUniqueDataTagsSelector,
    getFormHasWrongNotificationEmailsSelector,
} from '@epicformbuilder/admin/data'
import PluginsLoader from '@epicformbuilder/common/services/PluginsLoader'
import { addonFormSettings } from '../../components/AddonSlots/formSettings'
import validateConfirmationEmail from '@epicformbuilder/admin/editor/components/ConfirmationEmail/validate'
import validateRedirect from '@epicformbuilder/admin/editor/components/Redirect/validate'
import validateSpamCheck from '@epicformbuilder/admin/editor/components/SpamCheck/validate'
import { getSpamCheck, subscribeSpamCheck, watchSpamCheckOnFocus } from '@epicformbuilder/admin/data/spamCheck'
import { getAddonRecheck, subscribeAddonRecheck } from '@epicformbuilder/admin/data/addonRecheck'
import validateAlert from '@epicformbuilder/admin/editor/components/Alert/validate'
import validateFile from '@epicformbuilder/admin/editor/components/File/validate'
import validateTracking from '../../scenes/Editor/scenes/General/validateTracking'
import validateAvailability from '../../scenes/Editor/scenes/General/validateAvailability'

export type ConfigurationWatchContextType = {
    hasNonUniqueDataTags:       boolean
    hasWrongNotificationEmails: boolean
    /** Messages from the form-level checks and core and add-on component `validate()`; non-empty blocks Publish and Preview. */
    addonErrors:                string[]
    /** Advice from component and add-on form settings `warn()`; shown in the header, never blocks Publish or Preview. */
    addonWarnings:              string[]
}

type ConfigurationWatchContextProviderProps = {
    children: React.ReactNode
}

type FormComponent = { component: string }
type EditorForm = { steps: Array<{ fields: FormComponent[] }>, pinned?: FormComponent[], actions: FormComponent[], tracking?: unknown, availability?: unknown }

// Core components validated the same way as an add-on's (see EditorPart.validate).
const CORE_VALIDATORS: Record<string, ( form: any ) => string | null> = {
    File: validateFile,
    Autoresponder: validateConfirmationEmail,
    Redirect: validateRedirect,
    SpamCheck: validateSpamCheck,
    Telegram: validateAlert,
    Slack: validateAlert,
    Discord: validateAlert,
}

/** Runs one component's `validate()` (core's, else the add-on's), surfacing a throw as a message instead of blanking the editor. */
const validateAddon = ( form: EditorForm, component: string ): string | null => {
    const validate = CORE_VALIDATORS[ component ] ?? PluginsLoader.getEditorPart( component )?.validate
    if ( ! validate ) return null
    try {
        return validate( form ) ?? null
    } catch ( error ) {
        console.error( `EpicForms: validator for "${ component }" failed`, error )
        return `"${ component }" could not be validated. Check the add-on is up to date.`
    }
}

/** Runs each add-on form settings section's `validate()` (a repeated id is ignored), surfacing a throw as a message instead of blanking the editor. */
const validateFormSettings = ( form: EditorForm ): Array<string | null> =>
    addonFormSettings().map( section => {
        if ( ! section.validate ) return null
        try {
            return section.validate( form ) ?? null
        } catch ( error ) {
            console.error( `EpicForms: validator for "${ section.title }" failed`, error )
            return `"${ section.title }" could not be validated. Check the add-on is up to date.`
        }
    } )

/** Runs the form-level checks (General tab), then each component's own validation against the whole form, then the add-ons' form settings sections; each message once. */
export const getAddonErrors = ( form: EditorForm ): string[] =>
    [ ...new Set(
        [
            validateTracking( form ),
            ...validateAvailability( form ),
            ...[ ...form.steps.flatMap( s => s.fields ), ...( form.pinned ?? [] ), ...form.actions ]
                .map( c => validateAddon( form, c.component ) ),
            ...validateFormSettings( form ),
        ].filter( Boolean ) as string[]
    ) ]

/** Runs one `warn()`, normalizing its string, array or null to a list; a throw becomes a message instead of blanking the editor. */
const runWarn = ( label: string, warn: ( form: any ) => string[] | string | null | undefined, form: EditorForm ): string[] => {
    try {
        const result = warn( form )
        return ( Array.isArray( result ) ? result : [ result ] ).filter( ( m ): m is string => 'string' === typeof m && '' !== m )
    } catch ( error ) {
        console.error( `EpicForms: warning check for "${ label }" failed`, error )
        return [ `"${ label }" could not be checked. Check the add-on is up to date.` ]
    }
}

/** Advice that never blocks: each component's `warn()` against the whole form, then the add-ons' form settings sections'; each message once. */
export const getAddonWarnings = ( form: EditorForm ): string[] =>
    [ ...new Set( [
        ...[ ...form.steps.flatMap( s => s.fields ), ...( form.pinned ?? [] ), ...form.actions ].flatMap( c => {
            const warn = PluginsLoader.getEditorPart( c.component )?.warn
            return warn ? runWarn( c.component, warn, form ) : []
        } ),
        ...addonFormSettings().flatMap( section => section.warn ? runWarn( section.title, section.warn, form ) : [] ),
    ] ) ]

const ConfigurationWatchContext = createContext<ConfigurationWatchContextType | null>( null );

const ConfigurationWatchContextProvider = ({ children }: ConfigurationWatchContextProviderProps ) => {
    const form                       = useSelector( getFormSelector ) as EditorForm
    const hasNonUniqueDataTags       = useSelector( getFormHasNonUniqueDataTagsSelector )
    const hasWrongNotificationEmails = useSelector( getFormHasWrongNotificationEmailsSelector )
    // The Spam check's Publish block depends on the site's keys, not only the form.
    const spamCheck                  = useSyncExternalStore( subscribeSpamCheck, getSpamCheck )
    // An add-on whose checks read data that arrives later asks for a re-run (editor API `data.recheckAddons()`).
    const addonRecheck               = useSyncExternalStore( subscribeAddonRecheck, getAddonRecheck )
    const addonErrors                = useMemo( () => getAddonErrors( form ), [ form, spamCheck, addonRecheck ] )

    useEffect( () => watchSpamCheckOnFocus(), [] )
    const addonWarnings              = useMemo( () => getAddonWarnings( form ), [ form, addonRecheck ] )

    return (
        <ConfigurationWatchContext.Provider value={{
            hasNonUniqueDataTags,
            hasWrongNotificationEmails,
            addonErrors,
            addonWarnings,
        }}>
            { children }
        </ConfigurationWatchContext.Provider>
    )
}

export {
    ConfigurationWatchContext,
    ConfigurationWatchContextProvider
}
