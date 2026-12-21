import { useSelector, useDispatch } from 'react-redux'
import { Label, Hint, Required, DataTag, Placeholder, HelpCenter, SettingsTab } from '@epicformbuilder/admin/editor/components'
import HowToLink from '@epicformbuilder/admin/editor/components/HowToLink'
import QuillEditor from '@epicformbuilder/admin/editor/components/QuillEditor'
import Options from '@epicformbuilder/admin/editor/components/Options'
import {
  updateComponentProperty, updateComponentProperties, updateAllComponentsProperty,
  updateActionProperty, getFormSelector, getTypeTagsSelector,
  replaceForm, addPinned, removePinned, updatePinnedProperty, getPinnedSelector,
} from '@epicformbuilder/admin/data'
import { recheckAddons } from '@epicformbuilder/admin/data/addonRecheck'
import useStep from '@epicformbuilder/admin/hooks/Step'
import usePopup from './hooks/Popup'
import { TitleRow, Panel, PanelHead, Tabs, Button, TextActions, Switch, Count, Empty, DataTable } from './components/Kit'

/**
 * Editor building blocks for add-on editor code. A separate, unfrozen global,
 * because `__EPICFORMBUILDER__` is frozen. Must run before add-ons load.
 */
export function exposeEditorApi(): void {
  ;( window as any ).__EPICFORMBUILDER_EDITOR__ = {
    components: { Label, Hint, Required, DataTag, Placeholder, HelpCenter, SettingsTab, HowToLink, QuillEditor, Options },
    data: {
      updateComponentProperty, updateComponentProperties, updateAllComponentsProperty, updateActionProperty, getFormSelector, getTypeTagsSelector,
      replaceForm, addPinned, removePinned, updatePinnedProperty, getPinnedSelector,
      // Since 1.7.0: re-run every validate()/warn() when an add-on's own data changes.
      recheckAddons,
    },
    react: { useSelector, useDispatch, useStep, usePopup },
    // Since 1.7.0: the admin kit, for add-on admin pages (docs/hooks.md "Admin kit").
    kit: { TitleRow, Panel, PanelHead, Tabs, Button, TextActions, Switch, Count, Empty, DataTable },
  }
}
