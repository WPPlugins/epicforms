import { useEffect, useState } from 'react'
import { Provider, useDispatch, useSelector } from 'react-redux'

import {
  createStore,
  FAILED,
  IN_PROGRESS,
  SUCCEEDED,
  load,
} from '@epicformbuilder/public/data'
import Form from './scenes/Form'
import { resolveStartingStates } from './scenes/Form/startingState'
import NoForm from './scenes/NoForm'
import Closed from './scenes/Closed'
import { PluginsContextProvider } from '@epicformbuilder/common/contexts/Plugins'
import ConfigurationLoader from '@epicformbuilder/common/services/ConfigurationLoader'
import PluginsLoader from '@epicformbuilder/common/services/PluginsLoader'

function AppContent ({ id, preview }) {

  const [ configurationLoaded, setConfigurationLoaded ] = useState( false )
  const [ pluginsLoaded, setPluginsLoaded ] = useState( false )

  const dispatch = useDispatch()

  const formLoadStatus  = useSelector( store => store.loading )
  const form            = useSelector( store => store.form )
  const submissionToken = useSelector( store => store.submissionToken )
  const closed          = useSelector( store => store.closed )

  // What add-ons want the form to open with (PublicPart.startingState), asked
  // once per loaded form and awaited before the form mounts.
  const [ starting, setStarting ] = useState( null )
  const hasForm = SUCCEEDED === formLoadStatus && Object.keys( form ).length > 0
  useEffect( () => {
    if ( ! hasForm ) return
    let current = true
    resolveStartingStates( PluginsLoader.publicParts(), form, undefined, { preview } ).then( states => { if ( current ) setStarting( { form, states } ) } )
    return () => { current = false }
  }, [ form, hasForm, preview ] )

  // Load configuration, plugins and the form (into Redux through dispatch).
  useEffect(() => {
    ConfigurationLoader.load( "public", id || undefined )
    .then( () => {
      setConfigurationLoaded( true )
      return PluginsLoader.load()
    } )
    .then( () => {
      setPluginsLoaded( true )
      return dispatch( load( id, preview ) )
    } )
  }, [ id, preview ] )

  const isApplicationReady = configurationLoaded
      && pluginsLoaded
      && formLoadStatus

  switch ( isApplicationReady ) {
    case SUCCEEDED:
      /* A closed form shows its message in place of the form. In an editor
         preview the owner also gets the form, with a note above it. */
      if ( closed && Object.keys( form ).length === 0 ) {
        return <Closed closed={ closed } />
      }
      if ( Object.keys( form ).length > 0 && starting?.form !== form ) return null
      return Object.keys( form ).length > 0
          ? <>
              { closed && <Closed closed={ closed } preview /> }
              <Form form={ form } submissionToken={ submissionToken } startingStates={ starting.states } preview={ preview } />
            </>
          : <NoForm />
    case FAILED:
      return <p>Error</p>
    case IN_PROGRESS:
    default:
      return null
  }
}

/**
 * @param preview  True in the block editor and the Elementor editor, never on
 *                 a live page: asks the server for a closed form's fields too.
 */
export default function App ({ id, preview = false } ) {
  // Each mounted widget owns its own store: a shared one would let two forms
  // on the same page overwrite each other's form data and submission token.
  const [ store ] = useState( () => createStore() )

  return (
      <PluginsContextProvider>
        <Provider store={ store }>
          <AppContent id={ id } preview={ preview } />
        </Provider>
      </PluginsContextProvider>
  )
}
