import React, { createContext, useState } from 'react'

export type StepContextType = {
    step: number,
    setStep: React.Dispatch<React.SetStateAction<number>>
}

type StepContextProviderProps = {
    children: React.ReactNode
}

const defaultStep = 0

const StepContext = createContext<StepContextType | null>( null );

const StepContextProvider = ( { children }: StepContextProviderProps ) => {
    const [ step, setStep ] = useState( 0 );

    return (
      <StepContext.Provider value={{ step, setStep }}>
        { children }
      </StepContext.Provider>
    )
}

export {
    defaultStep,
    StepContext,
    StepContextProvider
}
