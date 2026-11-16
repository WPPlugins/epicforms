import React, { createContext, useMemo } from 'react'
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
import validateCaptcha from '@epicformbuilder/admin/editor/components/Captcha/validate'
import validateAlert from '@epicformbuilder/admin/editor/components/Alert/validate'
import validateFile from '@epicformbuilder/admin/editor/components/File/validate'
import validateTracking from '../../scenes/Editor/scenes/General/validateTracking'
import validateAvailability from '../../scenes/Editor/scenes/General/validateAvailability'

export type ConfigurationWatchContextType = {
    hasNonUniqueDataTags:       boolean
    hasWrongNotificationEmails: boolean
    /** Messages from the form-level checks and core and add-on component `validate()`; non-empty blocks Publish and Preview. */
    addonErrors:                string[]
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
    Turnstile: validateCaptcha,
    HCaptcha: validateCaptcha,
    ReCaptchaV3: validateCaptcha,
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

const ConfigurationWatchContext = createContext<ConfigurationWatchContextType | null>( null );

const ConfigurationWatchContextProvider = ({ children }: ConfigurationWatchContextProviderProps ) => {
    const form                       = useSelector( getFormSelector ) as EditorForm
    const hasNonUniqueDataTags       = useSelector( getFormHasNonUniqueDataTagsSelector )
    const hasWrongNotificationEmails = useSelector( getFormHasWrongNotificationEmailsSelector )
    const addonErrors                = useMemo( () => getAddonErrors( form ), [ form ] )

    return (
        <ConfigurationWatchContext.Provider value={{
            hasNonUniqueDataTags,
            hasWrongNotificationEmails,
            addonErrors,
        }}>
            { children }
        </ConfigurationWatchContext.Provider>
    )
}

export {
    ConfigurationWatchContext,
    ConfigurationWatchContextProvider
}
