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

/* Only a change to what gets saved is an edit: not re-measuring a field to the same height,
   nor the form.published stamp that publishing adds for the Preview button */
const toSave = form => JSON.stringify( { ...form, published: null } )
const sameForm = ( a, b ) => a === b || toSave( a ) === toSave( b )

let timer = 0
store.subscribe( watch( store.getState, 'Editor.data.form', sameForm )( () => {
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
