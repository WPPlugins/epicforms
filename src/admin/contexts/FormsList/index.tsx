import React, { createContext, useEffect, useState } from 'react'

import { fetchForms, more } from '../../services/api'

export type FormType = {
  uid: string,
  title: string,
  description: string,
  publishedUTC: string,
  pageLink?: string,
  statistics: {
    day: number,
    week: number,
    month: number
  }
}

type LoaderType = {
  loading: boolean,
  more: boolean,
  start: number,
}

export type FormsListContextType = {
  forms: FormType[],
  addForm: ( form: FormType ) => void,
  updateForm: ( uid: string, title: string, description: string ) => void,
  removeForm: ( uid: string ) => void,
  loadMore: () => void,
  loading: boolean,
  more: boolean,
  start: number,
}

type FormsListContextProviderProps = {
  children: React.ReactNode
}

const FormsListContext = createContext<FormsListContextType | null>( null )

const defaultLoaderState: LoaderType = {
  loading: true,
  more: false,
  start: 0,
}

export const FORMS_PER_REQUEST = 12

const FormsListContextProvider = ({ children }: FormsListContextProviderProps ) => {
  const [ forms, setForms ] = useState<FormType[]>( [] );
  const [ loader, setLoader ] = useState<LoaderType>( defaultLoaderState );

  const { start } = loader

  useEffect(() => {
    more(fetchForms, start, FORMS_PER_REQUEST)
        .then((forms: FormType[]) => {
          setForms( forms )
          setLoader({
            loading: false,
            start: FORMS_PER_REQUEST,
            more: forms.length === FORMS_PER_REQUEST,
          })
        })
  }, [] )

  const addForm = ( form: FormType ) => {
    setForms( ( prev ) => {
      const newForms = prev.filter( ( f ) => f.uid !== form.uid )
      return [ ...newForms, form ]
    } )
  }

  const updateForm = ( uid: string, title: string, description: string ) => {
    setForms( ( prev ) => {
      return prev.map( ( f ) => {
        return f.uid === uid
            ? { ...f, title, description }
            : f
      } )
    } )
  }

  const removeForm = ( uid: string ) => {
    setForms( ( prev ) => prev.filter( ( f ) => f.uid !== uid ) )
  }

  const loadMore = () => {
    more(fetchForms, start, FORMS_PER_REQUEST)
        .then((forms: FormType[]) => {

          setForms( ( prev ) => {
            const newForms = prev.filter( ( f ) => !forms.find( ( form ) => form.uid === f.uid ) )
            return [ ...newForms, ...forms ]
          })

          setLoader( (prev ) => {
            return {
              ...prev,
              start: prev.start + FORMS_PER_REQUEST,
              more: forms.length === FORMS_PER_REQUEST,
            }
          })
        })
  }

  return (
      <FormsListContext.Provider value={{ forms, addForm, updateForm, removeForm, loadMore, ...loader }}>
        { children }
      </FormsListContext.Provider>
  )
}

export {
  FormsListContext,
  FormsListContextProvider,
}
