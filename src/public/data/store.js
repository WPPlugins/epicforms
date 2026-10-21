import { configureStore } from '@reduxjs/toolkit'
import { reducer } from './reducer'

export const createStore = () => configureStore({ reducer })

// Kept for backwards compatibility; prefer createStore() so each mounted form
// owns its state. A shared store lets two forms on one page overwrite each
// other's form data and submission token.
const store = createStore()

export default store
