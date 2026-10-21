export const properties = {
  label: 'State / Region',
  showLabel: true,
  placeholder: 'Enter your state or region',
  showPlaceholder: true,
  showSelect: false,
  fixed: true,
  source: '',
  options: {},
  defaults: {},
  hint: 'Enter the name of your state, province, or region.',
  showHint: true,
  tag: '',
  required: false,
  errorEmptyData: 'Please enter or select your state or region before submitting the form.',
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
