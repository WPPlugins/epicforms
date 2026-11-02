import React, { createContext, useEffect, useState } from 'react'
import { useSelector } from 'react-redux'

import { clampStep } from '../../scenes/Editor/data/steps'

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
    const [ wanted, setStep ] = useState( 0 );
    // An add-on's replaceForm (e.g. the AI panel) can leave fewer steps than the
    // one on screen. Every consumer indexes form.steps with this value, so clamp
    // it here, on the same render, and then move the stored step there too.
    const count = useSelector( ( store: any ) => store.Editor.data.form?.steps?.length ?? 1 )
    const step = clampStep( wanted, count )
    useEffect( () => { if ( step !== wanted ) setStep( step ) }, [ step, wanted ] )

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
