import {useCallback, useContext} from 'react'

import { defaultSidebar, SidebarProps, SidebarContext } from '../../contexts/Sidebar'

type SidebarHookType = {
    sidebar: SidebarProps,
    addField: () => void,
    editField: ( id: string ) => void,
    addAction: () => void,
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
        addField: () =>
            setSidebar({
                show: { ...sidebar.show, settings: false, fields: true },
                settings: { ...sidebar.settings, id: '', fields: false, actions: false }
            }),
        editField: ( id ) =>
            setSidebar({
                show: { ...sidebar.show, settings: true, fields: false },
                settings: { ...sidebar.settings, id, fields: true, actions: false }
            }),
        addAction: () =>
            setSidebar({
                show: { ...sidebar.show, settings: false, actions: true },
                settings: { ...sidebar.settings, id: '', fields: false, actions: false }
            }),
        editAction: ( id ) =>
            setSidebar({
                show: { ...sidebar.show, settings: true, actions: false },
                settings: { ...sidebar.settings, id, fields: false, actions: true }
            }),
        close: useCallback(() =>
            setSidebar( defaultSidebar ),
            []),
    }
}
