import React, { createContext, useEffect, useState } from 'react'

import { fetchForms } from '../../services/api'

export type FormType = {
  uid: string,
  title: string,
  description: string,
  publishedUTC: string,
  pageLink?: string,
  unread?: number,
  lastEntryUTC?: number | null,
  unpublishedChanges?: boolean,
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
  search: string,
  setSearch: ( term: string ) => void,
  loading: boolean,
  more: boolean,
  start: number,
  /* The last Load more failed; more stays true, so it can be tried again. */
  moreFailed: boolean,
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
  const [ moreFailed, setMoreFailed ] = useState( false )

  const { start } = loader
  const [ search, setSearchTerm ] = useState( '' )

  /* The first page, for the current search; a newer search wins over a slower older one. */
  const latest = React.useRef( 0 )
  const loadFirst = ( term: string ) => {
    const ticket = ++latest.current
    setMoreFailed( false )
    setLoader( prev => ( { ...prev, loading: true } ) )
    fetchForms( 0, FORMS_PER_REQUEST, term )
        .then( ( forms: FormType[] ) => {
          if ( ticket !== latest.current ) {
            return
          }
          setForms( forms )
          setLoader( {
            loading: false,
            start: FORMS_PER_REQUEST,
            more: forms.length === FORMS_PER_REQUEST,
          } )
        } )
        .catch( () => {
          if ( ticket === latest.current ) {
            setLoader( { loading: false, start: 0, more: false } )
          }
        } )
  }

  useEffect( () => {
    loadFirst( '' )
  }, [] )

  const setSearch = ( term: string ) => {
    setSearchTerm( term )
    loadFirst( term )
  }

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

  /* The next page of the current search. A search started meanwhile takes a
     new ticket, so this page, of the old search, is dropped. */
  const loadMore = () => {
    const ticket = latest.current
    setMoreFailed( false )
    fetchForms( start, FORMS_PER_REQUEST, search )
        .then((forms: FormType[]) => {
          if ( ticket !== latest.current ) {
            return
          }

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
        .catch( () => {
          if ( ticket === latest.current ) {
            setMoreFailed( true )
          }
        } )
  }

  return (
      <FormsListContext.Provider value={{ forms, addForm, updateForm, removeForm, loadMore, search, setSearch, moreFailed, ...loader }}>
        { children }
      </FormsListContext.Provider>
  )
}

export {
  FormsListContext,
  FormsListContextProvider,
}
