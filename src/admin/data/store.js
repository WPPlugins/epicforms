import { configureStore } from '@reduxjs/toolkit'
import watch from 'redux-watch'
import { reducer, SAVE } from './reducer'
import { save } from './form/actions'
import { markFormChanged } from './actions'

const rootReducer = {
  Editor: reducer,
}

const store = configureStore( {
  reducer: rootReducer,
} )

let timer = 0
store.subscribe( watch( store.getState, 'Editor.data.form' )( () => {
  store.dispatch( markFormChanged() )

  if ( timer ) {
    return
  }

  timer = setTimeout( () => {
    const form = store.getState().Editor.data.form
    SAVE === store.getState().Editor.progress.savingAndPublishing
      && store.dispatch( save( form.id, form ) )
    timer = 0
  }, 5000 )
} ) )

export default store
