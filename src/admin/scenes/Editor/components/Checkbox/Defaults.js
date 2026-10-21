export const properties = {
  label: 'Select Options',
  showLabel: true,
  showOther: false,
  inline: false,
  options: ['Option A', 'Option B', 'Option C'],
  defaults: [],
  hint: 'Select one or more options that apply.',
  showHint: true,
  tag: '',
  required: false,
  errorEmptyData: 'Please select at least one option before submitting.',
}

export const layout = {
  x: 0,
  y: 99999,
  w: 24,
  h: 10,
  i: null,
  minH: 10
}

export default {
  properties,
  layout
}