export const properties = {
  label: 'Date',
  showLabel: true,
  placeholder: 'Select a date',
  format: 'MM/dd/yyyy',
  hint: 'Choose a date from the calendar.',
  showHint: true,
  tag: '',
  required: false,
  errorEmptyData: 'Please select a date before submitting the form.',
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
