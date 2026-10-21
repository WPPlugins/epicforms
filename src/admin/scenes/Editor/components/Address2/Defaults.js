export const properties = {
  label: 'Address Line 2',
  showLabel: true,
  placeholder: 'Apartment, suite, unit, etc. (optional)',
  hint: 'You can specify additional address details such as apartment or suite number.',
  showHint: true,
  tag: '',
  required: false,
  errorEmptyData: 'Please provide additional address details if applicable.',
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
