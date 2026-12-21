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
  SETTLE_FORM_LAYOUT,
  UPDATE_FORM_TITLE,
  UPDATE_FORM_DESCRIPTION,
  UPDATE_FORM_TRACKING,
  UPDATE_FORM_AVAILABILITY,
  UPDATE_FORM_ADDON,
  REPLACE_FORM,
  ADD_PINNED,
  REMOVE_PINNED,
  UPDATE_PINNED_PROPERTY,
} from '@epicformbuilder/admin/data'
import { trackingSettings } from '@epicformbuilder/common/services/ConversionTracking'
import { insertLayout, insertionY } from '../../scenes/Editor/data/insertLayout'
import { availabilitySettings } from '@epicformbuilder/common/services/Availability'

const initialState = {
  id: null,
  title: null,
  description: null,
  steps: [],
  actions: [],
  pinned: []
}

/* A form saved before pinned components existed (or built by an add-on) has no `pinned` */
const withPinned = form => form && ! Array.isArray( form.pinned ) ? { ...form, pinned: [] } : form

/* form.logic is opaque to core; entries are keyed by `target` (a field or action id) and go with it. */
const withoutLogicFor = ( state, id ) => Array.isArray( state.logic ) ? { logic: state.logic.filter( entry => entry?.target !== id ) } : {}

/* The per-person limit counts guests by an Email field; removing that field clears the choice (Publish would otherwise be blocked with nothing to fix). */
const withoutEmailChoiceFor = ( state, id ) => state.availability?.person?.emailField === id
  ? { availability: { ...state.availability, person: { ...state.availability.person, emailField: '' } } }
  : {}

/* The form's availability settings with the value at a dotted path replaced.
   A limit's count is kept as the owner typed it, even when it isn't a valid
   limit yet (Publish is blocked meanwhile), so changing another setting never
   quietly rewrites it. */
const withAvailability = ( state, path, value ) => {
  const raw = state.availability ?? {}
  const next = availabilitySettings( state )
  for ( const group of [ 'total', 'person' ] ) {
    if ( raw[ group ] && 'count' in raw[ group ] ) {
      next[ group ].count = raw[ group ].count
    }
  }
  const keys = path.split( '.' )
  const last = keys.pop()
  let target = next
  for ( const key of keys ) {
    target = target[ key ]
  }
  target[ last ] = value
  return next
}

export const reducer = (state = initialState, action) =>
  typeof action === 'undefined'
    ? state
    : (() => {
      switch (action.type) {
        case RESPONSE_LOAD_SUCCESS:
          return withPinned( action.form )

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
          }, withoutLogicFor(state, action.id), withoutEmailChoiceFor(state, action.id))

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
        case SETTLE_FORM_LAYOUT:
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
                /*
                 * The field's content, in rows, is its minimum: it can never be
                 * resized smaller than what it shows. A field at its minimum
                 * ("hugging", or saved without one) follows its content both ways;
                 * one the owner dragged taller keeps that height until its content
                 * outgrows it. The live form reads it the same way: h === minH is
                 * the natural height, a taller h a set minimum height.
                 */
                layout: step.layout.map(layout => {
                  if (layout.i !== action.id) {
                    return layout
                  }
                  const rows = action.height
                  const hugging = undefined === layout.minH || layout.h <= layout.minH
                  return { ...layout, minH: rows, h: hugging ? rows : Math.max(layout.h, rows) }
                })
              })
            })
          })

        case ADD_COMPONENT:
          /*
           * The new field goes after the selected field's row, else above
           * Submit, else at the bottom of the step (see insertLayout); the
           * fields list keeps the same top-to-bottom order.
           */
          return Object.assign({}, state, {
            steps: state.steps.map((step, index) => {
              if (action.step !== index) {
                return step
              }
              const item = { ...action.layout, i: action.id }
              const y = insertionY(step.layout, step.fields, action.afterId ?? null)
              const above = new Set(step.layout.filter(l => l.y < y).map(l => l.i))
              const at = step.fields.filter(f => above.has(f.id)).length
              const fields = step.fields.slice()
              fields.splice(at, 0, { id: action.id, component: action.component, ...action.properties })
              return Object.assign({}, step, {
                fields,
                layout: insertLayout(step.layout, step.fields, item, action.afterId ?? null),
              })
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
          }, withoutLogicFor(state, action.id))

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

        case UPDATE_FORM_TRACKING:
          return { ...state, tracking: { ...trackingSettings( state ), [ action.property ]: action.value } }

        case UPDATE_FORM_AVAILABILITY:
          return { ...state, availability: withAvailability( state, action.path, action.value ) }

        case UPDATE_FORM_ADDON:
          /* The server sends an empty addons as [] (a list): start a fresh map then */
          return { ...state, addons: { ...( Array.isArray( state.addons ) ? {} : state.addons ), [ action.name ]: action.value } }

        case REPLACE_FORM:
          /* The edited form keeps its id, and keeps its pinned components, its
             logic, its conversion tracking settings, its schedule and entry limits and its add-ons'
             form settings when the replacement doesn't mention them (an add-on that rebuilds the
             form without knowing about pinned parts, rules, tracking, availability or `addons`
             must not drop them; pass `pinned: []`, `logic: []` or `addons: {}` to clear them) */
          return {
            ...action.form,
            id: state.id,
            pinned: Array.isArray( action.form?.pinned ) ? action.form.pinned : ( state.pinned ?? [] ),
            ...( ! Array.isArray( action.form?.logic ) && Array.isArray( state.logic ) ? { logic: state.logic } : {} ),
            ...( ! action.form?.tracking && state.tracking ? { tracking: state.tracking } : {} ),
            ...( ! action.form?.availability && state.availability ? { availability: state.availability } : {} ),
            ...( ! action.form?.addons && state.addons ? { addons: state.addons } : {} ),
          }

        case ADD_PINNED:
          return { ...state, pinned: ( state.pinned ?? [] ).concat( [ { id: action.id, component: action.component, ...action.properties } ] ) }

        case REMOVE_PINNED:
          return { ...state, pinned: ( state.pinned ?? [] ).filter( item => item.id !== action.id ) }

        case UPDATE_PINNED_PROPERTY:
          return {
            ...state,
            pinned: ( state.pinned ?? [] ).map( item => item.id === action.id ? { ...item, [ action.property ]: action.value } : item )
          }

        default:
          return state
      }
    })()
