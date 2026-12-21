import { configureStore } from '@reduxjs/toolkit'
import watch from 'redux-watch'
import { reducer, SAVE } from './reducer'
import { save, RESPONSE_LOAD_SUCCESS, UPDATE_LAYOUT_HEIGHT, SETTLE_FORM_LAYOUT } from './form/actions'
import { markFormChanged } from './actions'

const rootReducer = {
  Editor: reducer,
}

/* Loading a form replaces the edited form, the canvas measuring a field sets
   its height to its content, and the grid settling the fields around it moves
   them, but none is an edit: the watcher below runs inside the dispatch, while
   this flag is up. They are saved with the next real edit (the live form only
   uses a height that is taller than the field's minimum). */
const NOT_AN_EDIT = [ RESPONSE_LOAD_SUCCESS, UPDATE_LAYOUT_HEIGHT, SETTLE_FORM_LAYOUT ]
let quiet = false
const notAnEdit = () => next => action => {
  if ( ! NOT_AN_EDIT.includes( action?.type ) ) {
    return next( action )
  }
  quiet = true
  try {
    return next( action )
  } finally {
    quiet = false
  }
}

const store = configureStore( {
  reducer: rootReducer,
  middleware: getDefaultMiddleware => getDefaultMiddleware().concat( notAnEdit ),
} )

/* Only a change to what gets saved is an edit: not re-measuring a field to the same height,
   nor the form.published stamp that publishing adds for the Preview button */
const toSave = form => JSON.stringify( { ...form, published: null } )
const sameForm = ( a, b ) => a === b || toSave( a ) === toSave( b )

let timer = 0
store.subscribe( watch( store.getState, 'Editor.data.form', sameForm )( () => {
  if ( quiet ) {
    return
  }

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
