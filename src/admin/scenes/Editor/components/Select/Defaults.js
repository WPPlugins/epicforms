export const properties = {
  label: 'Select an Option',
  showLabel: true,
  placeholder: 'Choose an option...',
  options: ['Option A', 'Option B', 'Option C'],
  defaults: [],
  hint: 'Select one value from the dropdown list.',
  showHint: true,
  tag: '',
  required: false,
  errorEmptyData: 'Please select an option before submitting the form.',
  errorWrongData: 'The selected option is invalid. Please choose a valid one.',
}

export const layout = {
  x: 0,
  y: 99999,
  w: 24,
  h: 27,
  i: null,
  minH: 27
}

export default {
  properties,
  layout
}
