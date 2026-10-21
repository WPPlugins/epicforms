import React, { createContext, useState } from 'react'

export type SidebarProps = {
    show: {
        fields: boolean,
        actions: boolean,
        settings: boolean,
    },
    settings: {
        id: string,
        fields: boolean,
        actions: boolean,
    }
}

type SidebarContextType = {
    sidebar: SidebarProps,
    setSidebar: React.Dispatch<React.SetStateAction<SidebarProps>>
}

type SidebarContextProviderProps = {
    children: React.ReactNode
}

const defaultSidebar: SidebarProps = {
    show: {
        fields: false,
        actions: false,
        settings: false
    },
    settings: {
        id: '',
        fields: false,
        actions: false
    }
}

const SidebarContext = createContext<SidebarContextType | null>( null );

const SidebarContextProvider = ( { children }: SidebarContextProviderProps ) => {
    const [ sidebar, setSidebar ] = useState<SidebarProps>( defaultSidebar );

    return (
      <SidebarContext.Provider value={{ sidebar, setSidebar }}>
        { children }
      </SidebarContext.Provider>
    )
}

export {
    defaultSidebar,
    SidebarContext,
    SidebarContextProvider
}
