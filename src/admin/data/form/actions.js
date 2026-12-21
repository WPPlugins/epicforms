import { fetchFormDraft, publishFormDraft, updateFormDraft } from '../../services/api'

export const REQUEST_LOAD = 'scenes/Builder/data/form/REQUEST_LOAD'
export const requestLoad = id => ({ type: REQUEST_LOAD, id })

export const RESPONSE_LOAD_SUCCESS = 'scenes/Builder/data/form/RESPONSE_LOAD_SUCCESS'
export const receiveLoadSuccess = ( form, unpublishedChanges = false ) => ({ type: RESPONSE_LOAD_SUCCESS, form, unpublishedChanges })

export const RESPONSE_LOAD_ERROR = 'scenes/Builder/data/form/RESPONSE_LOAD_ERROR'
export const receiveLoadError = id => ({ type: RESPONSE_LOAD_ERROR, id })

export const load = id => {
  return dispatch => {
    dispatch(requestLoad(id))
    return fetchFormDraft(id)
      .then(
        response => response,
        error => dispatch(receiveLoadError(id))
      )
      .then(json => {
          /* unpublishedChanges describes the stored draft, it isn't part of the form */
          const { unpublishedChanges, ...form } = json
          dispatch(receiveLoadSuccess(form, !! unpublishedChanges))
        }
      )
  }
}

export const REQUEST_SAVE = 'scenes/Builder/data/form/REQUEST_SAVE'
export const requestSave = () => ({ type: REQUEST_SAVE })

export const RESPONSE_SAVE_SUCCESS = 'scenes/Builder/data/form/RESPONSE_SAVE_SUCCESS'
export const responseSaveSuccess = () => ({ type: RESPONSE_SAVE_SUCCESS })

export const RESPONSE_SAVE_ERROR = 'scenes/Builder/data/form/RESPONSE_SAVE_ERROR'
export const responseSaveError = () => ({ type: RESPONSE_SAVE_ERROR })

// The REST endpoints answer { result: true } on success. Anything else (a
// WP_Error body from a 4xx/5xx, or no body at all) means nothing was stored,
// and must not be reported as saved or published.
const confirmed = json => true === json?.result

export const save = ( id, form ) => {
  return dispatch => {
    dispatch( requestSave() )
    return updateFormDraft( id, form )
      .then(
        json => dispatch( confirmed( json ) ? responseSaveSuccess() : responseSaveError() ),
        () => dispatch( responseSaveError() )
      )
  }
}

export const REQUEST_PUBLISH = 'scenes/Builder/data/form/REQUEST_PUBLISH'
export const requestPublish = () => ({ type: REQUEST_PUBLISH })

export const RESPONSE_PUBLISH_SUCCESS = 'scenes/Builder/data/form/RESPONSE_PUBLISH_SUCCESS'
export const responsePublishSuccess = () => ({ type: RESPONSE_PUBLISH_SUCCESS })

export const RESPONSE_PUBLISH_ERROR = 'scenes/Builder/data/form/RESPONSE_PUBLISH_ERROR'
export const responsePublishError = () => ({ type: RESPONSE_PUBLISH_ERROR })

export const publish = id => {
  return dispatch => {
    dispatch( requestPublish() )
    return publishFormDraft( id )
      .then(
        json => dispatch( confirmed( json ) ? responsePublishSuccess() : responsePublishError() ),
        () => dispatch( responsePublishError() )
      )
  }
}

export const SAVE_FORM_LAYOUT = 'scenes/Builder/data/form/SAVE_FORM_LAYOUT'
export const saveFormLayout = ( step, layout ) => ({ type: SAVE_FORM_LAYOUT, step, layout })

/* The grid settling on its own (fields below a re-measured one moving up or
   down), not the owner moving anything: stored, but not an edit (store.js). */
export const SETTLE_FORM_LAYOUT = 'scenes/Builder/data/form/SETTLE_FORM_LAYOUT'
export const settleFormLayout = ( step, layout ) => ({ type: SETTLE_FORM_LAYOUT, step, layout })

export const REMOVE_COMPONENT = 'scenes/Builder/data/form/REMOVE_COMPONENT'
export const removeComponent = id => ({ type: REMOVE_COMPONENT, id })

export const DUPLICATE_COMPONENT = 'scenes/Builder/data/form/DUPLICATE_COMPONENT'
export const duplicateComponent = ( id, to ) => ({ type: DUPLICATE_COMPONENT, id, to })

export const UPDATE_COMPONENT_PROPERTY = 'scenes/Builder/data/form/UPDATE_COMPONENT_PROPERTY'
export const updateComponentProperty = ( id, property, value ) => ({
  type: UPDATE_COMPONENT_PROPERTY,
  id,
  property,
  value
})

export const UPDATE_COMPONENT_PROPERTIES = 'scenes/Builder/data/form/UPDATE_COMPONENT_PROPERTIES'
/**
 * @param id
 * @param map - { property: value, property: value] } map
 * @returns {{id: *, type: *, map: *}}
 */
export const updateComponentProperties = ( id, map ) => ({ type: UPDATE_COMPONENT_PROPERTIES, id, map })

export const UPDATE_ALL_COMPONENTS_PROPERTY = 'scenes/Builder/data/form/UPDATE_ALL_COMPONENTS_PROPERTY'
export const updateAllComponentsProperty = ( property, value ) => ({ type: UPDATE_ALL_COMPONENTS_PROPERTY, property, value })

export const UPDATE_LAYOUT_HEIGHT = 'scenes/Builder/data/form/UPDATE_LAYOUT_HEIGHT'
export const updateLayoutHeight = ( id, height ) => {
  return ({ type: UPDATE_LAYOUT_HEIGHT, id, height })
}

export const ADD_COMPONENT = 'scenes/Builder/data/form/ADD_COMPONENT'
/* afterId: the selected field the new one goes after, or null (above Submit, else at the bottom) */
export const addComponent = ( step, id, component, properties, layout, afterId = null ) => ({ type: ADD_COMPONENT, step, id, component, properties, layout, afterId })

export const ADD_ACTION = 'scenes/Builder/data/form/ADD_ACTION'
export const addAction = ( id, action, properties ) => ({ type: ADD_ACTION, id, action, properties })

export const DUPLICATE_ACTION = 'scenes/Builder/data/form/DUPLICATE_ACTION'
export const duplicateAction = ( id, to ) => ({ type: DUPLICATE_ACTION, id, to })

export const REMOVE_ACTION = 'scenes/Builder/data/form/REMOVE_ACTION'
export const removeAction = id => ({ type: REMOVE_ACTION, id })

export const UPDATE_ACTION_PROPERTY = 'scenes/Builder/data/form/UPDATE_ACTION_PROPERTY'
export const updateActionProperty = ( id, property, value ) => ({ type: UPDATE_ACTION_PROPERTY, id, property, value })

export const UPDATE_ALL_ACTIONS_PROPERTY = 'scenes/Builder/data/form/UPDATE_ALL_ACTIONS_PROPERTY'
export const updateAllActionsProperty = ( property, value ) => ({ type: UPDATE_ALL_ACTIONS_PROPERTY, property, value })

export const UPDATE_FORM_TITLE = 'scenes/Builder/data/form/UPDATE_FORM_TITLE'
export const updateFormTitle = title => ({ type: UPDATE_FORM_TITLE, title })

export const UPDATE_FORM_DESCRIPTION = 'scenes/Builder/data/form/UPDATE_FORM_DESCRIPTION'
export const updateFormDescription = description => ({ type: UPDATE_FORM_DESCRIPTION, description })

/* One conversion tracking setting (form.tracking: dataLayer, gtag, metaPixel, event) */
export const UPDATE_FORM_TRACKING = 'scenes/Builder/data/form/UPDATE_FORM_TRACKING'
export const updateFormTracking = ( property, value ) => ({ type: UPDATE_FORM_TRACKING, property, value })

/* One schedule or entry limit setting (form.availability), by dotted path: 'opensAt', 'total.count', 'person.emailField', 'messages.closed' */
export const UPDATE_FORM_AVAILABILITY = 'scenes/Builder/data/form/UPDATE_FORM_AVAILABILITY'
export const updateFormAvailability = ( path, value ) => ({ type: UPDATE_FORM_AVAILABILITY, path, value })

/* One add-on's own form-level settings (form.addons[name]); core never reads them */
export const UPDATE_FORM_ADDON = 'scenes/Builder/data/form/UPDATE_FORM_ADDON'
export const updateFormAddon = ( name, value ) => ({ type: UPDATE_FORM_ADDON, name, value })

/* Swaps in a whole form built elsewhere (an add-on's editor panel); the form being edited keeps its id */
export const REPLACE_FORM = 'scenes/Builder/data/form/REPLACE_FORM'
export const replaceForm = form => ({ type: REPLACE_FORM, form })

/* Form-level components an add-on pins outside the step grid, on every step */
export const ADD_PINNED = 'scenes/Builder/data/form/ADD_PINNED'
export const addPinned = ( id, component, properties ) => ({ type: ADD_PINNED, id, component, properties })

export const REMOVE_PINNED = 'scenes/Builder/data/form/REMOVE_PINNED'
export const removePinned = id => ({ type: REMOVE_PINNED, id })

export const UPDATE_PINNED_PROPERTY = 'scenes/Builder/data/form/UPDATE_PINNED_PROPERTY'
export const updatePinnedProperty = ( id, property, value ) => ({ type: UPDATE_PINNED_PROPERTY, id, property, value })
