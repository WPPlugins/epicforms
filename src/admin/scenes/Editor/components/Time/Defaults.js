export const properties = {
  label: 'Time',
  showLabel: true,
  placeholder: 'Select a time',
  format: 'h:mm aa',
  hint: 'Choose a specific time from the picker.',
  showHint: true,
  tag: '',
  required: false,
  errorEmptyData: 'Please select a time before submitting the form.',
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
