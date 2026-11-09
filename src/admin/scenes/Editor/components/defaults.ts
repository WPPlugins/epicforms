import PluginsLoader from '@epicformbuilder/common/services/PluginsLoader'

import componentDefaults from './defaults.json'

type ComponentDefaults = { properties: Record<string, any>, layout?: Record<string, any> }

// Core components only: what a new one starts with. Add-on defaults come from
// the add-on registry. The JSON is the single source: the server reads it too
// (Epicformbuilder_Services_Form_Defaults), so forms built outside the editor
// (AI agents, the Abilities API) get the same properties. The File field's
// limits mirror Epicformbuilder_Models_Form_Json_Field_File_Upload, which
// enforces them on every upload; its error texts use Uppy's `%{…}` placeholders.
// Redirect starts switched off; Autoresponder is the Confirmation email.
const defaults: Record<string, ComponentDefaults> = componentDefaults

export const getDefaults = ( name: string ): ComponentDefaults =>
  defaults[name] ?? PluginsLoader.getEditorPart( name )?.defaults ?? { properties: {} }

export default defaults
