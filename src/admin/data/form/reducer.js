import {
  ADD_ACTION,
  DUPLICATE_ACTION,
  REMOVE_ACTION,
  UPDATE_ACTION_PROPERTY,
  UPDATE_ALL_ACTIONS_PROPERTY,
  ADD_COMPONENT,
  DUPLICATE_COMPONENT,
  RESPONSE_LOAD_SUCCESS,
  RESPONSE_PUBLISH_SUCCESS,
  REMOVE_COMPONENT,
  SAVE_FORM_LAYOUT,
  UPDATE_COMPONENT_PROPERTY,
  UPDATE_COMPONENT_PROPERTIES,
  UPDATE_ALL_COMPONENTS_PROPERTY,
  UPDATE_LAYOUT_HEIGHT,
  UPDATE_FORM_TITLE,
  UPDATE_FORM_DESCRIPTION,
  REPLACE_FORM,
} from '@epicformbuilder/admin/data'

const initialState = {
  id: null,
  title: null,
  description: null,
  steps: [],
  actions: []
}

export const reducer = (state = initialState, action) =>
  typeof action === 'undefined'
    ? state
    : (() => {
      switch (action.type) {
        case RESPONSE_LOAD_SUCCESS:
          return action.form

        case RESPONSE_PUBLISH_SUCCESS:
          return Object.assign({}, state, { published: Math.floor( Date.now() / 1000 ) })

        /* should remove the component by id and recalculate other component positions on the grid */
        /* should check if removed component shared the row with any other component */
        case REMOVE_COMPONENT:
          /* item to be removed */
          const item = state.steps.reduce((result, step) => {
            const layout = step.layout.find(item => item.i === action.id)
            return typeof layout !== 'undefined' ? layout : result
          }, null)
          const itemSharesRowWithOtherComponents = state.steps.reduce((result, step) => {
            const layout = step.layout.find(layout => item !== null && layout.i !== item.i && item.y === layout.y)
            return typeof layout !== 'undefined' ? true : result
          }, false)
          return Object.assign({}, state, {
            steps: state.steps.map(step => {
              return Object.assign({}, step, {
                layout: step.layout
                  .filter(layout => layout.i !== action.id)
                  .map(layout => {
                    if (item !== null && layout.y > item.y && !itemSharesRowWithOtherComponents) {
                      return Object.assign({}, layout, { y: layout.y - item.h })
                    }
                    return layout
                  }),
                fields: step.fields.filter(field => field.id !== action.id)
              })
            })
          })

        case DUPLICATE_COMPONENT:
          /*
           1. find the corresponding component
           2. get found component's height
           3. add it on the next line
           4. update all other component heights by adding a new component's height to them
           */
          return Object.assign({}, state, {
            steps: state.steps.map(step => {
              const item = step.layout.find(item => item.i === action.id)
              if (typeof item !== 'undefined') {
                return Object.assign({}, step, {
                  layout: step.layout.reduce((result, layout) => {
                    if (action.id === layout.i) {
                      result.push(layout)
                      result.push(Object.assign({}, layout, { i: action.to, y: layout.y + layout.h }))
                    } else {
                      /* move all items under the new one on the value of height of the new one */
                      if (layout.y > item.y) {
                        result.push(Object.assign({}, layout, { y: layout.y + item.h }))
                      } else {
                        result.push(layout)
                      }
                    }
                    return result
                  }, []),
                  fields: step.fields.reduce((result, field) => {
                    result.push(field)
                    if (action.id === field.id) {
                      result.push(Object.assign({}, field, { id: action.to }))
                    }
                    return result
                  }, [])
                })
              }
              return step
            })
          })

        case SAVE_FORM_LAYOUT:
          return Object.assign({}, state, {
            steps: state.steps.map((step, index) => {
              return index === action.step
                ? Object.assign({}, step, { layout: action.layout })
                : step
            })
          })

        case UPDATE_COMPONENT_PROPERTY:
          return Object.assign({}, state, {
            steps: state.steps.map(step => {
              return Object.assign({}, step, {
                fields: step.fields.map(field => {
                  return field.id === action.id
                    ? Object.assign({}, field, { [action.property]: action.value })
                    : field
                })
              })
            })
          })

        case UPDATE_COMPONENT_PROPERTIES:
          return Object.assign({}, state, {
            steps: state.steps.map(step => {
              return Object.assign({}, step, {
                fields: step.fields.map(field => {
                  return field.id === action.id
                    ? Object.assign({}, field, action.map)
                    : field
                })
              })
            })
          })

        case UPDATE_ALL_COMPONENTS_PROPERTY:
          return Object.assign({}, state, {
            steps: state.steps.map(step => {
              return Object.assign({}, step, {
                fields: step.fields.map(field => {
                  if ('showLabel' === action.property) {
                    return -1 === ['Title', 'Subtitle', 'Submit'].indexOf(field.component) && field.hasOwnProperty(action.property)
                      ? Object.assign({}, field, { [action.property]: action.value })
                      : field
                  }
                  if ('showHint' === action.property) {
                    return -1 === ['Submit'].indexOf(field.component) && field.hasOwnProperty(action.property)
                      ? Object.assign({}, field, { [action.property]: action.value })
                      : field
                  }
                  return Object.assign({}, field, { [action.property]: action.value })
                })
              })
            })
          })

        case UPDATE_LAYOUT_HEIGHT:
          return Object.assign({}, state, {
            steps: state.steps.map(step => {
              return Object.assign({}, step, {
                layout: step.layout.map(layout => {
                  const points = action.height
                  const h = layout.h < points ? points : layout.h
                  return layout.i === action.id
                    ? { ...layout, h }
                    : layout
                })
              })
            })
          })

        case ADD_COMPONENT:
          /*
           * 1. add field into fields property for the given step number
           * 2. add component full width layout at the bottom of the step
           */
          return Object.assign({}, state, {
            steps: state.steps.map((step, index) => {
              if (action.step === index) {
                return Object.assign({}, step, {
                  fields: step.fields.concat([{
                    id: action.id,
                    component: action.component,
                    ...action.properties
                  }]),
                  /* TODO: how to determine an initial component's height? */
                  layout: step.layout.concat([{ ...action.layout, i: action.id }])
                })
              }
              return step
            })
          })

        case ADD_ACTION:
          return Object.assign({}, state, {
            actions: state.actions.concat([{ id: action.id, component: action.action, ...action.properties }])
          })

        case DUPLICATE_ACTION:
          return Object.assign({}, state, {
            actions: state.actions.reduce((result, item) => {
              result.push(item)
              if (item.id === action.id) {
                result.push(Object.assign({}, item, { id: action.to }))
              }
              return result
            }, [])
          })

        case REMOVE_ACTION:
          return Object.assign({}, state, {
            actions: state.actions.filter(item => item.id !== action.id)
          })

        case UPDATE_ACTION_PROPERTY:
          return Object.assign({}, state, {
            actions: state.actions.map(component => {
              return component.id === action.id
                ? Object.assign({}, component, { [action.property]: action.value })
                : component
            })
          })

        case UPDATE_ALL_ACTIONS_PROPERTY:
          return Object.assign({}, state, {
            actions: state.actions.map(item =>
              !['SuccessMessage', 'FailureMessage', 'ProcessingMessage'].includes(item.component)
                ? Object.assign({}, item, { [action.property]: action.value })
                : item
            )
          })

        case UPDATE_FORM_TITLE:
          return { ...state, title: action.title }

        case UPDATE_FORM_DESCRIPTION:
          return { ...state, description: action.description }

        case REPLACE_FORM:
          return { ...action.form, id: state.id }

        default:
          return state
      }
    })()
