import { createSelector } from 'reselect'

/* SELECTORS */
export const getFormSelector = store => store.Editor.data.form

export const getFormSteps = form => form.steps.map(step => ({ title: step.title, description: step.description }))

export const getStepLayout = (form, step) => form.steps[step] ? form.steps[step].layout : []

export const getStepFields = (form, step) => form.steps[step] ? form.steps[step].fields : []

/* Ids are unique per form, so look on every step (a field can move between
   steps while its Settings are open) and then among the pinned components.
   `step` is kept for callers; it no longer narrows the lookup. */
export const getFieldSettingsSelector = (step, id) =>
        store =>
            store.Editor.data.form.steps.flatMap( s => s.fields ).find( item => item.id === id )
            ?? ( store.Editor.data.form.pinned ?? [] ).find( item => item.id === id )

export const getPinnedSelector = store => store.Editor.data.form.pinned ?? []

export const getActionSettingsSelector = id =>
        store =>
            store.Editor.data.form.actions.find( action => action.id === id )

export const getComponentDataTagsByComponentType = (form, type) =>
    form.steps.reduce((tags, step) => {
      return tags.concat([], step.fields
          .filter(item => type === item.component)
          .filter(item => item.hasOwnProperty('dataTag'))
          .map(item => item.dataTag)
      )
    }, [])

export const getFormDataTags = form =>
    form.steps.reduce((tags, step) => {
      return tags.concat([], step.fields
          .filter(item => item.hasOwnProperty('dataTag'))
          .map(item => item.dataTag)
      )
    }, [])

export const notificationPredefinedTags = ['submission']

export const predefinedTags =
    [].concat(notificationPredefinedTags)

/**
 * Used to fetch all the tag the form has
 * @param store - Redux store
 */
export const getFormTagsSelector = store =>
    store.Editor.data.form.steps.reduce(
        (acc, step) => acc.concat(step.fields.reduce(
                (res, field) => {
                  if (field.tag && 0 < field.tag.length) {
                    res.push(field.tag)
                  }
                  return res
                },
                []
            )
        ),
        predefinedTags
    )

/**
 * Used to fetch all the tags the form has except the tag for the given field id
 * @param id - component's UUID v4 id which to exclude from the result set
 * @returns {function(object): array}
 */
export const getFormTagsExceptForIdSelector = createSelector(
  [getFormSelector, (store, id) => id],
  (form, id) =>
    form.steps.reduce(
        (acc, step) => acc.concat(step.fields.reduce(
          (res, field) => {
            if (id !== field.id && field.tag && 0 < field.tag.length) {
              res.push(field.tag)
            }
            return res
          },
          []
        )
      ),
      predefinedTags
    )
)

export const getSaveAndPublishStatusSelector = store =>
    store.Editor.progress.savingAndPublishing

export const getFormHasNonUniqueDataTagsSelector = store => {
  const tags = getFormTagsSelector(store)
  return (new Set(tags)).size !== tags.length
}

export const validateEmail = value => 0 < value.length
    ? /(?:[a-z0-9!#$%&'*+/=?^_`{|}~-]+(?:\.[a-z0-9!#$%&'*+/=?^_`{|}~-]+)*|"(?:[\x01-\x08\x0b\x0c\x0e-\x1f\x21\x23-\x5b\x5d-\x7f]|\\[\x01-\x09\x0b\x0c\x0e-\x7f])*")@(?:(?:[a-z0-9](?:[a-z0-9-]*[a-z0-9])?\.)+[a-z0-9](?:[a-z0-9-]*[a-z0-9])?|\[(?:(?:25[0-5]|2[0-4][0-9]|[01]?[0-9][0-9]?)\.){3}(?:25[0-5]|2[0-4][0-9]|[01]?[0-9][0-9]?|[a-z0-9-]*[a-z0-9]:(?:[\x01-\x08\x0b\x0c\x0e-\x1f\x21-\x5a\x53-\x7f]|\\[\x01-\x09\x0b\x0c\x0e-\x7f])+)\])/.test(value)
    : true

export const getFormHasWrongNotificationEmailsSelector = store => {
  return store.Editor.data.form.actions.reduce((acc, action) =>
          acc || ( 'Notification' === action.component && ! validateEmail( action.to ) ),
      false
  )
}

export const getTypeTagsSelector = createSelector(
    [ getFormSelector, ( store, type ) => type ],
    (form, type ) => form.steps
      .reduce(
          (acc, step) =>
              acc.concat(step.fields.reduce(
                  (res, field) => {
                    const filterType = type ? type === field.component : true
                    if (filterType && field.tag && 0 < field.tag.length) {
                      res.push(field.tag)
                    }
                    return res
                  },
                  []
              )),
          []
      )
)

export const getFormFieldComponentAmountsSelector = createSelector(
    [ getFormSelector ],
    form => [ ...form.steps.flatMap( step => step.fields ), ...( form.pinned ?? [] ) ].reduce(
        ( res, field ) => ( { ...res, [ field.component ]: ( res[ field.component ] ?? 0 ) + 1 } ),
        {}
    )
)

export const getFormActionComponentAmountsSelector = createSelector(
    [ getFormSelector ],
    form => form.actions.reduce(
        ( acc, action ) => (
            {
              ...acc,
              ...( ( acc[action.component] && { [action.component]: acc[action.component] + 1 } ) || { [action.component]: 1 } )
            }
        ), {} )
)
