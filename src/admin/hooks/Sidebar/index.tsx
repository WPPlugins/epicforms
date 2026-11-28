import {useCallback, useContext} from 'react'

import { defaultSidebar, SidebarProps, SidebarContext } from '../../contexts/Sidebar'

/* The editor's selection: which field or action the right-hand panel edits.
   The lists of fields and actions to add are always open on the left. */
type SidebarHookType = {
    sidebar: SidebarProps,
    editField: ( id: string ) => void,
    editAction: ( id: string ) => void,
    close: () => void,
}

export default function useSidebar(): SidebarHookType {
    const context = useContext( SidebarContext )
    if ( !context ) {
        throw new Error( 'useSidebar must be used within a SidebarProvider' )
    }

    const { sidebar, setSidebar } = context

    return {
        sidebar,
        editField: ( id ) =>
            setSidebar({
                show: { fields: false, actions: false, settings: true },
                settings: { id, fields: true, actions: false }
            }),
        editAction: ( id ) =>
            setSidebar({
                show: { fields: false, actions: false, settings: true },
                settings: { id, fields: false, actions: true }
            }),
        close: useCallback(() =>
            setSidebar( defaultSidebar ),
            []),
    }
}
